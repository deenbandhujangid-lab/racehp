<?php
/**
 * @var yii\web\View $this
 * @var yii\data\ActiveDataProvider $provider
 * @var array $engineers
 */

use app\helpers\H;
use app\models\ServiceJob;
use app\models\Status;
use yii\bootstrap5\LinkPager;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Jobs';
$get = Yii::$app->request->get();
$group = $get['group'] ?? '';
$quick = [
    '' => 'All',
    'needs' => 'Needs Assignment',
    'assigned' => 'Assigned',
    'progress' => 'In Progress',
    'review' => 'Waiting Review',
    'completed' => 'Completed',
];
$quickUrl = [
    '' => ['index'],
    'needs' => ['index', 'status' => 'needs_assignment'],
    'assigned' => ['index', 'group' => 'assigned'],
    'progress' => ['index', 'group' => 'progress'],
    'review' => ['index', 'status' => 'work_completed'],
    'completed' => ['index', 'status' => 'completed'],
];
$status = $get['status'] ?? '';
$activeQuick = $group ?: ['needs_assignment' => 'needs', 'work_completed' => 'review', 'completed' => 'completed'][$status] ?? '';
if ($group === 'pending' || ($status && !$activeQuick)) {
    $activeQuick = null;
}
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="page-title">Jobs</h1>
    <a class="btn btn-primary" href="<?= Url::to(['create']) ?>">+ New Job</a>
</div>

<div class="d-flex flex-wrap gap-2 mb-3">
    <?php foreach ($quick as $key => $label): ?>
        <a class="btn btn-sm <?= $activeQuick === $key ? 'btn-primary' : 'btn-outline-secondary bg-white' ?>" href="<?= Url::to($quickUrl[$key]) ?>"><?= $label ?></a>
    <?php endforeach ?>
</div>

<form class="card p-3 mb-3" method="get" action="<?= Url::to(['index']) ?>">
    <?= Html::hiddenInput('group', $group) ?>
    <div class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label">Search</label>
            <?= Html::textInput('q', $get['q'] ?? '', ['class' => 'form-control', 'placeholder' => 'Job no, customer name or mobile']) ?>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label">Status</label>
            <?= Html::dropDownList('status', $status, Status::LABELS, ['class' => 'form-select', 'prompt' => 'All']) ?>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label">Service type</label>
            <?= Html::dropDownList('mode', $get['mode'] ?? '', ServiceJob::MODES, ['class' => 'form-select', 'prompt' => 'All']) ?>
        </div>
        <div class="col-md-3">
            <label class="form-label">Engineer</label>
            <?= Html::dropDownList('engineer', $get['engineer'] ?? '', $engineers, ['class' => 'form-select', 'prompt' => 'All']) ?>
        </div>
        <div class="col-md-1 d-grid">
            <button class="btn btn-outline-primary">Find</button>
        </div>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
            <tr><th>Job</th><th>Customer</th><th>Device</th><th>Type</th><th>Engineer</th><th>Status</th><th>Last update</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($provider->getModels() as $j): /** @var ServiceJob $j */ ?>
                <tr>
                    <td class="fw-semibold">
                        <?= Html::encode($j->job_no) ?>
                        <?php if ($j->priority === 'urgent'): ?><span class="badge text-bg-danger">Urgent</span><?php endif ?>
                    </td>
                    <td><?= Html::encode($j->customer->name) ?><div class="small muted"><?= Html::encode($j->customer->mobile) ?></div></td>
                    <td><?= Html::encode($j->category->name) ?></td>
                    <td><?= ucfirst($j->service_mode) ?></td>
                    <td><?= $j->engineer ? Html::encode($j->engineer->name) : '<span class="text-danger">Not assigned</span>' ?></td>
                    <td><?= Status::badge($j->status) ?></td>
                    <td class="small"><?= H::dt($j->updated_at) ?></td>
                    <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= Url::to(['view', 'id' => $j->id]) ?>">Open</a></td>
                </tr>
            <?php endforeach ?>
            <?php if (!$provider->getCount()): ?>
                <tr><td colspan="8" class="text-center muted py-5">
                    No jobs found.<br>
                    A job is made from an enquiry: open <a href="<?= Url::to(['/admin/enquiry/index']) ?>">Enquiries</a>
                    and press <b>Create Job</b>. After that you can assign an engineer.
                </td></tr>
            <?php endif ?>
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3 d-flex justify-content-between align-items-center">
    <span class="muted small"><?= $provider->getTotalCount() ?> jobs</span>
    <?= LinkPager::widget(['pagination' => $provider->getPagination()]) ?>
</div>
