<?php

namespace app\controllers;

use app\models\Enquiry;
use app\models\EnquiryForm;
use app\models\LoginForm;
use app\models\ServiceCategory;
use app\services\JobService;
use Yii;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\UploadedFile;

/**
 * Public customer website + login page.
 */
class SiteController extends Controller
{
    public function behaviors()
    {
        return [
            'verbs' => ['class' => VerbFilter::class, 'actions' => ['logout' => ['post']]],
        ];
    }

    public function actions()
    {
        return ['error' => ['class' => \yii\web\ErrorAction::class]];
    }

    public function actionIndex()
    {
        return $this->render('index', ['categories' => ServiceCategory::active()]);
    }

    public function actionEnquiry($category = null)
    {
        $form = new EnquiryForm(['scenario' => EnquiryForm::SCENARIO_WEBSITE, 'category_id' => $category]);

        if ($form->load(Yii::$app->request->post())) {
            $form->source = 'website';
            $form->photos = UploadedFile::getInstances($form, 'photos');
            if ($form->validate()) {
                $enquiry = JobService::createEnquiry($form);
                Yii::$app->session->setFlash('enquiryNo', $enquiry->enquiry_no);
                return $this->redirect(['thanks']);
            }
        }
        return $this->render('enquiry', ['model' => $form, 'categories' => ServiceCategory::options()]);
    }

    public function actionThanks()
    {
        $no = Yii::$app->session->getFlash('enquiryNo');
        if (!$no) {
            return $this->redirect(['index']);
        }
        return $this->render('thanks', ['enquiryNo' => $no]);
    }

    /** Invoice page for the customer. Opens only with the secret link sent on WhatsApp. */
    public function actionInvoice($token)
    {
        $job = \app\models\ServiceJob::findOne(['invoice_token' => (string) $token]);
        if (!$job || !$job->invoice_no) {
            throw new \yii\web\NotFoundHttpException('Invoice not found.');
        }
        return $this->renderPartial('invoice', ['job' => $job]);
    }

    public function actionLogin()
    {
        if (!Yii::$app->user->isGuest) {
            return $this->redirect($this->homeFor(Yii::$app->user->identity));
        }
        $model = new LoginForm();
        if ($model->load(Yii::$app->request->post()) && $model->login()) {
            return $this->redirect($this->homeFor(Yii::$app->user->identity));
        }
        $model->password = '';
        return $this->render('login', ['model' => $model]);
    }

    public function actionLogout()
    {
        Yii::$app->user->logout();
        return $this->redirect(['login']);
    }

    private function homeFor($user)
    {
        return $user->isAdmin() ? ['/admin/dashboard/index'] : ['/engineer/job/index'];
    }
}
