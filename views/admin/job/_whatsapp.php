<?php
/**
 * Job page: ready WhatsApp messages for the customer.
 * Nothing is sent by the system. The button opens WhatsApp with the message already written.
 *
 * @var yii\web\View $this
 * @var app\models\ServiceJob $job
 */

use app\services\CustomerMessage;
use yii\helpers\Html;

$messages = CustomerMessage::all($job);
if (!$messages) {
    return;
}
?>
<div class="card mb-3" id="whatsapp">
    <div class="card-header">💬 WhatsApp messages for the customer</div>
    <div class="list-group list-group-flush">
        <?php foreach ($messages as $m): ?>
            <div class="list-group-item">
                <div class="small-label"><?= Html::encode($m['title']) ?></div>
                <div class="small pre-line border rounded bg-light p-2 my-2"><?= Html::encode($m['text']) ?></div>
                <a class="btn btn-success btn-sm fw-bold w-100" target="_blank" rel="noopener" href="<?= Html::encode($m['url']) ?>">💬 Send on WhatsApp</a>
            </div>
        <?php endforeach ?>
    </div>
    <div class="card-footer bg-white muted small">
        The message is already written. Press the button, WhatsApp opens, then press Send.
    </div>
</div>
