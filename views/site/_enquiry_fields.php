<?php
/**
 * Enquiry form fields, shared by the website and the admin "new enquiry" page.
 *
 * @var yii\web\View $this
 * @var yii\bootstrap5\ActiveForm $form
 * @var app\models\EnquiryForm $model
 * @var array $categories
 */

use app\models\Enquiry;
use yii\helpers\Html;

$modeHelp = [
    'onsite' => ['🏠 At my home / office', 'Engineer visits you'],
    'offsite' => ['🏪 At the shop', 'You bring the device'],
    'not_sure' => ['📞 Not sure', 'Shop will call and guide'],
];
?>
<div class="row g-3">
    <div class="col-sm-6"><?= $form->field($model, 'name')->textInput(['maxlength' => 100, 'autocomplete' => 'name']) ?></div>
    <div class="col-sm-6"><?= $form->field($model, 'mobile')->input('tel', ['maxlength' => 10, 'inputmode' => 'numeric', 'placeholder' => '10 digit number']) ?></div>
    <div class="col-sm-6"><?= $form->field($model, 'category_id')->dropDownList($categories, ['prompt' => 'Select device']) ?></div>
    <div class="col-sm-6"><?= $form->field($model, 'device_brand_model')->textInput(['maxlength' => 150, 'placeholder' => 'Example: HP Pavilion 15 (optional)']) ?></div>
    <div class="col-12"><?= $form->field($model, 'problem')->textarea(['rows' => 3, 'placeholder' => 'Example: Laptop is not starting']) ?></div>

    <div class="col-12">
        <label class="form-label"><?= Html::encode($model->getAttributeLabel('service_mode')) ?></label>
        <div class="row g-2 choice-group">
            <?php foreach ($modeHelp as $value => [$title, $hint]): ?>
                <div class="col-sm-4">
                    <input type="radio" class="btn-check" name="EnquiryForm[service_mode]" id="mode-<?= $value ?>"
                           value="<?= $value ?>" <?= $model->service_mode === $value ? 'checked' : '' ?>>
                    <label class="btn w-100 py-2" for="mode-<?= $value ?>">
                        <span class="fw-bold d-block"><?= $title ?></span>
                        <span class="small muted"><?= $hint ?></span>
                    </label>
                </div>
            <?php endforeach ?>
        </div>
        <?= Html::error($model, 'service_mode', ['class' => 'text-danger small']) ?>
    </div>

    <div class="col-sm-8"><?= $form->field($model, 'address')->textarea(['rows' => 2])->hint('Needed for a home / office visit.') ?></div>
    <div class="col-sm-4"><?= $form->field($model, 'pincode')->textInput(['maxlength' => 6, 'inputmode' => 'numeric']) ?></div>
    <div class="col-sm-6"><?= $form->field($model, 'preferred_at')->input('datetime-local')->hint('Optional') ?></div>
    <div class="col-sm-6">
        <?= $form->field($model, 'photos[]')->fileInput(['multiple' => true, 'accept' => 'image/jpeg,image/png,image/webp'])
            ->label('Photos')->hint('Optional. JPG or PNG, up to 5 MB each.') ?>
    </div>
</div>
