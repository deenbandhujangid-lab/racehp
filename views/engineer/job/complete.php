<?php
/**
 * Engineer: completion form.
 *
 * @var yii\web\View $this
 * @var app\models\ServiceJob $job
 * @var app\models\CompleteForm $model
 */

use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Complete ' . $job->job_no;
?>
<a class="small" href="<?= Url::to(['view', 'id' => $job->id]) ?>">&larr; Back to job</a>

<div class="card p-3 mt-2">
    <div class="fw-bold fs-5 mb-1">Complete Job</div>
    <div class="muted small mb-3"><?= Html::encode($job->customer->name) ?> &middot; <?= Html::encode($job->category->name) ?></div>

    <?php $form = ActiveForm::begin(['options' => ['enctype' => 'multipart/form-data']]) ?>

    <?= $form->field($model, 'work_performed')->textarea(['rows' => 3, 'placeholder' => 'Example: Replaced hard disk and installed Windows']) ?>
    <?= $form->field($model, 'parts_used')->textarea(['rows' => 2, 'placeholder' => 'Example: 1 x 500GB SSD (optional)']) ?>

    <div class="mb-3">
        <label class="form-label"><?= Html::encode($model->getAttributeLabel('resolved')) ?></label>
        <div class="row g-2 choice-group">
            <div class="col-6">
                <input type="radio" class="btn-check" name="CompleteForm[resolved]" id="res-yes" value="1" <?= $model->resolved ? 'checked' : '' ?>>
                <label class="btn w-100 py-2 fw-bold" for="res-yes">✅ Yes</label>
            </div>
            <div class="col-6">
                <input type="radio" class="btn-check" name="CompleteForm[resolved]" id="res-no" value="0" <?= $model->resolved ? '' : 'checked' ?>>
                <label class="btn w-100 py-2 fw-bold" for="res-no">❌ No, revisit needed</label>
            </div>
        </div>
    </div>

    <div id="revisitBox" style="<?= $model->resolved ? 'display:none' : '' ?>">
        <?= $form->field($model, 'revisit_reason')->textInput(['maxlength' => 250, 'placeholder' => 'Example: Part not available today']) ?>
    </div>

    <?= $form->field($model, 'note')->textarea(['rows' => 2, 'placeholder' => 'Optional']) ?>
    <?= $form->field($model, 'customer_confirm_name')->textInput(['maxlength' => 100]) ?>
    <?= $form->field($model, 'photos[]')->fileInput(['multiple' => true, 'accept' => 'image/jpeg,image/png,image/webp'])
        ->label('Before / after photos')->hint('Optional') ?>

    <?= Html::submitButton('Submit', ['class' => 'btn btn-success btn-big w-100']) ?>
    <?php ActiveForm::end() ?>
</div>

<?php
$this->registerJs(<<<JS
$('input[name="CompleteForm[resolved]"]').on('change', function () {
    $('#revisitBox').toggle(this.value === '0');
});
JS);
