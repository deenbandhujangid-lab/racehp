<?php
/**
 * Engineer: My Jobs.
 *
 * @var yii\web\View $this
 * @var string $tab
 * @var array $counts
 * @var app\models\ServiceJob[] $jobs
 */

use app\controllers\engineer\JobController;
use app\helpers\H;
use app\models\Status;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'My Jobs';
$empty = [
    'new' => 'No new job right now.',
    'accepted' => 'No accepted job waiting to start.',
    'progress' => 'No job in progress.',
    'done' => 'No completed job yet.',
];
?>
<div class="eng-tabs">
    <?php foreach (JobController::TABS as $key => [$label]): ?>
        <a class="<?= $tab === $key ? 'active' : '' ?>" href="<?= Url::to(['index', 'tab' => $key]) ?>">
            <?= $label ?><span class="count"><?= $counts[$key] ?></span>
        </a>
    <?php endforeach ?>
</div>

<?php foreach ($jobs as $j): ?>
    <a class="card job-card" href="<?= Url::to(['view', 'id' => $j->id]) ?>">
        <div class="d-flex justify-content-between align-items-start gap-2">
            <div class="fw-bold"><?= Html::encode($j->job_no) ?>
                <?php if ($j->priority === 'urgent'): ?><span class="badge text-bg-danger">Urgent</span><?php endif ?>
            </div>
            <?= Status::badge($j->status) ?>
        </div>
        <div class="mt-1"><?= Html::encode($j->customer->name) ?></div>
        <div class="muted small">
            <?= Html::encode($j->category->name) ?><?= $j->device_brand_model ? ' &middot; ' . Html::encode($j->device_brand_model) : '' ?>
        </div>
        <div class="d-flex justify-content-between small mt-2">
            <span><?= $j->service_mode === 'onsite' ? '🏠 Onsite' : '🏪 Offsite' ?></span>
            <span class="muted"><?= $j->scheduled_at ? '🕒 ' . H::dt($j->scheduled_at) : '' ?></span>
        </div>
    </a>
<?php endforeach ?>

<?php if (!$jobs): ?>
    <div class="card p-5 text-center muted"><?= $empty[$tab] ?></div>
<?php endif ?>
