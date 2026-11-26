<?php
/**
 * Enquiry received by phone or walk-in.
 *
 * @var yii\web\View $this
 * @var app\models\EnquiryForm $model
 * @var array $categories
 */

use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'New Enquiry';
?>
<a class="small" href="<?= Url::to(['index']) ?>">&larr; All enquiries</a>
<h1 class="page-title mt-1 mb-3">New Enquiry (Phone / Walk-in)</h1>

<div class="card p-3 p-md-4" style="max-width: 860px">
    <?php $form = ActiveForm::begin(['options' => ['enctype' => 'multipart/form-data']]) ?>

    <div class="row g-3 mb-3">
        <div class="col-sm-6">
            <?= $form->field($model, 'source')->dropDownList(['phone' => 'Phone call', 'walk_in' => 'Walk-in'])->label('How did the customer contact?') ?>
        </div>
    </div>

    <?= $this->render('//site/_enquiry_fields', ['form' => $form, 'model' => $model, 'categories' => $categories]) ?>

    <div class="mt-3 d-flex gap-2">
        <?= Html::submitButton('Save Enquiry', ['class' => 'btn btn-primary fw-bold px-4']) ?>
        <a class="btn btn-outline-secondary" href="<?= Url::to(['index']) ?>">Cancel</a>
    </div>
    <?php ActiveForm::end() ?>
</div>
