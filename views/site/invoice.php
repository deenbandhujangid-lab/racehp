<?php
/**
 * Printable invoice. Used by the Super Admin and by the customer's secret link.
 * It is a full page of its own (no menu), so it prints clean.
 *
 * @var yii\web\View $this
 * @var app\models\ServiceJob $job
 */

use app\helpers\H;
use app\models\Setting;
use yii\helpers\Html;

$c = $job->customer;
$shop = Yii::$app->name;
$address = Setting::get('shop_address');
$gstin = Setting::get('shop_gstin');
$phone = Setting::get('shop_whatsapp') ?: Yii::$app->params['shopPhone'];

// Invoice lines: service charge, parts, other charges, freight.
$lines = [[
    ($job->service_mode === 'onsite' ? 'Onsite' : 'Offsite') . ' service charge - ' . $job->category->name
        . ($job->device_brand_model ? ' (' . $job->device_brand_model . ')' : ''),
    null, null, $job->serviceCharge(),
]];
foreach (['part' => 'Part', 'other' => 'Other'] as $type => $label) {
    foreach ($job->charges as $ch) {
        if ($ch->type === $type) {
            $lines[] = ["$label: {$ch->description}", (float) $ch->qty, (float) $ch->rate, (float) $ch->amount];
        }
    }
}
if ((float) $job->freight_charge > 0) {
    $lines[] = ['Freight charges', null, null, (float) $job->freight_charge];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Invoice <?= Html::encode($job->invoice_no) ?> - <?= Html::encode($shop) ?></title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 16px; background: #f4f6fb; color: #1f2937; font: 15px/1.5 system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif; }
        .sheet { max-width: 800px; margin: 0 auto; background: #fff; border: 1px solid #e3e8f1; border-radius: 12px; padding: 28px; }
        .top { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 16px; border-bottom: 2px solid #1e3a8a; padding-bottom: 16px; }
        h1 { margin: 0; font-size: 22px; color: #1e3a8a; }
        .tag { font-size: 26px; font-weight: 800; letter-spacing: .08em; color: #1e3a8a; text-align: right; }
        .muted { color: #6b7280; font-size: 13px; }
        .pre { white-space: pre-line; }
        .meta { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 16px; margin: 18px 0; }
        .label { font-size: 11px; text-transform: uppercase; letter-spacing: .06em; color: #6b7280; }
        .scroll { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: .05em; color: #6b7280; background: #f9fafb; }
        th, td { padding: 9px 10px; border-bottom: 1px solid #e3e8f1; vertical-align: top; }
        .r { text-align: right; white-space: nowrap; }
        .total td { font-size: 18px; font-weight: 800; border-bottom: 0; border-top: 2px solid #1e3a8a; }
        .foot { margin-top: 26px; text-align: center; }
        .bar { max-width: 800px; margin: 0 auto 12px; text-align: right; }
        button { padding: 9px 18px; border: 0; border-radius: 8px; background: #1d4ed8; color: #fff; font-weight: 700; font-size: 15px; cursor: pointer; }
        @media print {
            body { background: #fff; padding: 0; }
            .sheet { border: 0; padding: 0; }
            .bar { display: none; }
        }
    </style>
</head>
<body>
<div class="bar"><button onclick="window.print()">🖨 Print / Save as PDF</button></div>
<div class="sheet">
    <div class="top">
        <div>
            <h1><?= Html::encode($shop) ?></h1>
            <?php if ($address): ?><div class="muted pre"><?= Html::encode($address) ?></div><?php endif ?>
            <?php if ($phone): ?><div class="muted">Phone: <?= Html::encode($phone) ?></div><?php endif ?>
            <?php if ($gstin): ?><div class="muted">GSTIN: <?= Html::encode($gstin) ?></div><?php endif ?>
        </div>
        <div>
            <div class="tag">INVOICE</div>
            <div class="r"><b><?= Html::encode($job->invoice_no) ?></b></div>
            <div class="r muted">Date: <?= Yii::$app->formatter->asDate((int) $job->invoice_at, 'php:d M Y') ?></div>
        </div>
    </div>

    <div class="meta">
        <div>
            <div class="label">Bill to</div>
            <b><?= Html::encode($c->name) ?></b><br>
            Mobile: <?= Html::encode($c->mobile) ?>
            <?php if ($job->address): ?><div class="muted pre"><?= Html::encode($job->address) ?> <?= Html::encode($job->pincode) ?></div><?php endif ?>
        </div>
        <div>
            <div class="label">Job</div>
            <b><?= Html::encode($job->job_no) ?></b><br>
            <?= Html::encode($job->category->name) ?><?= $job->device_brand_model ? ' &middot; ' . Html::encode($job->device_brand_model) : '' ?><br>
            <span class="muted"><?= $job->service_mode === 'onsite' ? 'Onsite service' : 'Offsite (shop) service' ?></span>
        </div>
    </div>

    <div class="scroll">
        <table>
            <thead>
            <tr><th>#</th><th>Description</th><th class="r">Qty</th><th class="r">Rate</th><th class="r">Amount</th></tr>
            </thead>
            <tbody>
            <?php foreach ($lines as $i => [$text, $qty, $rate, $amount]): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= Html::encode($text) ?></td>
                    <td class="r"><?= $qty === null ? '' : rtrim(rtrim(number_format($qty, 2), '0'), '.') ?></td>
                    <td class="r"><?= $rate === null ? '' : H::money($rate) ?></td>
                    <td class="r"><?= H::money($amount) ?></td>
                </tr>
            <?php endforeach ?>
            <tr class="total"><td colspan="4" class="r">Total</td><td class="r"><?= H::money($job->grandTotal()) ?></td></tr>
            </tbody>
        </table>
    </div>

    <div class="foot muted">Thank you for choosing <?= Html::encode($shop) ?>. This is a computer generated invoice.</div>
</div>
</body>
</html>
