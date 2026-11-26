<?php
/**
 * @var yii\web\View $this
 * @var app\models\EngineerForm $model
 * @var array $categories
 */

use app\models\EngineerProfile;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = $model->isNew() ? 'Add Engineer' : 'Edit Engineer';
?>
<a class="small" href="<?= Url::to(['index']) ?>">&larr; All engineers</a>
<h1 class="page-title mt-1 mb-3"><?= $this->title ?></h1>

<div class="card p-3 p-md-4" style="max-width: 860px">
    <?php $form = ActiveForm::begin() ?>
    <div class="row g-3">
        <div class="col-sm-6"><?= $form->field($model, 'name')->textInput(['maxlength' => 100]) ?></div>
        <div class="col-sm-6"><?= $form->field($model, 'mobile')->input('tel', ['maxlength' => 10]) ?></div>
        <div class="col-sm-6"><?= $form->field($model, 'email')->input('email')->label('Email (optional)') ?></div>
        <div class="col-sm-6"><?= $form->field($model, 'service_area')->textInput(['maxlength' => 150]) ?></div>
        <div class="col-sm-6"><?= $form->field($model, 'username')->textInput(['maxlength' => 50, 'autocomplete' => 'off'])->hint('The engineer can also log in with the mobile number.') ?></div>
        <div class="col-sm-6"><?= $form->field($model, 'password')->passwordInput(['autocomplete' => 'new-password'])->hint('At least 6 characters.') ?></div>
        <div class="col-sm-6">
            <?= $form->field($model, 'engineer_type')->dropDownList([
                'onsite' => 'Onsite - visits customers',
                'offsite' => 'Offsite - works at the shop',
                'both' => 'Both',
            ]) ?>
        </div>
        <div class="col-sm-6"><?= $form->field($model, 'availability')->dropDownList(EngineerProfile::AVAILABILITY) ?></div>
        <div class="col-12"><?= $form->field($model, 'skills')->checkboxList($categories, ['itemOptions' => ['labelOptions' => ['class' => 'me-3']]]) ?></div>
        <div class="col-12"><?= $form->field($model, 'is_active')->checkbox() ?></div>
    </div>
    <div class="mt-3 d-flex gap-2">
        <?= Html::submitButton('Save Engineer', ['class' => 'btn btn-primary fw-bold px-4']) ?>
        <a class="btn btn-outline-secondary" href="<?= Url::to(['index']) ?>">Cancel</a>
    </div>
    <?php ActiveForm::end() ?>
</div>
