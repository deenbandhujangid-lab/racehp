<?php
/**
 * @var yii\web\View $this
 * @var app\models\User[] $engineers
 * @var array $categories
 * @var array $partsInHand  engineer id => number of parts in hand
 */

use app\models\EngineerProfile;
use app\models\Status;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Engineers';
$availColor = ['available' => 'success', 'busy' => 'warning', 'on_leave' => 'secondary'];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="page-title">Engineers</h1>
    <a class="btn btn-primary" href="<?= Url::to(['create']) ?>">+ Add Engineer</a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
            <tr><th>Engineer</th><th>Type</th><th>Can repair</th><th>Availability</th><th>Current job</th><th>Parts in hand</th><th>Login</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($engineers as $e): $p = $e->profile; ?>
                <tr class="<?= $e->is_active ? '' : 'table-light text-muted' ?>">
                    <td>
                        <div class="fw-semibold"><?= Html::encode($e->name) ?></div>
                        <div class="small"><a href="tel:<?= Html::encode($e->mobile) ?>">📞 <?= Html::encode($e->mobile) ?></a> &middot; <span class="muted">@<?= Html::encode($e->username) ?></span></div>
                    </td>
                    <td><?= $p ? EngineerProfile::TYPES[$p->engineer_type] : '-' ?></td>
                    <td class="small"><?= $p ? Html::encode(implode(', ', array_intersect_key($categories, array_flip($p->skillIds()))) ?: '-') : '-' ?></td>
                    <td>
                        <?php if ($p): ?>
                            <span class="badge rounded-pill text-bg-<?= $availColor[$p->availability] ?? 'secondary' ?>"><?= EngineerProfile::AVAILABILITY[$p->availability] ?? '' ?></span>
                        <?php endif ?>
                    </td>
                    <td class="small">
                        <?php foreach ($e->activeJobs as $j): ?>
                            <div><a href="<?= Url::to(['/admin/job/view', 'id' => $j->id]) ?>"><?= Html::encode($j->job_no) ?></a> &middot; <?= Html::encode(Status::label($j->status)) ?></div>
                        <?php endforeach ?>
                        <?php if (!$e->activeJobs): ?><span class="muted">No job in hand</span><?php endif ?>
                    </td>
                    <td class="small text-nowrap">
                        <b><?= (int) ($partsInHand[$e->id] ?? 0) ?></b>
                        <?php if ($e->is_active): ?>&middot; <a href="<?= Url::to(['/admin/part/index', 'engineer' => $e->id, '#' => 'give']) ?>">Give parts</a><?php endif ?>
                    </td>
                    <td><span class="badge rounded-pill text-bg-<?= $e->is_active ? 'success' : 'secondary' ?>"><?= $e->is_active ? 'Active' : 'Inactive' ?></span></td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-sm btn-outline-primary" href="<?= Url::to(['update', 'id' => $e->id]) ?>">Edit</a>
                        <?= Html::beginForm(['toggle', 'id' => $e->id], 'post', ['class' => 'd-inline']) ?>
                        <button class="btn btn-sm btn-outline-<?= $e->is_active ? 'danger' : 'success' ?>"><?= $e->is_active ? 'Disable' : 'Enable' ?></button>
                        <?= Html::endForm() ?>
                    </td>
                </tr>
            <?php endforeach ?>
            <?php if (!$engineers): ?>
                <tr><td colspan="8" class="text-center muted py-5">No engineers yet. Press “Add Engineer”.</td></tr>
            <?php endif ?>
            </tbody>
        </table>
    </div>
</div>
<p class="muted small mt-3">A disabled engineer cannot log in and cannot get new jobs.</p>
