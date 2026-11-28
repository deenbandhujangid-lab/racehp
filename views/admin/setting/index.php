<?php
/**
 * Settings: minimum charges, WhatsApp, invoice details.
 *
 * @var yii\web\View $this
 * @var app\models\SettingForm $model
 */

use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

$this->title = 'Settings';
$wa = Yii::$app->params['whatsapp'] ?? [];
$waOn = !empty($wa['enabled']) && !empty($wa['token']) && !empty($wa['phoneNumberId']);
?>
<h1 class="page-title mb-3">Settings</h1>

<div class="card p-3 p-md-4 mb-3" style="max-width: 860px">
    <?php $form = ActiveForm::begin() ?>

    <div class="fw-bold mb-1">Minimum charges</div>
    <div class="muted small mb-3">Every job is billed at least this service charge. Parts, other charges and freight are added on top.</div>
    <div class="row g-3">
        <div class="col-sm-6"><?= $form->field($model, 'onsite_min_charge')->input('number', ['min' => 0, 'step' => '0.01'])->hint('Engineer visits the customer.') ?></div>
        <div class="col-sm-6"><?= $form->field($model, 'offsite_min_charge')->input('number', ['min' => 0, 'step' => '0.01'])->hint('Repair at the shop.') ?></div>
    </div>

    <hr>
    <div class="fw-bold mb-3">WhatsApp and invoice</div>
    <div class="row g-3">
        <div class="col-sm-6"><?= $form->field($model, 'shop_whatsapp')->input('tel', ['maxlength' => 10, 'placeholder' => '10 digit number'])->hint('Customers chat on this number from the green WhatsApp button on the website.') ?></div>
        <div class="col-sm-6"><?= $form->field($model, 'shop_gstin')->textInput(['maxlength' => 20]) ?></div>
        <div class="col-12"><?= $form->field($model, 'shop_address')->textarea(['rows' => 2]) ?></div>
        <div class="col-12"><?= $form->field($model, 'wa_auto_reply')->textarea(['rows' => 4])
            ->hint('Sent automatically when a customer writes to the shop on WhatsApp (for example "Hi"). <b>{link}</b> becomes the booking form link and <b>{shop}</b> the shop name. The same person gets it once in 6 hours.') ?></div>
    </div>

    <div class="mt-3"><?= Html::submitButton('Save Settings', ['class' => 'btn btn-primary fw-bold px-4']) ?></div>
    <?php ActiveForm::end() ?>
</div>

<div class="alert alert-<?= $waOn ? 'success' : 'warning' ?>" style="max-width: 860px">
    <?php if ($waOn): ?>
        ✅ Automatic WhatsApp messages to customers are <b>ON</b>.
    <?php else: ?>
        ⚠ Automatic WhatsApp messages to customers are <b>not set up yet</b>. Messages are saved in the job page and can be
        sent by hand with one click. To send them automatically, the developer must add the WhatsApp Cloud API keys in
        <code>config/params.php</code>.
    <?php endif ?>
</div>
