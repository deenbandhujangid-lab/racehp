<?php

namespace app\controllers\admin;

use app\models\Enquiry;
use app\models\EnquiryForm;
use app\models\ServiceCategory;
use app\services\JobService;
use DomainException;
use Yii;
use yii\data\ActiveDataProvider;
use yii\web\NotFoundHttpException;
use yii\web\UploadedFile;

class EnquiryController extends BaseController
{
    protected $postOnly = ['status'];

    public function actionIndex($q = null, $status = null, $category = null, $from = null, $to = null)
    {
        $query = Enquiry::find()->joinWith('customer')->with('category');
        $query->andFilterWhere(['enquiries.status' => $status, 'enquiries.category_id' => $category]);
        if ($q !== null && trim($q) !== '') {
            $q = trim($q);
            $query->andWhere(['or',
                ['like', 'enquiries.enquiry_no', $q],
                ['like', 'customers.name', $q],
                ['like', 'customers.mobile', $q],
            ]);
        }
        if ($from && strtotime($from)) {
            $query->andWhere(['>=', 'enquiries.created_at', strtotime($from)]);
        }
        if ($to && strtotime($to)) {
            $query->andWhere(['<', 'enquiries.created_at', strtotime($to . ' +1 day')]);
        }

        return $this->render('index', [
            'provider' => new ActiveDataProvider([
                'query' => $query->orderBy(['enquiries.id' => SORT_DESC]),
                'pagination' => ['pageSize' => 15],
            ]),
            'categories' => ServiceCategory::options(),
        ]);
    }

    public function actionView($id)
    {
        return $this->render('view', ['enquiry' => $this->find($id)]);
    }

    /** Enquiry received by phone or walk-in. */
    public function actionCreate()
    {
        $form = new EnquiryForm(['source' => 'phone']);
        if ($form->load(Yii::$app->request->post())) {
            $form->photos = UploadedFile::getInstances($form, 'photos');
            if ($form->source === 'website') {
                $form->source = 'phone';
            }
            if ($form->validate()) {
                $enquiry = JobService::createEnquiry($form);
                $this->ok("Enquiry {$enquiry->enquiry_no} saved.");
                return $this->redirect(['view', 'id' => $enquiry->id]);
            }
        }
        return $this->render('create', ['model' => $form, 'categories' => ServiceCategory::options()]);
    }

    public function actionStatus($id)
    {
        $enquiry = $this->find($id);
        try {
            JobService::setEnquiryStatus(
                $enquiry,
                (string) Yii::$app->request->post('status'),
                trim((string) Yii::$app->request->post('admin_notes')) ?: null
            );
            $this->ok('Enquiry updated.');
        } catch (DomainException $e) {
            $this->fail($e->getMessage());
        }
        return $this->redirect(['view', 'id' => $enquiry->id]);
    }

    private function find($id)
    {
        $enquiry = Enquiry::findOne((int) $id);
        if (!$enquiry) {
            throw new NotFoundHttpException('Enquiry not found.');
        }
        return $enquiry;
    }
}
