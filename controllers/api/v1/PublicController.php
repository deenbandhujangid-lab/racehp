<?php

namespace app\controllers\api\v1;

use app\models\EnquiryForm;
use app\models\ServiceCategory;
use app\services\JobService;
use Yii;
use yii\web\UploadedFile;

/**
 * Public API: no login needed.
 */
class PublicController extends BaseApiController
{
    /** GET /api/v1/public/services */
    public function actionServices()
    {
        $list = [];
        foreach (ServiceCategory::active() as $c) {
            $list[] = ['id' => (int) $c->id, 'name' => $c->name, 'description' => $c->description];
        }
        return $this->ok($list);
    }

    /** POST /api/v1/public/enquiries */
    public function actionEnquiries()
    {
        $form = new EnquiryForm(['scenario' => EnquiryForm::SCENARIO_WEBSITE]);
        $form->load(Yii::$app->request->getBodyParams(), '');
        $form->source = 'website';
        $form->photos = UploadedFile::getInstancesByName('photos');
        if (!$form->validate()) {
            return $this->error('Please check the form.', 422, $form->getFirstErrors());
        }
        $enquiry = JobService::createEnquiry($form);
        Yii::$app->response->statusCode = 201;
        return $this->ok(['enquiry_no' => $enquiry->enquiry_no], 'Thank you. The shop will contact you soon.');
    }
}
