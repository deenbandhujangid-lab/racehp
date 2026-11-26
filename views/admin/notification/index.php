<?php
/**
 * @var yii\web\View $this
 * @var app\models\Notification[] $items
 */

use app\helpers\H;
use yii\helpers\Html;

$this->title = 'Alerts';
?>
<h1 class="page-title mb-3">Alerts</h1>

<div class="card" style="max-width: 760px">
    <div class="list-group list-group-flush">
        <?php foreach ($items as $n): $url = H::notifUrl($n->url); ?>
            <a class="list-group-item list-group-item-action <?= $n->is_read ? '' : 'fw-semibold' ?>" <?= $url ? 'href="' . Html::encode($url) . '"' : '' ?>>
                <?= $n->is_read ? '' : '<span class="badge text-bg-danger me-1">New</span>' ?>
                <?= Html::encode($n->title) ?>
                <div class="muted small fw-normal"><?= H::dt($n->created_at) ?></div>
            </a>
        <?php endforeach ?>
        <?php if (!$items): ?>
            <div class="p-5 text-center muted">No alerts yet.</div>
        <?php endif ?>
    </div>
</div>
