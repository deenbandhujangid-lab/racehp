<?php

namespace app\services;

use app\models\AuditLog;
use app\models\CompleteForm;
use app\models\Customer;
use app\models\Enquiry;
use app\models\EnquiryForm;
use app\models\JobAssignment;
use app\models\JobAttachment;
use app\models\JobCharge;
use app\models\JobForm;
use app\models\JobStatusHistory;
use app\models\JobWorkLog;
use app\models\Notification;
use app\models\Part;
use app\models\ServiceJob;
use app\models\Status;
use app\models\User;
use DomainException;
use Yii;
use yii\helpers\FileHelper;
use yii\web\UploadedFile;

/**
 * All business rules of the enquiry -> job -> assignment -> work -> completion flow.
 * The web panel, the engineer screens and the REST API all call these methods,
 * so the rules are the same everywhere.
 *
 * A DomainException carries a message that is safe to show to the user.
 */
class JobService
{
    // ---------------------------------------------------------------- Enquiry

    public static function createEnquiry(EnquiryForm $form): Enquiry
    {
        return self::transaction(function () use ($form) {
            $customer = Customer::findOrCreate($form->name, $form->mobile);

            $enquiry = new Enquiry([
                'customer_id' => $customer->id,
                'category_id' => $form->category_id,
                'device_brand_model' => $form->device_brand_model ?: null,
                'problem' => $form->problem,
                'service_mode' => $form->service_mode,
                'address' => $form->address ?: null,
                'pincode' => $form->pincode ?: null,
                'preferred_at' => $form->preferredTimestamp(),
                'source' => $form->source,
                'status' => 'new',
            ]);
            $enquiry->save(false);
            $enquiry->updateAttributes(['enquiry_no' => sprintf('ENQ-%s-%05d', gmdate('Y'), $enquiry->id)]);

            self::savePhotos((array) $form->photos, ['enquiry_id' => $enquiry->id], null);

            if ($form->source === 'website') {
                Notification::toAdmins("New website enquiry {$enquiry->enquiry_no} from {$customer->name}",
                    'admin/enquiry/view:' . $enquiry->id);
            } else {
                AuditLog::add('enquiry_created', 'enquiry', $enquiry->id, $enquiry->enquiry_no);
            }
            return $enquiry;
        });
    }

    public static function setEnquiryStatus(Enquiry $enquiry, string $status, ?string $notes): void
    {
        if ($status === 'converted' || !isset(Enquiry::STATUSES[$status])) {
            throw new DomainException('This enquiry status cannot be selected.');
        }
        if ($enquiry->status === 'converted') {
            throw new DomainException('This enquiry is already converted to a job.');
        }
        $enquiry->status = $status;
        $enquiry->admin_notes = $notes;
        $enquiry->save(false);
        AuditLog::add('enquiry_status', 'enquiry', $enquiry->id, $status);
    }

    // -------------------------------------------------------------------- Job

    /** Creates a job. Pass the enquiry to convert it. */
    public static function createJob(JobForm $form, User $admin, ?Enquiry $enquiry = null): ServiceJob
    {
        return self::transaction(function () use ($form, $admin, $enquiry) {
            if ($enquiry && $enquiry->job) {
                throw new DomainException('This enquiry is already converted to a job.');
            }
            $customer = Customer::findOrCreate($form->name, $form->mobile);

            $job = new ServiceJob([
                'enquiry_id' => $enquiry ? $enquiry->id : null,
                'customer_id' => $customer->id,
                'category_id' => $form->category_id,
                'device_brand_model' => $form->device_brand_model ?: null,
                'problem' => $form->problem,
                'service_mode' => $form->service_mode,
                'priority' => $form->priority,
                'address' => $form->address ?: null,
                'pincode' => $form->pincode ?: null,
                'scheduled_at' => $form->scheduled_at ? strtotime($form->scheduled_at) : null,
                'admin_notes' => $form->admin_notes ?: null,
                'status' => 'needs_assignment',
            ]);
            $job->save(false);
            $job->updateAttributes(['job_no' => sprintf('JOB-%s-%05d', gmdate('Y'), $job->id)]);
            self::history($job, $admin, $enquiry ? "Job created from enquiry {$enquiry->enquiry_no}" : 'Job created');

            if ($enquiry) {
                // The enquiry is kept; only its status changes.
                $enquiry->status = 'converted';
                $enquiry->save(false);
            }
            AuditLog::add('job_created', 'job', $job->id, $job->job_no);
            return $job;
        });
    }

    /** Assign or reassign a job. A reason is needed for a reassignment. */
    public static function assign(ServiceJob $job, int $engineerId, User $admin, ?string $reason = null): void
    {
        self::transaction(function () use ($job, $engineerId, $admin, $reason) {
            if ($job->isFinished()) {
                throw new DomainException('A completed or cancelled job cannot be assigned.');
            }
            $engineer = User::findOne(['id' => $engineerId, 'role' => User::ROLE_ENGINEER, 'is_active' => 1]);
            if (!$engineer || !$engineer->profile) {
                throw new DomainException('Please select an active engineer.');
            }
            if (!$engineer->profile->canDo($job->service_mode)) {
                throw new DomainException("{$engineer->name} does not do {$job->service_mode} work.");
            }
            $isReassign = (bool) $job->engineer_id;
            if ($isReassign) {
                if ((int) $job->engineer_id === (int) $engineer->id) {
                    throw new DomainException('This job is already with this engineer.');
                }
                if (!$reason) {
                    throw new DomainException('Please write the reason for the reassignment.');
                }
                JobAssignment::updateAll(
                    ['status' => 'reassigned', 'reason' => $reason, 'responded_at' => time()],
                    ['job_id' => $job->id, 'engineer_id' => $job->engineer_id, 'status' => ['pending', 'accepted']]
                );
            }

            (new JobAssignment([
                'job_id' => $job->id,
                'engineer_id' => $engineer->id,
                'assigned_by' => $admin->id,
                'status' => 'pending',
            ]))->save(false);

            $job->engineer_id = $engineer->id;
            $job->status = 'assigned';
            $job->save(false);
            self::history($job, $admin, ($isReassign ? "Reassigned to {$engineer->name}: $reason" : "Assigned to {$engineer->name}"));

            Notification::send($engineer->id, "New job {$job->job_no} assigned to you", 'engineer/job/view:' . $job->id);
            AuditLog::add($isReassign ? 'job_reassigned' : 'job_assigned', 'job', $job->id, $engineer->name);
        });
    }

    /** Engineer accepts or rejects a new assignment. */
    public static function respond(ServiceJob $job, User $engineer, bool $accept, ?string $reason = null): void
    {
        self::transaction(function () use ($job, $engineer, $accept, $reason) {
            self::mustOwn($job, $engineer);
            if ($job->status !== 'assigned') {
                throw new DomainException('This job is already accepted or rejected.');
            }
            if (!$accept && !$reason) {
                throw new DomainException('Please write the reason for rejecting the job.');
            }
            JobAssignment::updateAll(
                ['status' => $accept ? 'accepted' : 'rejected', 'reason' => $accept ? null : $reason, 'responded_at' => time()],
                ['job_id' => $job->id, 'engineer_id' => $engineer->id, 'status' => 'pending']
            );

            if ($accept) {
                $job->status = 'accepted';
                $job->save(false);
                self::history($job, $engineer, 'Job accepted');
                Notification::toAdmins("{$engineer->name} accepted job {$job->job_no} of {$job->customer->name}", 'admin/job/view:' . $job->id);
            } else {
                // Back to the Super Admin's "Needs Assignment" list.
                $job->engineer_id = null;
                $job->status = 'needs_assignment';
                $job->save(false);
                self::history($job, $engineer, "Job rejected by {$engineer->name}: $reason");
                Notification::toAdmins("{$engineer->name} rejected job {$job->job_no} of {$job->customer->name}: $reason - please assign another engineer",
                    'admin/job/view:' . $job->id);
            }
        });
    }

    /** Engineer moves the job to the next status. Only the allowed next step is accepted. */
    public static function changeStatus(ServiceJob $job, User $engineer, string $status, ?string $note = null): void
    {
        self::transaction(function () use ($job, $engineer, $status, $note) {
            self::mustOwn($job, $engineer);
            if (!in_array($status, $job->nextStatuses(), true)) {
                throw new DomainException('This status cannot be selected now.');
            }
            $job->status = $status;
            $job->save(false);
            self::history($job, $engineer, $note ?: null);
            self::tellAdmins($job, $engineer, $note);
        });
    }

    public static function addNote(ServiceJob $job, User $engineer, string $note): void
    {
        self::mustOwn($job, $engineer);
        self::mustBeWorking($job);
        $note = trim($note);
        if ($note === '') {
            throw new DomainException('Please write a note.');
        }
        (new JobWorkLog([
            'job_id' => $job->id,
            'engineer_id' => $engineer->id,
            'type' => 'note',
            'note' => mb_substr($note, 0, 2000),
        ]))->save(false);
    }

    /** @param UploadedFile[] $files */
    public static function addPhotos(ServiceJob $job, User $engineer, array $files): void
    {
        self::mustOwn($job, $engineer);
        self::mustBeWorking($job);
        if (!$files) {
            throw new DomainException('Please choose a photo.');
        }
        self::checkPhotos($files);
        self::savePhotos($files, ['job_id' => $job->id], $engineer->id);
    }

    /** Engineer submits the completion form. The Super Admin reviews it after this. */
    public static function complete(ServiceJob $job, User $engineer, CompleteForm $form): void
    {
        self::transaction(function () use ($job, $engineer, $form) {
            self::mustOwn($job, $engineer);
            if (!$job->canComplete()) {
                throw new DomainException('The job can be completed only after the work is started.');
            }
            $resolved = (bool) $form->resolved;
            (new JobWorkLog([
                'job_id' => $job->id,
                'engineer_id' => $engineer->id,
                'type' => 'completion',
                'work_performed' => $form->work_performed,
                'note' => trim($form->note . ($resolved ? '' : "\nRevisit reason: " . $form->revisit_reason)) ?: null,
                'parts_used' => $form->parts_used ?: null,
                'customer_confirm_name' => $form->customer_confirm_name ?: null,
                'resolved' => $resolved ? 1 : 0,
            ]))->save(false);
            self::savePhotos((array) $form->photos, ['job_id' => $job->id], $engineer->id);

            $job->status = $resolved ? 'work_completed' : 'revisit_required';
            $job->save(false);
            self::history($job, $engineer, $resolved ? 'Completion submitted for review' : 'Revisit required: ' . $form->revisit_reason);
            $what = "{$job->category->name} job {$job->job_no} of {$job->customer->name}";
            Notification::toAdmins(
                $resolved ? "{$engineer->name} completed the work of $what - please review and close"
                    : "{$engineer->name} could not finish $what, a revisit is needed: {$form->revisit_reason}",
                'admin/job/view:' . $job->id
            );
        });
    }

    // ------------------------------------------------- Super Admin job actions

    public static function close(ServiceJob $job, User $admin): void
    {
        if ($job->status !== 'work_completed') {
            throw new DomainException('Only a job with status "Work Completed" can be closed.');
        }
        self::transaction(function () use ($job, $admin) {
            $job->status = 'completed';
            $job->completed_at = time();
            $job->save(false);
            self::history($job, $admin, 'Reviewed and closed by Super Admin');
            AuditLog::add('job_closed', 'job', $job->id, $job->job_no);
        });
        // The invoice is made automatically when there is something to bill.
        // It is sent to the customer by hand from WhatsApp (see CustomerMessage).
        if (!$job->invoice_no && $job->grandTotal() > 0) {
            self::generateInvoice($job, $admin);
        }
    }

    public static function reopen(ServiceJob $job, User $admin, ?string $reason): void
    {
        if (!in_array($job->status, ['work_completed', 'completed'], true)) {
            throw new DomainException('Only a completed job can be reopened.');
        }
        if (!$reason) {
            throw new DomainException('Please write the reason for reopening.');
        }
        self::transaction(function () use ($job, $admin, $reason) {
            $job->status = 'revisit_required';
            $job->completed_at = null;
            $job->save(false);
            self::history($job, $admin, 'Reopened: ' . $reason);
            if ($job->engineer_id) {
                Notification::send($job->engineer_id, "Job {$job->job_no} reopened - revisit required", 'engineer/job/view:' . $job->id);
            }
            AuditLog::add('job_reopened', 'job', $job->id, $reason);
        });
    }

    public static function cancel(ServiceJob $job, User $admin, ?string $reason): void
    {
        if ($job->isFinished()) {
            throw new DomainException('This job is already closed.');
        }
        if (!$reason) {
            throw new DomainException('Please write the reason for cancelling.');
        }
        self::transaction(function () use ($job, $admin, $reason) {
            JobAssignment::updateAll(
                ['status' => 'reassigned', 'reason' => 'Job cancelled', 'responded_at' => time()],
                ['job_id' => $job->id, 'status' => 'pending']
            );
            $job->status = 'cancelled';
            $job->save(false);
            self::history($job, $admin, 'Cancelled: ' . $reason);
            AuditLog::add('job_cancelled', 'job', $job->id, $reason);
        });
    }

    // ------------------------------------------------------ Charges and invoice

    /**
     * Adds a part or other charge. The Super Admin can add until the job is closed;
     * the engineer only while working on the job.
     */
    public static function addCharge(ServiceJob $job, User $user, string $type, string $description, $qty, $rate): JobCharge
    {
        self::mustEditCharges($job, $user);
        $description = trim($description);
        if (!isset(JobCharge::TYPES[$type])) {
            throw new DomainException('Please select Part or Other charge.');
        }
        if ($description === '') {
            throw new DomainException('Please write the name of the part or charge.');
        }
        if (!is_numeric($qty) || $qty <= 0 || $qty > 9999) {
            throw new DomainException('Enter a valid quantity.');
        }
        if (!is_numeric($rate) || $rate < 0 || $rate > 9999999) {
            throw new DomainException('Enter a valid price.');
        }
        $charge = new JobCharge([
            'job_id' => $job->id,
            'type' => $type,
            'description' => mb_substr($description, 0, 200),
            'qty' => round((float) $qty, 2),
            'rate' => round((float) $rate, 2),
            'amount' => round((float) $qty * (float) $rate, 2),
            'added_by' => $user->id,
        ]);
        $charge->save(false);
        unset($job->charges);
        return $charge;
    }

    /**
     * The engineer uses a part from his/her own stock on this job.
     * The engineer's count goes down by itself and the part is added to the job's charges
     * at the price the Super Admin has set.
     */
    public static function usePart(ServiceJob $job, User $engineer, int $partId, $qty): JobCharge
    {
        self::mustOwn($job, $engineer);
        self::mustEditCharges($job, $engineer);
        $qty = PartService::wholeNumber($qty, 1);
        $part = Part::findOne($partId);
        if (!$part) {
            throw new DomainException('Please select a part.');
        }
        $charge = self::transaction(function () use ($job, $engineer, $part, $qty) {
            PartService::useFromEngineer($engineer, $part, $qty, $job->id);
            $charge = new JobCharge([
                'job_id' => $job->id,
                'type' => 'part',
                'description' => $part->name,
                'qty' => $qty,
                'rate' => (float) $part->price,
                'amount' => round($qty * (float) $part->price, 2),
                'added_by' => $engineer->id,
                'part_id' => $part->id,
                'stock_engineer_id' => $engineer->id,
            ]);
            $charge->save(false);

            $left = PartService::qtyWith($engineer->id, $part->id);
            Notification::toAdmins(
                "{$engineer->name} used $qty x {$part->name} on job {$job->job_no} of {$job->customer->name}. "
                . ($left ? "$left left with {$engineer->name}." : "{$engineer->name} has no {$part->name} left."),
                'admin/job/view:' . $job->id
            );
            return $charge;
        });
        unset($job->charges);
        return $charge;
    }

    /**
     * An engineer can remove only the lines that engineer added.
     * A part that came from an engineer's stock goes back to that engineer.
     */
    public static function removeCharge(ServiceJob $job, User $user, int $chargeId): void
    {
        self::mustEditCharges($job, $user);
        $where = ['id' => $chargeId, 'job_id' => $job->id];
        if (!$user->isAdmin()) {
            $where['added_by'] = $user->id;
        }
        self::transaction(function () use ($where, $job, $user) {
            $charge = JobCharge::findOne($where);
            // delete() tells how many rows went, so a double click cannot give the part back twice.
            if (!$charge || !$charge->delete()) {
                throw new DomainException('This charge cannot be removed.');
            }
            if ($charge->part_id && $charge->stock_engineer_id) {
                PartService::cancelUse((int) $charge->stock_engineer_id, (int) $charge->part_id, (int) $charge->qty,
                    $job->id, $user->id);
            }
        });
        unset($job->charges);
    }

    /** Super Admin sets the service charge (not below the minimum) and the freight charge. */
    public static function setCharges(ServiceJob $job, User $admin, $serviceCharge, $freight): void
    {
        self::mustEditCharges($job, $admin);
        if (!is_numeric($serviceCharge) || !is_numeric($freight) || $serviceCharge < 0 || $freight < 0
            || $serviceCharge > 9999999 || $freight > 9999999) {
            throw new DomainException('Enter valid amounts.');
        }
        $min = $job->minCharge();
        if ((float) $serviceCharge < $min) {
            throw new DomainException('The service charge cannot be less than the minimum '
                . $job->service_mode . ' charge (Rs. ' . number_format($min, 2) . ').');
        }
        $job->service_charge = round((float) $serviceCharge, 2);
        $job->freight_charge = round((float) $freight, 2);
        $job->save(false);
        AuditLog::add('job_charges', 'job', $job->id, "service {$job->service_charge}, freight {$job->freight_charge}");
    }

    /**
     * Gives the job an invoice number (only once). The Super Admin or the job's engineer can do it.
     * Nothing is sent: the invoice goes to the customer by hand from WhatsApp (see CustomerMessage).
     */
    public static function generateInvoice(ServiceJob $job, User $user): void
    {
        if (!$user->isAdmin()) {
            self::mustOwn($job, $user);
        }
        if ($job->invoice_no) {
            return;
        }
        if (!$job->canInvoice()) {
            throw new DomainException('The invoice can be made after the engineer completes the work.');
        }
        if ($job->grandTotal() <= 0) {
            throw new DomainException('Please add the charges first. The total is zero.');
        }
        self::transaction(function () use ($job) {
            $db = Yii::$app->db;
            // The row is locked, so two invoices never get the same number.
            $seq = (int) $db->createCommand("SELECT value FROM settings WHERE name = 'invoice_seq' FOR UPDATE")->queryScalar() + 1;
            $db->createCommand()->upsert('settings', ['name' => 'invoice_seq', 'value' => (string) $seq])->execute();

            $job->service_charge = $job->serviceCharge(); // the minimum charge is fixed in the invoice
            $job->invoice_no = sprintf('INV-%s-%05d', gmdate('Y'), $seq);
            $job->invoice_at = time();
            $job->invoice_token = Yii::$app->security->generateRandomString(32);
            $job->save(false);
            AuditLog::add('invoice_created', 'job', $job->id, $job->invoice_no);
        });
    }

    private static function mustEditCharges(ServiceJob $job, User $user): void
    {
        if (!$job->chargesOpen()) {
            throw new DomainException('Charges cannot be changed after the job is closed. Reopen the job to change them.');
        }
        if (!$user->isAdmin()) {
            self::mustOwn($job, $user);
            self::mustBeWorking($job);
        }
    }

    /**
     * Alert (bell) for the Super Admin when the engineer moves the job forward:
     * who did what, for which customer, on which job.
     */
    private static function tellAdmins(ServiceJob $job, User $engineer, ?string $note): void
    {
        $name = $engineer->name;
        $customer = $job->customer->name;
        $device = $job->category->name;
        $messages = [
            'on_the_way' => "$name is on the way to $customer",
            'reached_customer' => "$name reached the location of $customer",
            'work_started' => "$name started the $device work for $customer",
            'device_received' => "$name received the $device of $customer at the shop",
            'diagnosis_started' => "$name started checking the $device of $customer",
            'work_in_progress' => "$name started the $device repair work for $customer",
            'on_hold' => "$name put the work for $customer on hold",
            'work_resumed' => "$name started the work for $customer again",
        ];
        if (!isset($messages[$job->status])) {
            return;
        }
        $text = $messages[$job->status] . " - job {$job->job_no}";
        if ($note) {
            $text .= ". Note: $note";
        }
        Notification::toAdmins($text, 'admin/job/view:' . $job->id);
    }

    // ---------------------------------------------------------------- Helpers

    /** An engineer can use only the jobs assigned to that engineer. */
    public static function mustOwn(ServiceJob $job, User $engineer): void
    {
        if (!$engineer->isEngineer() || (int) $job->engineer_id !== (int) $engineer->id) {
            throw new DomainException('This job is not assigned to you.');
        }
    }

    private static function mustBeWorking(ServiceJob $job): void
    {
        if ($job->status === 'assigned' || $job->isFinished() || $job->status === 'work_completed') {
            throw new DomainException('Notes and photos can be added only while you are working on the job.');
        }
    }

    private static function history(ServiceJob $job, User $user, ?string $note): void
    {
        (new JobStatusHistory([
            'job_id' => $job->id,
            'status' => $job->status,
            'user_id' => $user->id,
            'note' => $note ? mb_substr($note, 0, 250) : null,
        ]))->save(false);
    }

    /**
     * Checks type and size of uploaded photos.
     * @param UploadedFile[] $files
     */
    public static function checkPhotos(array $files): void
    {
        $p = Yii::$app->params;
        if (count($files) > $p['uploadMaxFiles']) {
            throw new DomainException("You can upload up to {$p['uploadMaxFiles']} photos at a time.");
        }
        $validator = new \yii\validators\FileValidator([
            'extensions' => $p['uploadExtensions'],
            'maxSize' => $p['uploadMaxSize'],
        ]);
        foreach ($files as $file) {
            if (!$validator->validate($file, $error)) {
                throw new DomainException($error);
            }
        }
    }

    /**
     * Saves already-checked photos in the private upload folder with a random name.
     * @param UploadedFile[] $files
     */
    private static function savePhotos(array $files, array $link, ?int $userId): void
    {
        $base = Yii::getAlias(Yii::$app->params['uploadPath']);
        foreach ($files as $file) {
            $dir = gmdate('Y/m');
            FileHelper::createDirectory("$base/$dir");
            $name = Yii::$app->security->generateRandomString(32) . '.' . strtolower($file->extension);
            if (!$file->saveAs("$base/$dir/$name")) {
                throw new \RuntimeException('Could not save the uploaded file.');
            }
            (new JobAttachment($link + [
                'uploaded_by' => $userId,
                'file_path' => "$dir/$name",
                'original_name' => mb_substr($file->name, 0, 250),
                'mime_type' => FileHelper::getMimeType("$base/$dir/$name"),
                'size' => $file->size,
            ]))->save(false);
        }
    }

    private static function transaction(callable $work)
    {
        $tx = Yii::$app->db->beginTransaction();
        try {
            $result = $work();
            $tx->commit();
            return $result;
        } catch (\Throwable $e) {
            $tx->rollBack();
            throw $e;
        }
    }
}
