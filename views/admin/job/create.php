<?php
/**
 * New job, or job created from an enquiry.
 *
 * @var yii\web\View $this
 * @var app\models\JobForm $model
 * @var app\models\Enquiry|null $enquiry
 * @var array $categories
 */

use app\models\EngineerProfile;
use app\models\ServiceJob;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = $enquiry ? 'Create Job from ' . $enquiry->enquiry_no : 'New Job';
$back = $enquiry ? ['/admin/enquiry/view', 'id' => $enquiry->id] : ['index'];
?>
<a class="small" href="<?= Url::to($back) ?>">&larr; Back</a>
<h1 class="page-title mt-1 mb-1"><?= Html::encode($this->title) ?></h1>
<p class="muted">Check the details, choose Onsite or Offsite, pick an engineer and save. You can also assign the engineer later.</p>

<div class="card p-3 p-md-4" style="max-width: 860px">
    <?php $form = ActiveForm::begin() ?>
    <div class="row g-3">
        <div class="col-sm-6"><?= $form->field($model, 'name')->textInput(['maxlength' => 100]) ?></div>
        <div class="col-sm-6"><?= $form->field($model, 'mobile')->input('tel', ['maxlength' => 10]) ?></div>
        <div class="col-sm-6"><?= $form->field($model, 'category_id')->dropDownList($categories, ['prompt' => 'Select device']) ?></div>
        <div class="col-sm-6"><?= $form->field($model, 'device_brand_model')->textInput(['maxlength' => 150]) ?></div>
        <div class="col-12"><?= $form->field($model, 'problem')->textarea(['rows' => 3]) ?></div>
        <div class="col-sm-4">
            <?= $form->field($model, 'service_mode')->dropDownList([
                'onsite' => 'Onsite - engineer visits the customer',
                'offsite' => 'Offsite - work at the shop',
            ]) ?>
        </div>
        <div class="col-sm-4"><?= $form->field($model, 'priority')->dropDownList(ServiceJob::PRIORITIES) ?></div>
        <div class="col-sm-4"><?= $form->field($model, 'scheduled_at')->input('datetime-local') ?></div>
        <div class="col-sm-8"><?= $form->field($model, 'address')->textarea(['rows' => 2])->hint('Needed for an onsite job.') ?></div>
        <div class="col-sm-4"><?= $form->field($model, 'pincode')->textInput(['maxlength' => 6]) ?></div>
        <div class="col-12"><?= $form->field($model, 'admin_notes')->textarea(['rows' => 2, 'placeholder' => 'Optional. The engineer will see this.']) ?></div>
        <div class="col-12">
            <?php
            // Each option remembers the engineer type, so the list can follow Onsite / Offsite.
            $items = [];
            $optionAttrs = [];
            foreach ($engineers as $e) {
                if (!$e->profile) {
                    continue;
                }
                $items[$e->id] = $e->name . ' - ' . EngineerProfile::TYPES[$e->profile->engineer_type]
                    . ', ' . EngineerProfile::AVAILABILITY[$e->profile->availability]
                    . ', ' . count($e->activeJobs) . ' job(s) in hand';
                $optionAttrs[$e->id] = ['data-type' => $e->profile->engineer_type];
            }
            ?>
            <?= $form->field($model, 'engineer_id')->dropDownList($items, [
                'prompt' => 'Assign later',
                'options' => $optionAttrs,
            ])->hint($items
                ? 'Optional. Only engineers who do the selected service type can be chosen.'
                : 'No active engineer yet. ' . Html::a('Add an engineer', ['/admin/engineer/create']) . ' first, or assign later.') ?>
        </div>
    </div>
    <div class="mt-3 d-flex gap-2">
        <?= Html::submitButton('Save Job', ['class' => 'btn btn-primary fw-bold px-4']) ?>
        <a class="btn btn-outline-secondary" href="<?= Url::to($back) ?>">Cancel</a>
    </div>
    <?php ActiveForm::end() ?>
</div>
<?php
$this->registerJs(<<<JS
function filterEngineers() {
    var mode = $('#jobform-service_mode').val();
    $('#jobform-engineer_id option[data-type]').each(function () {
        var type = $(this).data('type');
        var fits = type === 'both' || type === mode;
        $(this).prop('disabled', !fits).prop('hidden', !fits);
        if (!fits && this.selected) { $('#jobform-engineer_id').val(''); }
    });
}
$('#jobform-service_mode').on('change', filterEngineers);
filterEngineers();
JS);
