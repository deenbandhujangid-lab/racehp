<?php

namespace app\controllers\api\v1;

use app\models\CompleteForm;
use app\models\LoginForm;
use app\models\ServiceJob;
use app\models\Status;
use app\models\User;
use app\services\JobService;
use DomainException;
use Yii;
use yii\web\UploadedFile;

/**
 * Engineer mobile app API. Send the token from login in the header:
 *   Authorization: Bearer <token>
 * Every job endpoint checks that the job is assigned to the logged-in engineer.
 */
class EngineerController extends BaseApiController
{
    /** @var User */
    private $engineer;

    public function beforeAction($action)
    {
        if (!parent::beforeAction($action)) {
            return false;
        }
        if ($action->id === 'login') {
            return true;
        }
        $header = (string) Yii::$app->request->headers->get('Authorization');
        $user = preg_match('/^Bearer\s+(\S+)$/', $header, $m) ? User::findIdentityByAccessToken($m[1]) : null;
        if (!$user || !$user->isEngineer()) {
            Yii::$app->response->data = $this->error('Please log in again.', 401);
            return false;
        }
        $this->engineer = $user;
        return true;
    }

    /** POST /api/v1/engineer/login  {username, password} */
    public function actionLogin()
    {
        $form = new LoginForm([
            'username' => (string) $this->body('username'),
            'password' => (string) $this->body('password'),
        ]);
        $user = $form->validate() ? $form->getUser() : null;
        if (!$user || !$user->isEngineer()) {
            return $this->error('Wrong username or password, or the account is disabled.', 401);
        }
        return $this->ok([
            'token' => $user->issueAccessToken(),
            'engineer' => ['id' => (int) $user->id, 'name' => $user->name, 'mobile' => $user->mobile],
        ]);
    }

    /** POST /api/v1/engineer/logout - the token stops working */
    public function actionLogout()
    {
        $this->engineer->updateAttributes(['access_token' => null]);
        return $this->ok();
    }

    /** GET /api/v1/engineer/me */
    public function actionMe()
    {
        $u = $this->engineer;
        $p = $u->profile;
        $skills = [];
        if ($p) {
            $skills = \app\models\ServiceCategory::find()->select('name')->where(['id' => $p->skillIds()])->column();
        }
        return $this->ok([
            'id' => (int) $u->id,
            'name' => $u->name,
            'mobile' => $u->mobile,
            'engineer_type' => $p ? $p->engineer_type : null,
            'availability' => $p ? $p->availability : null,
            'skills' => $skills,
        ]);
    }

    /**
     * GET /api/v1/engineer/notifications?after=ID
     * The app calls this again and again to learn about new jobs.
     */
    public function actionNotifications($after = 0)
    {
        $rows = \app\models\Notification::find()
            ->where(['user_id' => $this->engineer->id])->andWhere(['>', 'id', (int) $after])
            ->orderBy('id')->limit(20)->all();
        $items = [];
        foreach ($rows as $n) {
            $jobId = ($n->url && strpos($n->url, ':') !== false) ? (int) explode(':', $n->url)[1] : null;
            $items[] = ['id' => (int) $n->id, 'title' => $n->title, 'job_id' => $jobId, 'at' => gmdate('c', $n->created_at)];
        }
        $last = (int) \app\models\Notification::find()->where(['user_id' => $this->engineer->id])->max('id');
        return $this->ok(['last_id' => $last, 'items' => $items]);
    }

    /** GET /api/v1/engineer/files/{id} - a photo of one of my jobs */
    public function actionFile($id)
    {
        $file = \app\models\JobAttachment::findOne((int) $id);
        $mine = false;
        if ($file && is_file($file->fullPath())) {
            $q = ServiceJob::find()->where(['engineer_id' => $this->engineer->id]);
            $file->job_id ? $q->andWhere(['id' => $file->job_id]) : $q->andWhere(['enquiry_id' => $file->enquiry_id]);
            $mine = $q->exists();
        }
        if (!$mine) {
            return $this->error('File not found.', 404);
        }
        Yii::$app->response->format = \yii\web\Response::FORMAT_RAW;
        return Yii::$app->response->sendFile($file->fullPath(), $file->original_name, [
            'mimeType' => $file->mime_type,
            'inline' => true,
        ]);
    }

    /** GET /api/v1/engineer/my-jobs */
    public function actionMyJobs()
    {
        $jobs = ServiceJob::find()->with('customer', 'category')
            ->where(['engineer_id' => $this->engineer->id])
            ->orderBy(['updated_at' => SORT_DESC])->limit(100)->all();
        return $this->ok(array_map([$this, 'summary'], $jobs));
    }

    /** GET /api/v1/engineer/jobs/{id} */
    public function actionJob($id)
    {
        if (!($job = $this->find($id))) {
            return $this->error('Job not found.', 404);
        }
        $data = $this->summary($job) + [
            'customer_mobile' => $job->customer->mobile,
            'address' => $job->address,
            'pincode' => $job->pincode,
            'problem' => $job->problem,
            'instructions' => $job->admin_notes,
            'next_statuses' => $job->nextStatuses(),
            'can_complete' => $job->canComplete(),
            'can_add_notes' => !in_array($job->status, ['assigned', 'work_completed', 'completed', 'cancelled'], true),
            'updated_at' => gmdate('c', $job->updated_at),
            'photos' => [],
            'history' => [],
            'work_logs' => [],
            'charges' => [],
        ];
        $data['can_add_charges'] = $data['can_add_notes'];
        $data['invoice'] = [
            'can_send' => $job->canInvoice(),
            'invoice_no' => $job->invoice_no,
            'url' => $job->invoice_no ? \yii\helpers\Url::to(['/site/invoice', 'token' => $job->invoice_token], true) : null,
            'service_charge' => $job->serviceCharge(),
            'parts' => $job->chargesTotal('part'),
            'other' => $job->chargesTotal('other'),
            'freight' => (float) $job->freight_charge,
            'total' => $job->grandTotal(),
        ];
        foreach ($job->charges as $c) {
            $data['charges'][] = ['id' => (int) $c->id, 'type' => $c->type, 'description' => $c->description,
                'qty' => (float) $c->qty, 'rate' => (float) $c->rate, 'amount' => (float) $c->amount,
                'can_remove' => $data['can_add_charges'] && (int) $c->added_by === (int) $this->engineer->id];
        }
        foreach ($job->allAttachments() as $a) {
            $data['photos'][] = ['id' => (int) $a->id, 'name' => $a->original_name, 'from_customer' => $a->uploaded_by === null];
        }
        foreach ($job->historyFor($this->engineer) as $h) {
            $data['history'][] = ['status' => $h->status, 'label' => Status::label($h->status),
                'note' => $h->note, 'at' => gmdate('c', $h->created_at)];
        }
        foreach ($job->getWorkLogs()->where(['engineer_id' => $this->engineer->id])->all() as $l) {
            $data['work_logs'][] = ['type' => $l->type, 'note' => $l->note, 'work_performed' => $l->work_performed,
                'parts_used' => $l->parts_used, 'at' => gmdate('c', $l->created_at)];
        }
        return $this->ok($data);
    }

    /** POST /api/v1/engineer/jobs/{id}/accept */
    public function actionAccept($id)
    {
        return $this->act($id, function ($job) {
            JobService::respond($job, $this->engineer, true);
        });
    }

    /** POST /api/v1/engineer/jobs/{id}/reject  {reason} */
    public function actionReject($id)
    {
        return $this->act($id, function ($job) {
            JobService::respond($job, $this->engineer, false, trim((string) $this->body('reason')) ?: null);
        });
    }

    /** POST /api/v1/engineer/jobs/{id}/status  {status, note} */
    public function actionStatus($id)
    {
        return $this->act($id, function ($job) {
            JobService::changeStatus($job, $this->engineer, (string) $this->body('status'),
                trim((string) $this->body('note')) ?: null);
        });
    }

    /** POST /api/v1/engineer/jobs/{id}/work-log  {note} */
    public function actionWorkLog($id)
    {
        return $this->act($id, function ($job) {
            JobService::addNote($job, $this->engineer, (string) $this->body('note'));
        });
    }

    /** POST /api/v1/engineer/jobs/{id}/attachments  (multipart: photos[]) */
    public function actionAttachments($id)
    {
        return $this->act($id, function ($job) {
            JobService::addPhotos($job, $this->engineer, UploadedFile::getInstancesByName('photos'));
        });
    }

    /** POST /api/v1/engineer/jobs/{id}/charges  {type: part|other, description, qty, rate} */
    public function actionAddCharge($id)
    {
        return $this->act($id, function ($job) {
            JobService::addCharge($job, $this->engineer, (string) $this->body('type'), (string) $this->body('description'),
                $this->body('qty', 1), $this->body('rate'));
        });
    }

    /** POST /api/v1/engineer/jobs/{id}/charges/{charge}/delete */
    public function actionRemoveCharge($id, $charge)
    {
        return $this->act($id, function ($job) use ($charge) {
            JobService::removeCharge($job, $this->engineer, (int) $charge);
        });
    }

    /** POST /api/v1/engineer/jobs/{id}/invoice - makes the invoice if needed and sends it to the customer */
    public function actionInvoice($id)
    {
        return $this->act($id, function ($job) {
            JobService::sendInvoice($job, $this->engineer);
        });
    }

    /** POST /api/v1/engineer/jobs/{id}/complete  {work_performed, resolved, ...} */
    public function actionComplete($id)
    {
        $form = new CompleteForm();
        $form->load(Yii::$app->request->getBodyParams(), '');
        $form->photos = UploadedFile::getInstancesByName('photos');
        if (!$form->validate()) {
            return $this->error('Please check the form.', 422, $form->getFirstErrors());
        }
        return $this->act($id, function ($job) use ($form) {
            JobService::complete($job, $this->engineer, $form);
        });
    }

    private function act($id, callable $work)
    {
        if (!($job = $this->find($id))) {
            return $this->error('Job not found.', 404);
        }
        try {
            $work($job);
        } catch (DomainException $e) {
            return $this->error($e->getMessage());
        }
        $job->refresh();
        return $this->ok(['status' => $job->status, 'status_label' => $job->statusLabel(),
            'next_statuses' => $job->engineer_id ? $job->nextStatuses() : []]);
    }

    /** Only a job assigned to the logged-in engineer is returned. */
    private function find($id)
    {
        return ServiceJob::findOne(['id' => (int) $id, 'engineer_id' => $this->engineer->id]);
    }

    private function summary(ServiceJob $job)
    {
        return [
            'id' => (int) $job->id,
            'job_no' => $job->job_no,
            'customer_name' => $job->customer->name,
            'category' => $job->category->name,
            'device' => $job->device_brand_model,
            'service_mode' => $job->service_mode,
            'priority' => $job->priority,
            'scheduled_at' => $job->scheduled_at ? gmdate('c', $job->scheduled_at) : null,
            'status' => $job->status,
            'status_label' => $job->statusLabel(),
        ];
    }
}
