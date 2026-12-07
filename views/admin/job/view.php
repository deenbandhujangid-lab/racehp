<?php
/**
 * Job page: details, assignment, tracking of progress, review and close.
 *
 * @var yii\web\View $this
 * @var app\models\ServiceJob $job
 * @var array $engineers  engineers who can take this job
 */

use app\helpers\H;
use app\models\Status;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = $job->job_no;
$c = $job->customer;
$photos = $job->allAttachments();
$completion = null;
foreach ($job->workLogs as $log) {
    if ($log->type === 'completion') {
        $completion = $log;
        break;
    }
}

// One line that tells the Super Admin what to do now.
$todo = [
    'needs_assignment' => ['danger', 'Next step: assign an engineer to this job.'],
    'assigned' => ['warning', 'Waiting for the engineer to accept or reject the job.'],
    'accepted' => ['info', 'The engineer accepted the job and will start soon.'],
    'work_completed' => ['success', 'The engineer finished the work. Please review and close the job.'],
    'revisit_required' => ['danger', 'A revisit is needed. The same engineer can continue, or you can reassign the job.'],
    'completed' => ['secondary', 'This job is completed and closed.'],
    'cancelled' => ['secondary', 'This job is cancelled.'],
][$job->status] ?? ['primary', 'The engineer is working on this job.'];
?>
<a class="small" href="<?= Url::to(['index']) ?>">&larr; All jobs</a>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-1 mb-3">
    <h1 class="page-title">
        <?= Html::encode($job->job_no) ?> <?= Status::badge($job->status) ?>
        <?php if ($job->priority === 'urgent'): ?><span class="badge text-bg-danger">Urgent</span><?php endif ?>
    </h1>
    <div class="d-flex gap-2">
        <a class="btn btn-outline-primary" href="tel:<?= Html::encode($c->mobile) ?>">📞 Call Customer</a>
        <a class="btn btn-outline-success" target="_blank" rel="noopener" href="<?= Html::encode(H::waUrl($c->mobile, "Hello {$c->name}, this is " . Yii::$app->name . " about your service job {$job->job_no}.")) ?>">💬 WhatsApp</a>
    </div>
</div>

<div class="alert alert-<?= $todo[0] ?> py-2"><?= $todo[1] ?></div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header">Job details</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-sm-6"><div class="small-label">Customer</div><?= Html::encode($c->name) ?></div>
                    <div class="col-sm-6"><div class="small-label">Mobile</div><a href="tel:<?= Html::encode($c->mobile) ?>"><?= Html::encode($c->mobile) ?></a></div>
                    <div class="col-sm-6"><div class="small-label">Device</div><?= Html::encode($job->category->name) ?><?= $job->device_brand_model ? ' &middot; ' . Html::encode($job->device_brand_model) : '' ?></div>
                    <div class="col-sm-6"><div class="small-label">Service type</div><?= $job->service_mode === 'onsite' ? '🏠 Onsite (visit customer)' : '🏪 Offsite (at shop)' ?></div>
                    <div class="col-12"><div class="small-label">Problem</div><div class="pre-line"><?= Html::encode($job->problem) ?></div></div>
                    <?php if ($job->address): ?>
                        <div class="col-sm-8"><div class="small-label">Address</div><div class="pre-line"><?= Html::encode($job->address) ?> <?= Html::encode($job->pincode) ?></div></div>
                    <?php endif ?>
                    <div class="col-sm-4"><div class="small-label">Scheduled</div><?= H::dt($job->scheduled_at) ?></div>
                    <?php if ($job->admin_notes): ?>
                        <div class="col-12"><div class="small-label">Instructions for engineer</div><div class="pre-line"><?= Html::encode($job->admin_notes) ?></div></div>
                    <?php endif ?>
                    <div class="col-sm-4"><div class="small-label">Created</div><?= H::dt($job->created_at) ?></div>
                    <div class="col-sm-4"><div class="small-label">Last update</div><?= H::dt($job->updated_at) ?></div>
                    <div class="col-sm-4"><div class="small-label">Completed</div><?= H::dt($job->completed_at) ?></div>
                    <?php if ($job->enquiry): ?>
                        <div class="col-12"><div class="small-label">From enquiry</div><a href="<?= Url::to(['/admin/enquiry/view', 'id' => $job->enquiry_id]) ?>"><?= Html::encode($job->enquiry->enquiry_no) ?></a></div>
                    <?php endif ?>
                </div>
            </div>
        </div>

        <?php if ($completion): ?>
            <div class="card mb-3">
                <div class="card-header">Engineer's completion report</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12"><div class="small-label">Work done</div><div class="pre-line"><?= Html::encode($completion->work_performed) ?></div></div>
                        <div class="col-sm-6"><div class="small-label">Parts / materials used</div><div class="pre-line"><?= Html::encode($completion->parts_used ?: '-') ?></div></div>
                        <div class="col-sm-6"><div class="small-label">Problem solved?</div><?= $completion->resolved ? '✅ Yes' : '❌ No - revisit needed' ?></div>
                        <div class="col-sm-6"><div class="small-label">Remarks</div><div class="pre-line"><?= Html::encode($completion->note ?: '-') ?></div></div>
                        <div class="col-sm-6"><div class="small-label">Confirmed by customer</div><?= Html::encode($completion->customer_confirm_name ?: '-') ?></div>
                        <div class="col-12 muted small">Submitted by <?= Html::encode($completion->engineer->name) ?> on <?= H::dt($completion->created_at) ?></div>
                    </div>
                </div>
            </div>
        <?php endif ?>

        <?= $this->render('_charges', ['job' => $job]) ?>

        <div class="card mb-3">
            <div class="card-header">Work notes and photos</div>
            <div class="card-body">
                <?php $notes = array_filter($job->workLogs, function ($l) { return $l->type === 'note'; }) ?>
                <?php foreach ($notes as $log): ?>
                    <div class="mb-3">
                        <div class="pre-line"><?= Html::encode($log->note) ?></div>
                        <div class="muted small"><?= Html::encode($log->engineer->name) ?> &middot; <?= H::dt($log->created_at) ?></div>
                    </div>
                <?php endforeach ?>
                <?php if ($photos): ?>
                    <div class="photos">
                        <?php foreach ($photos as $a): ?>
                            <a href="<?= Url::to(['/file/view', 'id' => $a->id]) ?>" target="_blank" title="<?= $a->uploaded_by ? 'From engineer' : 'From customer' ?>">
                                <img src="<?= Url::to(['/file/view', 'id' => $a->id]) ?>" alt="Photo">
                            </a>
                        <?php endforeach ?>
                    </div>
                <?php endif ?>
                <?php if (!$notes && !$photos): ?>
                    <div class="muted">No notes or photos yet.</div>
                <?php endif ?>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-header">Engineer</div>
            <div class="card-body">
                <?php if ($job->engineer): ?>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <div class="fw-bold fs-5"><?= Html::encode($job->engineer->name) ?></div>
                            <a href="tel:<?= Html::encode($job->engineer->mobile) ?>">📞 <?= Html::encode($job->engineer->mobile) ?></a>
                        </div>
                        <?= Status::badge($job->status) ?>
                    </div>
                <?php endif ?>

                <?php if (!$job->isFinished()): ?>
                    <?= Html::beginForm(['assign', 'id' => $job->id]) ?>
                    <label class="form-label"><?= $job->engineer_id ? 'Give this job to another engineer' : 'Select engineer' ?></label>
                    <?= Html::dropDownList('engineer_id', null, $engineers, ['class' => 'form-select mb-2', 'prompt' => 'Select engineer', 'required' => true]) ?>
                    <?php if ($job->engineer_id): ?>
                        <?= Html::textInput('reason', '', ['class' => 'form-control mb-2', 'placeholder' => 'Reason for the change', 'required' => true, 'maxlength' => 200]) ?>
                    <?php endif ?>
                    <button class="btn <?= $job->engineer_id ? 'btn-outline-primary' : 'btn-primary' ?> w-100 fw-bold" <?= $engineers ? '' : 'disabled' ?>>
                        <?= $job->engineer_id ? 'Reassign Job' : 'Assign Engineer' ?>
                    </button>
                    <?= Html::endForm() ?>
                    <?php if (!$engineers): ?>
                        <div class="text-danger small mt-2">No other active <?= $job->service_mode ?> engineer found.
                            <a href="<?= Url::to(['/admin/engineer/create']) ?>">Add an engineer</a></div>
                    <?php else: ?>
                        <div class="muted small mt-2">Only active engineers who do <?= $job->service_mode ?> work are shown.</div>
                    <?php endif ?>
                <?php endif ?>

                <?php if ($job->service_mode === 'onsite' && in_array($job->status, ['on_the_way'])): ?>
                    <div class="alert alert-light border small mt-3 mb-0">📍 Live location on a map comes with the mobile app (Phase 2). The status and time below update now.</div>
                <?php endif ?>
            </div>
        </div>

        <?= $this->render('_whatsapp', ['job' => $job]) ?>

        <?php if (in_array($job->status, ['work_completed', 'completed']) || !$job->isFinished()): ?>
            <div class="card mb-3">
                <div class="card-header">Actions</div>
                <div class="card-body d-grid gap-3">
                    <?php if ($job->status === 'work_completed'): ?>
                        <?= Html::beginForm(['close', 'id' => $job->id]) ?>
                        <button class="btn btn-success w-100 fw-bold">✔ Review OK - Close Job</button>
                        <?= Html::endForm() ?>
                    <?php endif ?>
                    <?php if (in_array($job->status, ['work_completed', 'completed'])): ?>
                        <?= Html::beginForm(['reopen', 'id' => $job->id]) ?>
                        <div class="input-group">
                            <?= Html::textInput('reason', '', ['class' => 'form-control', 'placeholder' => 'Reason to reopen', 'required' => true, 'maxlength' => 200]) ?>
                            <button class="btn btn-outline-danger">Reopen</button>
                        </div>
                        <?= Html::endForm() ?>
                    <?php endif ?>
                    <?php if (!$job->isFinished()): ?>
                        <?= Html::beginForm(['cancel', 'id' => $job->id], 'post', ['onsubmit' => "return confirm('Cancel this job?')"]) ?>
                        <div class="input-group">
                            <?= Html::textInput('reason', '', ['class' => 'form-control', 'placeholder' => 'Reason to cancel', 'required' => true, 'maxlength' => 200]) ?>
                            <button class="btn btn-outline-secondary">Cancel Job</button>
                        </div>
                        <?= Html::endForm() ?>
                    <?php endif ?>
                </div>
            </div>
        <?php endif ?>

        <div class="card mb-3">
            <div class="card-header">Job timeline</div>
            <div class="card-body">
                <ul class="timeline">
                    <?php foreach ($job->history as $h): ?>
                        <li>
                            <div class="fw-semibold"><?= Html::encode(Status::label($h->status)) ?></div>
                            <?php if ($h->note): ?><div class="small"><?= Html::encode($h->note) ?></div><?php endif ?>
                            <div class="muted small"><?= H::dt($h->created_at) ?><?= $h->user ? ' &middot; ' . Html::encode($h->user->name) : '' ?></div>
                        </li>
                    <?php endforeach ?>
                </ul>
            </div>
        </div>

        <?php if (count($job->assignments) > 0): ?>
            <div class="card">
                <div class="card-header">Assignment history</div>
                <div class="list-group list-group-flush">
                    <?php foreach ($job->assignments as $a): ?>
                        <div class="list-group-item">
                            <div class="d-flex justify-content-between">
                                <span class="fw-semibold"><?= Html::encode($a->engineer->name) ?></span>
                                <span class="small"><?= ucfirst($a->status) ?></span>
                            </div>
                            <div class="muted small"><?= H::dt($a->created_at) ?><?= $a->reason ? ' &middot; ' . Html::encode($a->reason) : '' ?></div>
                        </div>
                    <?php endforeach ?>
                </div>
            </div>
        <?php endif ?>
    </div>
</div>
