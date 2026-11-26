<?php
/**
 * Customer enquiry form.
 *
 * @var yii\web\View $this
 * @var app\models\EnquiryForm $model
 * @var array $categories
 */

use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

$this->title = 'Book a Service';
?>
<div class="row justify-content-center">
    <div class="col-lg-8">
        <h1 class="page-title mb-1">Book a Service</h1>
        <p class="muted">Fill this short form. The shop will call you to confirm.</p>

        <div class="card p-3 p-md-4">
            <?php $form = ActiveForm::begin(['options' => ['enctype' => 'multipart/form-data']]) ?>

            <?= $this->render('_enquiry_fields', ['form' => $form, 'model' => $model, 'categories' => $categories]) ?>

            <div class="mt-2">
                <?= $form->field($model, 'consent')->checkbox() ?>
            </div>

            <?= Html::submitButton('Send Enquiry', ['class' => 'btn btn-primary btn-lg w-100 fw-bold mt-2']) ?>
            <p class="muted small text-center mt-3 mb-0">
                This is an enquiry, not a confirmed booking. The shop confirms after calling you.
            </p>
            <?php ActiveForm::end() ?>
        </div>
    </div>
</div>
