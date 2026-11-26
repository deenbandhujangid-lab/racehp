<?php
/**
 * @var yii\web\View $this
 * @var app\models\User $user
 * @var array $categories
 */

use app\models\EngineerProfile;
use yii\helpers\Html;

$this->title = 'My Profile';
$p = $user->profile;
?>
<div class="card p-3 mb-3">
    <div class="fw-bold fs-4"><?= Html::encode($user->name) ?></div>
    <div class="muted">📞 <?= Html::encode($user->mobile) ?></div>

    <?php if ($p): ?>
        <div class="small-label mt-3">Work type</div>
        <div><?= EngineerProfile::TYPES[$p->engineer_type] ?? '' ?></div>
        <div class="small-label mt-3">Can repair</div>
        <div><?= Html::encode(implode(', ', array_intersect_key($categories, array_flip($p->skillIds()))) ?: '-') ?></div>
        <div class="small-label mt-3">Availability</div>
        <div><?= EngineerProfile::AVAILABILITY[$p->availability] ?? '' ?></div>
    <?php endif ?>
    <div class="muted small mt-3">To change these details or your password, ask the shop owner.</div>
</div>

<?= Html::beginForm(['/site/logout']) ?>
<button class="btn btn-outline-danger w-100 btn-big">Logout</button>
<?= Html::endForm() ?>
