<?php
/**
 * Engineer: My Parts.
 *
 * @var yii\web\View $this
 * @var app\models\EngineerPart[] $parts  parts I have in hand
 * @var app\models\PartMove[] $moves
 */

use app\helpers\H;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'My Parts';
?>
<div class="card p-3 mb-3">
    <div class="fw-bold mb-1">Parts with me</div>
    <?php foreach ($parts as $p): ?>
        <div class="d-flex justify-content-between align-items-center border-bottom py-2">
            <div>
                <div class="fw-semibold"><?= Html::encode($p->part->name) ?></div>
                <div class="muted small">Price <?= H::money($p->part->price) ?></div>
            </div>
            <div class="fs-4 fw-bold text-brand"><?= (int) $p->qty ?></div>
        </div>
    <?php endforeach ?>
    <?php if (!$parts): ?>
        <div class="muted py-3 text-center">You have no parts right now.<br>The shop gives parts to you from the office.</div>
    <?php else: ?>
        <div class="muted small mt-2">To use a part, open the job and press “Use Part”. The count goes down by itself.</div>
    <?php endif ?>
</div>

<?php if ($moves): ?>
    <div class="card p-3 mb-3">
        <div class="fw-bold mb-1">History</div>
        <?php foreach ($moves as $m): $plus = $m->engineerSign() > 0; ?>
            <div class="d-flex justify-content-between align-items-center border-bottom py-2 gap-2">
                <div>
                    <div><?= Html::encode($m->part->name) ?></div>
                    <div class="muted small">
                        <?= Html::encode($m->engineerText()) ?> &middot; <?= H::dt($m->created_at) ?>
                        <?php if ($m->job && (int) $m->job->engineer_id === (int) Yii::$app->user->id): ?>
                            &middot; <a href="<?= Url::to(['/engineer/job/view', 'id' => $m->job_id]) ?>">Open job</a>
                        <?php endif ?>
                    </div>
                </div>
                <b class="text-<?= $plus ? 'success' : 'danger' ?> text-nowrap"><?= $plus ? '+' : '-' ?><?= (int) $m->qty ?></b>
            </div>
        <?php endforeach ?>
    </div>
<?php endif ?>
