<?php
/**
 * @var yii\web\View $this
 * @var app\models\Enquiry $enquiry
 */

use app\helpers\H;
use app\models\Enquiry;
use app\models\Status;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = $enquiry->enquiry_no;
$c = $enquiry->customer;
$job = $enquiry->job;
$statusChoices = Enquiry::STATUSES;
unset($statusChoices['converted']);
?>
<a class="small" href="<?= Url::to(['index']) ?>">&larr; All enquiries</a>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-1 mb-3">
    <h1 class="page-title"><?= Html::encode($enquiry->enquiry_no) ?> <?= Status::badge($enquiry->status, $enquiry->statusLabel()) ?></h1>
    <div class="d-flex gap-2">
        <a class="btn btn-outline-primary" href="tel:<?= Html::encode($c->mobile) ?>">📞 Call Customer</a>
        <a class="btn btn-outline-success" target="_blank" rel="noopener" href="<?= Html::encode(H::waUrl($c->mobile, "Hello {$c->name}, this is " . Yii::$app->name . " about your enquiry {$enquiry->enquiry_no}.")) ?>">💬 WhatsApp</a>
        <?php if ($job): ?>
            <a class="btn btn-success" href="<?= Url::to(['/admin/job/view', 'id' => $job->id]) ?>">Open Job <?= Html::encode($job->job_no) ?></a>
        <?php elseif (!in_array($enquiry->status, ['not_interested', 'cancelled'])): ?>
            <a class="btn btn-primary" href="<?= Url::to(['/admin/job/create', 'enquiry_id' => $enquiry->id]) ?>">Create Job &rarr;</a>
        <?php endif ?>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header">Enquiry details</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-sm-6"><div class="small-label">Customer</div><?= Html::encode($c->name) ?></div>
                    <div class="col-sm-6"><div class="small-label">Mobile</div><a href="tel:<?= Html::encode($c->mobile) ?>"><?= Html::encode($c->mobile) ?></a></div>
                    <div class="col-sm-6"><div class="small-label">Device</div><?= Html::encode($enquiry->category->name) ?><?= $enquiry->device_brand_model ? ' &middot; ' . Html::encode($enquiry->device_brand_model) : '' ?></div>
                    <div class="col-sm-6"><div class="small-label">Service wanted</div><?= Enquiry::MODES[$enquiry->service_mode] ?? '' ?></div>
                    <div class="col-12"><div class="small-label">Problem</div><div class="pre-line"><?= Html::encode($enquiry->problem) ?></div></div>
                    <div class="col-sm-8"><div class="small-label">Address</div><div class="pre-line"><?= Html::encode($enquiry->address ?: '-') ?> <?= Html::encode($enquiry->pincode) ?></div></div>
                    <div class="col-sm-4"><div class="small-label">Preferred time</div><?= H::dt($enquiry->preferred_at) ?></div>
                    <div class="col-sm-6"><div class="small-label">Received</div><?= H::dt($enquiry->created_at) ?></div>
                    <div class="col-sm-6"><div class="small-label">Source</div><?= Enquiry::SOURCES[$enquiry->source] ?? '' ?></div>
                    <?php if ($enquiry->attachments): ?>
                        <div class="col-12">
                            <div class="small-label">Photos from customer</div>
                            <div class="photos">
                                <?php foreach ($enquiry->attachments as $a): ?>
                                    <a href="<?= Url::to(['/file/view', 'id' => $a->id]) ?>" target="_blank"><img src="<?= Url::to(['/file/view', 'id' => $a->id]) ?>" alt="Photo"></a>
                                <?php endforeach ?>
                            </div>
                        </div>
                    <?php endif ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card">
            <div class="card-header">Status and notes</div>
            <div class="card-body">
                <?php if ($enquiry->status === 'converted'): ?>
                    <p class="mb-2">This enquiry is converted to a job. Work continues on the job page.</p>
                    <?php if ($enquiry->admin_notes): ?>
                        <div class="small-label">Notes</div>
                        <div class="pre-line"><?= Html::encode($enquiry->admin_notes) ?></div>
                    <?php endif ?>
                <?php else: ?>
                    <?= Html::beginForm(['status', 'id' => $enquiry->id]) ?>
                    <label class="form-label">Status</label>
                    <?= Html::dropDownList('status', $enquiry->status, $statusChoices, ['class' => 'form-select mb-3']) ?>
                    <label class="form-label">Internal notes</label>
                    <?= Html::textarea('admin_notes', $enquiry->admin_notes, ['class' => 'form-control mb-3', 'rows' => 4, 'maxlength' => 2000, 'placeholder' => 'Example: Called the customer, visit tomorrow 11 AM']) ?>
                    <button class="btn btn-outline-primary w-100">Save</button>
                    <?= Html::endForm() ?>
                    <hr>
                    <p class="muted small mb-0">After talking to the customer, press <b>Create Job</b> to start the work.</p>
                <?php endif ?>
            </div>
        </div>
    </div>
</div>
