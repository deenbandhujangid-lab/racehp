<?php
/**
 * Engineer: one job. The big button always shows the next step.
 *
 * @var yii\web\View $this
 * @var app\models\ServiceJob $job
 */

use app\helpers\H;
use app\models\Status;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = $job->job_no;
$c = $job->customer;
$onsite = $job->service_mode === 'onsite';
$photos = $job->allAttachments();
$working = !in_array($job->status, ['assigned', 'work_completed', 'completed', 'cancelled']);

// Words on the big "next step" button.
$buttonText = [
    'on_the_way' => '🚗 Start Travel (On The Way)',
    'reached_customer' => '📍 I Reached the Customer',
    'work_started' => '🔧 Start Work',
    'device_received' => '📦 Device Received',
    'diagnosis_started' => '🔍 Start Diagnosis',
    'work_in_progress' => '🔧 Start Work',
    'on_hold' => '⏸ Put Work On Hold',
    'work_resumed' => '▶ Resume Work',
];

// Progress line.
$path = $onsite
    ? ['accepted', 'on_the_way', 'reached_customer', 'work_started', 'work_completed']
    : ['accepted', 'device_received', 'diagnosis_started', 'work_in_progress', 'work_completed'];
$pos = array_search($job->status, $path);
if ($pos === false) {
    $pos = in_array($job->status, ['on_hold', 'work_resumed']) ? 3 : ($job->status === 'completed' ? 4 : -1);
}
?>
<a class="small" href="<?= Url::to(['index']) ?>">&larr; My jobs</a>

<div class="card p-3 mt-2 mb-3">
    <div class="d-flex justify-content-between align-items-center">
        <span class="fw-bold"><?= $onsite ? '🏠 Onsite job' : '🏪 Offsite job' ?>
            <?php if ($job->priority === 'urgent'): ?><span class="badge text-bg-danger">Urgent</span><?php endif ?></span>
        <?= Status::badge($job->status) ?>
    </div>
    <div class="steps">
        <?php foreach ($path as $i => $s): ?><span class="<?= $i <= $pos ? 'done' : '' ?>"></span><?php endforeach ?>
    </div>
    <div class="muted small">Last update: <?= H::dt($job->updated_at) ?></div>

    <div class="d-grid gap-2 mt-3">
        <?php if ($job->status === 'assigned'): ?>
            <?= Html::beginForm(['accept', 'id' => $job->id], 'post', ['class' => 'd-grid']) ?>
            <button class="btn btn-success btn-big">✔ Accept Job</button>
            <?= Html::endForm() ?>
            <button class="btn btn-outline-danger" type="button" data-bs-toggle="collapse" data-bs-target="#rejectBox">✖ Reject Job</button>
            <div class="collapse" id="rejectBox">
                <?= Html::beginForm(['reject', 'id' => $job->id]) ?>
                <?= Html::textInput('reason', '', ['class' => 'form-control mb-2', 'placeholder' => 'Why are you rejecting?', 'required' => true, 'maxlength' => 200]) ?>
                <button class="btn btn-danger w-100">Confirm Reject</button>
                <?= Html::endForm() ?>
            </div>
        <?php endif ?>

        <?php foreach ($job->nextStatuses() as $next): ?>
            <?= Html::beginForm(['status', 'id' => $job->id], 'post', ['class' => 'd-grid']) ?>
            <?= Html::hiddenInput('status', $next) ?>
            <button class="btn <?= $next === 'on_hold' ? 'btn-outline-secondary' : 'btn-primary btn-big' ?>"><?= $buttonText[$next] ?? Status::label($next) ?></button>
            <?= Html::endForm() ?>
        <?php endforeach ?>

        <?php if ($job->canComplete()): ?>
            <a class="btn btn-success btn-big" href="<?= Url::to(['complete', 'id' => $job->id]) ?>">✔ Complete Job</a>
        <?php endif ?>

        <?php if ($job->status === 'work_completed'): ?>
            <div class="alert alert-success mb-0">You submitted this job. The shop will review and close it.</div>
        <?php elseif ($job->status === 'completed'): ?>
            <div class="alert alert-success mb-0">This job is completed and closed.</div>
        <?php elseif ($job->status === 'cancelled'): ?>
            <div class="alert alert-secondary mb-0">This job was cancelled by the shop.</div>
        <?php elseif ($job->status === 'revisit_required'): ?>
            <div class="alert alert-warning mb-0">A revisit is needed for this job.</div>
        <?php endif ?>
    </div>
</div>

<div class="card p-3 mb-3">
    <div class="small-label">Customer</div>
    <div class="fw-bold fs-5"><?= Html::encode($c->name) ?></div>
    <div class="d-flex gap-2 mt-2">
        <a class="btn btn-outline-primary flex-fill" href="tel:<?= Html::encode($c->mobile) ?>">📞 Call</a>
        <a class="btn btn-outline-success flex-fill" target="_blank" rel="noopener" href="<?= Html::encode(H::waUrl($c->mobile, "Hello {$c->name}, I am {$job->engineer->name} from " . Yii::$app->name . " for your service job {$job->job_no}.")) ?>">💬 WhatsApp</a>
        <?php if ($onsite && $job->address): ?>
            <a class="btn btn-outline-primary flex-fill" target="_blank" rel="noopener" href="<?= Html::encode(H::mapUrl($job->address, $job->pincode)) ?>">🗺 Open Map</a>
        <?php endif ?>
    </div>
    <?php if ($onsite && $job->address): ?>
        <div class="small-label mt-3">Address</div>
        <div class="pre-line"><?= Html::encode($job->address) ?> <?= Html::encode($job->pincode) ?></div>
    <?php endif ?>
    <?php if ($job->scheduled_at): ?>
        <div class="small-label mt-3">Date and time</div>
        <div><?= H::dt($job->scheduled_at) ?></div>
    <?php endif ?>
</div>

<div class="card p-3 mb-3">
    <div class="small-label">Device</div>
    <div><?= Html::encode($job->category->name) ?><?= $job->device_brand_model ? ' &middot; ' . Html::encode($job->device_brand_model) : '' ?></div>
    <div class="small-label mt-3">Problem</div>
    <div class="pre-line"><?= Html::encode($job->problem) ?></div>
    <?php if ($job->admin_notes): ?>
        <div class="small-label mt-3">Instructions from shop</div>
        <div class="pre-line"><?= Html::encode($job->admin_notes) ?></div>
    <?php endif ?>
    <?php if ($photos): ?>
        <div class="small-label mt-3">Photos</div>
        <div class="photos">
            <?php foreach ($photos as $a): ?>
                <a href="<?= Url::to(['/file/view', 'id' => $a->id]) ?>" target="_blank"><img src="<?= Url::to(['/file/view', 'id' => $a->id]) ?>" alt="Photo"></a>
            <?php endforeach ?>
        </div>
    <?php endif ?>
</div>

<?php if ($working): ?>
    <div class="card p-3 mb-3">
        <div class="fw-bold mb-2">Add work note</div>
        <?= Html::beginForm(['note', 'id' => $job->id]) ?>
        <?= Html::textarea('note', '', ['class' => 'form-control mb-2', 'rows' => 2, 'required' => true, 'maxlength' => 2000, 'placeholder' => 'Example: Hard disk is faulty, needs replacement']) ?>
        <button class="btn btn-outline-primary w-100">Save Note</button>
        <?= Html::endForm() ?>

        <hr>
        <div class="fw-bold mb-2">Upload photo</div>
        <?= Html::beginForm(['photo', 'id' => $job->id], 'post', ['enctype' => 'multipart/form-data']) ?>
        <input type="file" name="photos[]" class="form-control mb-2" accept="image/jpeg,image/png,image/webp" multiple required>
        <button class="btn btn-outline-primary w-100">Upload</button>
        <?= Html::endForm() ?>
    </div>
<?php endif ?>

<?php $myLogs = $job->getWorkLogs()->where(['engineer_id' => Yii::$app->user->id])->all() ?>
<?php if ($myLogs): ?>
    <div class="card p-3 mb-3">
        <div class="fw-bold mb-2">My notes</div>
        <?php foreach ($myLogs as $log): ?>
            <div class="mb-2">
                <?php if ($log->type === 'completion'): ?>
                    <div><b>Work done:</b> <span class="pre-line"><?= Html::encode($log->work_performed) ?></span></div>
                    <?php if ($log->parts_used): ?><div><b>Parts:</b> <?= Html::encode($log->parts_used) ?></div><?php endif ?>
                <?php endif ?>
                <?php if ($log->note): ?><div class="pre-line"><?= Html::encode($log->note) ?></div><?php endif ?>
                <div class="muted small"><?= H::dt($log->created_at) ?></div>
            </div>
        <?php endforeach ?>
    </div>
<?php endif ?>

<div class="card p-3 mb-3">
    <div class="fw-bold mb-2">Job history</div>
    <ul class="timeline">
        <?php foreach ($job->historyFor(Yii::$app->user->identity) as $h): ?>
            <li>
                <div class="fw-semibold"><?= Html::encode(Status::label($h->status)) ?></div>
                <?php if ($h->note): ?><div class="small"><?= Html::encode($h->note) ?></div><?php endif ?>
                <div class="muted small"><?= H::dt($h->created_at) ?></div>
            </li>
        <?php endforeach ?>
    </ul>
</div>
