<?php

namespace app\controllers\engineer;

use app\models\CompleteForm;
use app\models\ServiceJob;
use app\models\Status;
use app\models\User;
use app\services\JobService;
use DomainException;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\UploadedFile;

/**
 * Engineer screens (mobile friendly). An engineer sees only his/her own jobs.
 */
class JobController extends Controller
{
    public $layout = 'engineer';

    const TABS = [
        'new' => ['New', ['assigned']],
        'accepted' => ['Accepted', ['accepted']],
        'progress' => ['In Progress', Status::IN_PROGRESS],
        'done' => ['Completed', ['work_completed', 'completed']],
    ];

    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [[
                    'allow' => true,
                    'roles' => ['@'],
                    'matchCallback' => function () {
                        return Yii::$app->user->identity->isEngineer();
                    },
                ]],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => array_fill_keys(['accept', 'reject', 'status', 'note', 'photo', 'charge-add', 'charge-remove', 'part-use', 'invoice-generate'], ['post']),
            ],
        ];
    }

    public function actionIndex($tab = null)
    {
        $me = $this->me();
        $counts = [];
        foreach (self::TABS as $key => [$label, $statuses]) {
            $counts[$key] = (int) ServiceJob::find()->where(['engineer_id' => $me->id, 'status' => $statuses])->count();
        }
        if (!isset(self::TABS[$tab])) {
            // Open the tab that needs attention first.
            $tab = $counts['new'] ? 'new' : ($counts['progress'] ? 'progress' : ($counts['accepted'] ? 'accepted' : 'new'));
        }

        return $this->render('index', [
            'tab' => $tab,
            'counts' => $counts,
            'jobs' => ServiceJob::find()->with('customer', 'category')
                ->where(['engineer_id' => $me->id, 'status' => self::TABS[$tab][1]])
                ->orderBy(['updated_at' => SORT_DESC])->limit(50)->all(),
        ]);
    }

    public function actionView($id)
    {
        return $this->render('view', [
            'job' => $this->find($id),
            'myParts' => \app\models\EngineerPart::inHand($this->me()->id),
        ]);
    }

    public function actionAccept($id)
    {
        return $this->do($id, function ($job) {
            JobService::respond($job, $this->me(), true);
            return 'Job accepted. Tell the customer with the green WhatsApp button.';
        });
    }

    public function actionReject($id)
    {
        $job = $this->find($id);
        try {
            JobService::respond($job, $this->me(), false, trim((string) Yii::$app->request->post('reason')) ?: null);
            Yii::$app->session->setFlash('success', 'Job rejected. The shop will give it to another engineer.');
            return $this->redirect(['index']); // the job is no longer mine
        } catch (DomainException $e) {
            Yii::$app->session->setFlash('error', $e->getMessage());
            return $this->redirect(['view', 'id' => $job->id]);
        }
    }

    public function actionStatus($id)
    {
        return $this->do($id, function ($job) {
            $status = (string) Yii::$app->request->post('status');
            JobService::changeStatus($job, $this->me(), $status, trim((string) Yii::$app->request->post('note')) ?: null);
            return 'Status updated: ' . Status::label($status) . '. Tell the customer with the green WhatsApp button.';
        });
    }

    public function actionNote($id)
    {
        return $this->do($id, function ($job) {
            JobService::addNote($job, $this->me(), (string) Yii::$app->request->post('note'));
            return 'Note saved.';
        });
    }

    public function actionPhoto($id)
    {
        return $this->do($id, function ($job) {
            JobService::addPhotos($job, $this->me(), UploadedFile::getInstancesByName('photos'));
            return 'Photo uploaded.';
        });
    }

    public function actionChargeAdd($id)
    {
        return $this->do($id, function ($job) {
            $post = Yii::$app->request;
            JobService::addCharge($job, $this->me(), (string) $post->post('type'), (string) $post->post('description'),
                $post->post('qty'), $post->post('rate'));
            return 'Charge added.';
        });
    }

    /** Uses a part from the engineer's own stock. The count goes down by itself. */
    public function actionPartUse($id)
    {
        return $this->do($id, function ($job) {
            $post = Yii::$app->request;
            $charge = JobService::usePart($job, $this->me(), (int) $post->post('part_id'), $post->post('qty'));
            return (float) $charge->qty . ' x ' . $charge->description . ' used. Your stock is updated.';
        });
    }

    public function actionChargeRemove($id, $charge)
    {
        return $this->do($id, function ($job) use ($charge) {
            JobService::removeCharge($job, $this->me(), (int) $charge);
            return 'Charge removed.';
        });
    }

    /** Makes the invoice. The engineer then sends it to the customer from WhatsApp. */
    public function actionInvoiceGenerate($id)
    {
        return $this->do($id, function ($job) {
            JobService::generateInvoice($job, $this->me());
            return "Invoice {$job->invoice_no} is ready. Now send it to the customer with the green WhatsApp button.";
        });
    }

    public function actionComplete($id)
    {
        $job = $this->find($id);
        if (!$job->canComplete()) {
            Yii::$app->session->setFlash('error', 'The job can be completed only after the work is started.');
            return $this->redirect(['view', 'id' => $job->id]);
        }
        $form = new CompleteForm();
        if ($form->load(Yii::$app->request->post())) {
            $form->photos = UploadedFile::getInstances($form, 'photos');
            if ($form->validate()) {
                try {
                    JobService::complete($job, $this->me(), $form);
                    Yii::$app->session->setFlash('success', $form->resolved
                        ? 'Job submitted. The shop will review and close it.'
                        : 'Saved as Revisit Required.');
                    return $this->redirect(['view', 'id' => $job->id]);
                } catch (DomainException $e) {
                    Yii::$app->session->setFlash('error', $e->getMessage());
                }
            }
        }
        return $this->render('complete', ['job' => $job, 'model' => $form]);
    }

    private function do($id, callable $work)
    {
        $job = $this->find($id);
        try {
            Yii::$app->session->setFlash('success', $work($job));
        } catch (DomainException $e) {
            Yii::$app->session->setFlash('error', $e->getMessage());
        }
        return $this->redirect(['view', 'id' => $job->id]);
    }

    /** @return User */
    private function me()
    {
        return Yii::$app->user->identity;
    }

    /** Finds a job only when it is assigned to the logged-in engineer. */
    private function find($id)
    {
        $job = ServiceJob::findOne(['id' => (int) $id, 'engineer_id' => $this->me()->id]);
        if (!$job) {
            throw new NotFoundHttpException('Job not found.');
        }
        return $job;
    }
}
