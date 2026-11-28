<?php

namespace app\controllers\admin;

use app\models\Enquiry;
use app\models\JobForm;
use app\models\ServiceCategory;
use app\models\ServiceJob;
use app\models\Status;
use app\models\User;
use app\services\JobService;
use DomainException;
use Yii;
use yii\data\ActiveDataProvider;
use yii\web\NotFoundHttpException;

class JobController extends BaseController
{
    protected $postOnly = ['assign', 'close', 'reopen', 'cancel', 'charges', 'charge-add', 'charge-remove', 'invoice-generate', 'invoice-send'];

    public function actionIndex($q = null, $status = null, $group = null, $mode = null, $engineer = null)
    {
        $query = ServiceJob::find()->joinWith('customer')->with('category', 'engineer');
        $query->andFilterWhere([
            'service_jobs.status' => $status,
            'service_jobs.service_mode' => $mode,
            'service_jobs.engineer_id' => $engineer,
        ]);
        if ($group === 'assigned') {
            $query->andWhere(['service_jobs.status' => ['assigned', 'accepted']]);
        } elseif ($group === 'progress') {
            $query->andWhere(['service_jobs.status' => Status::IN_PROGRESS]);
        } elseif ($group === 'pending') {
            $query->andWhere(['not in', 'service_jobs.status', Status::FINISHED]);
        }
        if ($q !== null && trim($q) !== '') {
            $q = trim($q);
            $query->andWhere(['or',
                ['like', 'service_jobs.job_no', $q],
                ['like', 'customers.name', $q],
                ['like', 'customers.mobile', $q],
            ]);
        }

        return $this->render('index', [
            'provider' => new ActiveDataProvider([
                'query' => $query->orderBy(['service_jobs.id' => SORT_DESC]),
                'pagination' => ['pageSize' => 15],
            ]),
            'engineers' => $this->engineerNames(),
        ]);
    }

    public function actionView($id)
    {
        $job = $this->find($id);

        // Engineers who can do this kind of work (onsite / offsite).
        $engineers = [];
        $all = User::find()->with('profile', 'activeJobs')
            ->where(['role' => 'engineer', 'is_active' => 1])->orderBy('name')->all();
        foreach ($all as $e) {
            if (!$e->profile || !$e->profile->canDo($job->service_mode) || $e->id == $job->engineer_id) {
                continue;
            }
            $label = $e->name . ' - ' . \app\models\EngineerProfile::AVAILABILITY[$e->profile->availability];
            $label .= ', ' . count($e->activeJobs) . ' job(s) in hand';
            if (in_array($job->category_id, $e->profile->skillIds())) {
                $label .= ', knows ' . $job->category->name;
            }
            $engineers[$e->id] = $label;
        }

        return $this->render('view', ['job' => $job, 'engineers' => $engineers]);
    }

    /** New job, or "convert enquiry to job" when enquiry_id is given. */
    public function actionCreate($enquiry_id = null)
    {
        $enquiry = null;
        $form = new JobForm();
        if ($enquiry_id) {
            $enquiry = Enquiry::findOne((int) $enquiry_id);
            if (!$enquiry) {
                throw new NotFoundHttpException('Enquiry not found.');
            }
            if ($enquiry->job) {
                return $this->redirect(['view', 'id' => $enquiry->job->id]);
            }
            $form->fillFromEnquiry($enquiry);
        }

        if ($form->load(Yii::$app->request->post()) && $form->validate()) {
            try {
                $job = JobService::createJob($form, $this->admin(), $enquiry);
                if ($form->engineer_id) {
                    try {
                        JobService::assign($job, (int) $form->engineer_id, $this->admin());
                        $this->ok("Job {$job->job_no} created and assigned. The engineer will see it in the app.");
                    } catch (DomainException $e) {
                        $this->fail("Job {$job->job_no} created, but not assigned: " . $e->getMessage());
                    }
                } else {
                    $this->ok("Job {$job->job_no} created. Now assign an engineer.");
                }
                return $this->redirect(['view', 'id' => $job->id]);
            } catch (DomainException $e) {
                $this->fail($e->getMessage());
            }
        }
        return $this->render('create', [
            'model' => $form,
            'enquiry' => $enquiry,
            'categories' => ServiceCategory::options(),
            'engineers' => User::find()->with('profile', 'activeJobs')
                ->where(['role' => 'engineer', 'is_active' => 1])->orderBy('name')->all(),
        ]);
    }

    public function actionAssign($id)
    {
        return $this->run_($id, function ($job) {
            JobService::assign($job, (int) Yii::$app->request->post('engineer_id'), $this->admin(), $this->reason());
            return 'Engineer assigned. The engineer will see the job in the app.';
        });
    }

    public function actionClose($id)
    {
        return $this->run_($id, function ($job) {
            JobService::close($job, $this->admin());
            return 'Job closed as Completed.';
        });
    }

    public function actionReopen($id)
    {
        return $this->run_($id, function ($job) {
            JobService::reopen($job, $this->admin(), $this->reason());
            return 'Job reopened. Status is now Revisit Required.';
        });
    }

    public function actionCancel($id)
    {
        return $this->run_($id, function ($job) {
            JobService::cancel($job, $this->admin(), $this->reason());
            return 'Job cancelled.';
        });
    }

    /** Service charge and freight charge. */
    public function actionCharges($id)
    {
        return $this->run_($id, function ($job) {
            $post = Yii::$app->request;
            JobService::setCharges($job, $this->admin(), $post->post('service_charge'), $post->post('freight_charge'));
            return 'Charges saved.';
        });
    }

    /** One part or other charge. */
    public function actionChargeAdd($id)
    {
        return $this->run_($id, function ($job) {
            $post = Yii::$app->request;
            JobService::addCharge($job, $this->admin(), (string) $post->post('type'), (string) $post->post('description'),
                $post->post('qty'), $post->post('rate'));
            return 'Charge added.';
        });
    }

    public function actionChargeRemove($id, $charge)
    {
        return $this->run_($id, function ($job) use ($charge) {
            JobService::removeCharge($job, $this->admin(), (int) $charge);
            return 'Charge removed.';
        });
    }

    public function actionInvoiceGenerate($id)
    {
        return $this->run_($id, function ($job) {
            JobService::generateInvoice($job, $this->admin());
            return "Invoice {$job->invoice_no} is ready.";
        });
    }

    /** Sends the invoice (with the latest charges) to the customer again. */
    public function actionInvoiceSend($id)
    {
        return $this->run_($id, function ($job) {
            JobService::sendInvoice($job, $this->admin());
            return "Invoice {$job->invoice_no} sent to the customer. See \"WhatsApp messages to customer\" below.";
        });
    }

    /** Printable invoice. */
    public function actionInvoice($id)
    {
        $job = $this->find($id);
        if (!$job->invoice_no) {
            $this->fail('The invoice is not made yet.');
            return $this->redirect(['view', 'id' => $job->id]);
        }
        return $this->renderPartial('@app/views/site/invoice', ['job' => $job]);
    }

    private function run_($id, callable $work)
    {
        $job = $this->find($id);
        try {
            $this->ok($work($job));
        } catch (DomainException $e) {
            $this->fail($e->getMessage());
        }
        return $this->redirect(['view', 'id' => $job->id]);
    }

    private function reason()
    {
        return trim((string) Yii::$app->request->post('reason')) ?: null;
    }

    private function engineerNames()
    {
        return User::find()->select('name')->where(['role' => 'engineer'])->orderBy('name')->indexBy('id')->column();
    }

    private function find($id)
    {
        $job = ServiceJob::findOne((int) $id);
        if (!$job) {
            throw new NotFoundHttpException('Job not found.');
        }
        return $job;
    }
}
