<?php
/**
 * Simple reports.
 *
 * @var yii\web\View $this
 * @var string $from
 * @var string $to
 * @var array $enquiriesByDate  day => count
 * @var array $byStatus
 * @var array $byMode
 * @var array $byCategory
 * @var array $byEngineer
 * @var int $pending
 */

use app\models\Status;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Reports';

/** Small table with a bar for each row. $rows = [label => count] */
$table = function ($title, array $rows) {
    $max = max($rows ?: [1]) ?: 1;
    ob_start(); ?>
    <div class="card h-100">
        <div class="card-header"><?= $title ?></div>
        <div class="card-body">
            <?php foreach ($rows as $label => $count): ?>
                <div class="d-flex justify-content-between small"><span><?= Html::encode($label) ?></span><b><?= (int) $count ?></b></div>
                <div class="bar mb-2" style="width: <?= round($count / $max * 100) ?>%"></div>
            <?php endforeach ?>
            <?php if (!$rows): ?><div class="muted">No data for these dates.</div><?php endif ?>
        </div>
    </div>
    <?php return ob_get_clean();
};

$statusRows = [];
foreach ($byStatus as $r) {
    $statusRows[Status::label($r['k'])] = $r['c'];
}
$modeRows = [];
foreach ($byMode as $r) {
    $modeRows[ucfirst($r['k'])] = $r['c'];
}
$categoryRows = array_column($byCategory, 'c', 'k');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="page-title">Reports</h1>
    <a class="btn btn-outline-primary" href="<?= Url::to(['csv', 'from' => $from, 'to' => $to]) ?>">⬇ Download Jobs (CSV)</a>
</div>

<form class="card p-3 mb-3" method="get" action="<?= Url::to(['index']) ?>">
    <div class="row g-2 align-items-end">
        <div class="col-5 col-md-3"><label class="form-label">From date</label><?= Html::input('date', 'from', $from, ['class' => 'form-control']) ?></div>
        <div class="col-5 col-md-3"><label class="form-label">To date</label><?= Html::input('date', 'to', $to, ['class' => 'form-control']) ?></div>
        <div class="col-2 col-md-1 d-grid"><button class="btn btn-primary">Show</button></div>
        <div class="col-md-5 text-md-end muted small">Pending jobs right now: <b class="text-dark"><?= $pending ?></b>
            (<a href="<?= Url::to(['/admin/job/index', 'group' => 'pending']) ?>">view</a>)</div>
    </div>
</form>

<div class="row g-3">
    <div class="col-md-6 col-lg-4"><?= $table('Enquiries by date', $enquiriesByDate) ?></div>
    <div class="col-md-6 col-lg-4"><?= $table('Jobs by status', $statusRows) ?></div>
    <div class="col-md-6 col-lg-4"><?= $table('Jobs by device type', $categoryRows) ?></div>
    <div class="col-md-6 col-lg-4"><?= $table('Onsite vs Offsite jobs', $modeRows) ?></div>
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header">Jobs by engineer</div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead><tr><th>Engineer</th><th class="text-end">Jobs assigned</th><th class="text-end">Jobs completed</th></tr></thead>
                    <tbody>
                    <?php foreach ($byEngineer as $r): ?>
                        <tr><td><?= Html::encode($r['name']) ?></td><td class="text-end"><?= (int) $r['assigned'] ?></td><td class="text-end"><?= (int) $r['completed'] ?></td></tr>
                    <?php endforeach ?>
                    <?php if (!$byEngineer): ?><tr><td colspan="3" class="text-center muted py-4">No engineers yet.</td></tr><?php endif ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
