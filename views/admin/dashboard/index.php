<?php
/**
 * @var yii\web\View $this
 * @var array $cards  [label, count, url, color]
 * @var app\models\Enquiry[] $enquiries
 * @var app\models\ServiceJob[] $jobs
 */

use app\helpers\H;
use app\models\Status;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Dashboard';

// The daily work in order. Each step opens the list where that work is waiting.
$flow = [
    ['Step 1', 'Check new enquiries', $cards[0][1], $cards[0][2]],
    ['Step 2', 'Assign an engineer', $cards[1][1], $cards[1][2]],
    ['Step 3', 'Engineer accepts', $cards[2][1], $cards[2][2]],
    ['Step 4', 'Work in progress', $cards[3][1] + $cards[4][1], ['/admin/job/index', 'group' => 'progress']],
    ['Step 5', 'Review and close', $cards[5][1], $cards[5][2]],
];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="page-title">Dashboard</h1>
    <div class="d-flex gap-2">
        <a class="btn btn-outline-primary" href="<?= Url::to(['/admin/enquiry/create']) ?>">+ Phone / Walk-in Enquiry</a>
        <a class="btn btn-primary" href="<?= Url::to(['/admin/job/create']) ?>">+ New Job</a>
    </div>
</div>

<div class="small-label">Your work, step by step</div>
<div class="flow mb-4">
    <?php foreach ($flow as [$n, $title, $count, $url]): ?>
        <a class="flow-step" href="<?= Url::to($url) ?>">
            <div class="n"><?= $n ?></div>
            <div class="t"><?= $title ?></div>
            <div class="c <?= $count ? 'text-brand' : 'muted' ?>"><?= $count ?></div>
        </a>
    <?php endforeach ?>
</div>

<div class="row g-3 mb-4">
    <?php foreach ($cards as [$label, $count, $url, $color]): ?>
        <div class="col-6 col-md-3">
            <a class="card stat" href="<?= Url::to($url) ?>">
                <div class="num text-<?= $count ? $color : 'secondary' ?>"><?= $count ?></div>
                <div class="lbl"><?= $label ?></div>
            </a>
        </div>
    <?php endforeach ?>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between">
                <span>Latest enquiries</span>
                <a class="small" href="<?= Url::to(['/admin/enquiry/index']) ?>">View all</a>
            </div>
            <div class="list-group list-group-flush">
                <?php foreach ($enquiries as $e): ?>
                    <a class="list-group-item list-group-item-action" href="<?= Url::to(['/admin/enquiry/view', 'id' => $e->id]) ?>">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-semibold"><?= Html::encode($e->customer->name) ?></span>
                            <?= Status::badge($e->status, $e->statusLabel()) ?>
                        </div>
                        <div class="muted small"><?= Html::encode($e->enquiry_no) ?> &middot; <?= Html::encode($e->category->name) ?> &middot; <?= H::dt($e->created_at) ?></div>
                    </a>
                <?php endforeach ?>
                <?php if (!$enquiries): ?>
                    <div class="p-4 text-center muted">No enquiries yet.</div>
                <?php endif ?>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between">
                <span>Active jobs</span>
                <a class="small" href="<?= Url::to(['/admin/job/index', 'group' => 'pending']) ?>">View all</a>
            </div>
            <div class="list-group list-group-flush">
                <?php foreach ($jobs as $j): ?>
                    <a class="list-group-item list-group-item-action" href="<?= Url::to(['/admin/job/view', 'id' => $j->id]) ?>">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-semibold"><?= Html::encode($j->job_no) ?> &middot; <?= Html::encode($j->customer->name) ?></span>
                            <?= Status::badge($j->status) ?>
                        </div>
                        <div class="muted small">
                            <?= ucfirst($j->service_mode) ?> &middot;
                            <?= $j->engineer ? 'Engineer: ' . Html::encode($j->engineer->name) : 'No engineer yet' ?> &middot;
                            updated <?= H::dt($j->updated_at) ?>
                        </div>
                    </a>
                <?php endforeach ?>
                <?php if (!$jobs): ?>
                    <div class="p-4 text-center muted">No active jobs.</div>
                <?php endif ?>
            </div>
        </div>
    </div>
</div>
