<?php

namespace app\models;

/**
 * @property int $id
 * @property string $job_no
 * @property int $enquiry_id
 * @property int $customer_id
 * @property int $category_id
 * @property string $device_brand_model
 * @property string $problem
 * @property string $service_mode
 * @property string $priority
 * @property string $address
 * @property string $pincode
 * @property int $scheduled_at
 * @property int $engineer_id
 * @property string $status
 * @property string $admin_notes
 * @property int $completed_at
 * @property int $created_at
 * @property int $updated_at
 * @property Customer $customer
 * @property ServiceCategory $category
 * @property User $engineer
 * @property Enquiry $enquiry
 * @property JobStatusHistory[] $history
 * @property JobAssignment[] $assignments
 * @property JobWorkLog[] $workLogs
 */
class ServiceJob extends BaseRecord
{
    const MODES = ['onsite' => 'Onsite', 'offsite' => 'Offsite'];
    const PRIORITIES = ['normal' => 'Normal', 'urgent' => 'Urgent'];

    public static function tableName()
    {
        return 'service_jobs';
    }

    public function getCustomer()
    {
        return $this->hasOne(Customer::class, ['id' => 'customer_id']);
    }

    public function getCategory()
    {
        return $this->hasOne(ServiceCategory::class, ['id' => 'category_id']);
    }

    public function getEngineer()
    {
        return $this->hasOne(User::class, ['id' => 'engineer_id']);
    }

    public function getEnquiry()
    {
        return $this->hasOne(Enquiry::class, ['id' => 'enquiry_id']);
    }

    public function getHistory()
    {
        return $this->hasMany(JobStatusHistory::class, ['job_id' => 'id'])->orderBy(['id' => SORT_DESC]);
    }

    public function getAssignments()
    {
        return $this->hasMany(JobAssignment::class, ['job_id' => 'id'])->orderBy(['id' => SORT_DESC]);
    }

    public function getWorkLogs()
    {
        return $this->hasMany(JobWorkLog::class, ['job_id' => 'id'])->orderBy(['id' => SORT_DESC]);
    }

    /**
     * History as one engineer may see it: own steps with notes, Super Admin steps
     * without notes, and nothing about other engineers.
     * @return JobStatusHistory[]
     */
    public function historyFor(User $engineer)
    {
        $rows = [];
        foreach ($this->getHistory()->with('user')->all() as $h) {
            $own = (int) $h->user_id === (int) $engineer->id;
            if (!$own && $h->user && $h->user->isEngineer()) {
                continue;
            }
            if (!$own) {
                $h->note = null;
            }
            $rows[] = $h;
        }
        return $rows;
    }

    /** Photos of the job plus the photos the customer sent with the enquiry. */
    public function allAttachments()
    {
        $q = JobAttachment::find()->where(['job_id' => $this->id]);
        if ($this->enquiry_id) {
            $q->orWhere(['enquiry_id' => $this->enquiry_id]);
        }
        return $q->orderBy('id')->all();
    }

    public function statusLabel()
    {
        return Status::label($this->status);
    }

    public function isFinished()
    {
        return in_array($this->status, Status::FINISHED, true);
    }

    /** Next statuses the engineer may choose now. */
    public function nextStatuses()
    {
        return Status::next($this->service_mode, $this->status);
    }

    public function canComplete()
    {
        return in_array($this->status, Status::CAN_COMPLETE, true);
    }
}
