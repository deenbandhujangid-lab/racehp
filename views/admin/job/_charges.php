<?php
/**
 * Job page: charges, invoice and WhatsApp messages sent to the customer.
 *
 * @var yii\web\View $this
 * @var app\models\ServiceJob $job
 */

use app\helpers\H;
use app\models\JobCharge;
use yii\helpers\Html;
use yii\helpers\Url;

$open = $job->chargesOpen();
$min = $job->minCharge();
$c = $job->customer;
?>
<div class="card mb-3" id="charges">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Charges and invoice</span>
        <?php if ($job->invoice_no): ?><span class="badge text-bg-success"><?= Html::encode($job->invoice_no) ?></span><?php endif ?>
    </div>
    <div class="card-body">
        <?php if ($open): ?><?= Html::beginForm(['charges', 'id' => $job->id], 'post', ['id' => 'chargesForm']) ?><?= Html::endForm() ?><?php endif ?>
        <div class="table-responsive">
            <table class="table mb-2">
                <thead><tr><th>Charge</th><th class="text-end">Qty</th><th class="text-end">Rate</th><th class="text-end">Amount</th><th></th></tr></thead>
                <tbody>
                <tr>
                    <td>
                        <?= $job->service_mode === 'onsite' ? 'Onsite' : 'Offsite' ?> service charge
                        <div class="muted small">Minimum <?= H::money($min) ?></div>
                    </td>
                    <td></td><td></td>
                    <td class="text-end" style="width: 130px">
                        <?php if ($open): ?>
                            <?= Html::input('number', 'service_charge', number_format($job->serviceCharge(), 2, '.', ''), ['class' => 'form-control form-control-sm text-end', 'min' => $min, 'step' => '0.01', 'required' => true, 'form' => 'chargesForm']) ?>
                        <?php else: ?>
                            <?= H::money($job->serviceCharge()) ?>
                        <?php endif ?>
                    </td>
                    <td></td>
                </tr>
                <?php foreach ($job->charges as $ch): ?>
                    <tr>
                        <td>
                            <span class="badge text-bg-light border"><?= JobCharge::TYPES[$ch->type] ?? 'Other' ?></span>
                            <?= Html::encode($ch->description) ?>
                            <?php if ($ch->addedBy): ?><div class="muted small">Added by <?= Html::encode($ch->addedBy->name) ?></div><?php endif ?>
                        </td>
                        <td class="text-end"><?= (float) $ch->qty ?></td>
                        <td class="text-end"><?= H::money($ch->rate) ?></td>
                        <td class="text-end"><?= H::money($ch->amount) ?></td>
                        <td class="text-end">
                            <?php if ($open): ?>
                                <?= Html::beginForm(['charge-remove', 'id' => $job->id, 'charge' => $ch->id], 'post', ['onsubmit' => "return confirm('Remove this charge?')"]) ?>
                                <button class="btn btn-sm btn-outline-danger" title="Remove">✖</button>
                                <?= Html::endForm() ?>
                            <?php endif ?>
                        </td>
                    </tr>
                <?php endforeach ?>
                <tr>
                    <td>Freight charges</td>
                    <td></td><td></td>
                    <td class="text-end">
                        <?php if ($open): ?>
                            <?= Html::input('number', 'freight_charge', number_format((float) $job->freight_charge, 2, '.', ''), ['class' => 'form-control form-control-sm text-end', 'min' => 0, 'step' => '0.01', 'required' => true, 'form' => 'chargesForm']) ?>
                        <?php else: ?>
                            <?= H::money($job->freight_charge) ?>
                        <?php endif ?>
                    </td>
                    <td></td>
                </tr>
                <tr class="fw-bold fs-5">
                    <td colspan="3" class="text-end">Total</td>
                    <td class="text-end"><?= H::money($job->grandTotal()) ?></td>
                    <td></td>
                </tr>
                </tbody>
            </table>
        </div>

        <?php if ($open): ?>
            <div class="text-end mb-3">
                <button class="btn btn-outline-primary btn-sm" form="chargesForm">Save service and freight charge</button>
            </div>

            <div class="fw-semibold mb-2">Add part or other charge</div>
            <?= Html::beginForm(['charge-add', 'id' => $job->id], 'post', ['class' => 'row g-2 align-items-end']) ?>
            <div class="col-sm-3"><?= Html::dropDownList('type', 'part', JobCharge::TYPES, ['class' => 'form-select']) ?></div>
            <div class="col-sm-4"><?= Html::textInput('description', '', ['class' => 'form-control', 'placeholder' => 'Name, e.g. 500GB SSD', 'required' => true, 'maxlength' => 200]) ?></div>
            <div class="col-4 col-sm-1"><?= Html::input('number', 'qty', 1, ['class' => 'form-control', 'min' => '0.01', 'step' => '0.01', 'required' => true, 'title' => 'Quantity']) ?></div>
            <div class="col-4 col-sm-2"><?= Html::input('number', 'rate', '', ['class' => 'form-control', 'placeholder' => 'Price ₹', 'min' => 0, 'step' => '0.01', 'required' => true]) ?></div>
            <div class="col-4 col-sm-2 d-grid"><button class="btn btn-primary">Add</button></div>
            <?= Html::endForm() ?>
        <?php else: ?>
            <div class="muted small">Charges are locked because the job is closed. Reopen the job to change them.</div>
        <?php endif ?>

        <hr>
        <?php if ($job->invoice_no): ?>
            <?php $link = Url::to(['/site/invoice', 'token' => $job->invoice_token], true) ?>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-primary fw-bold" target="_blank" href="<?= Url::to(['invoice', 'id' => $job->id]) ?>">🧾 View / Print Invoice</a>
                <a class="btn btn-outline-success" target="_blank" rel="noopener" href="<?= Html::encode(H::waUrl($c->mobile, "Hello {$c->name}, your invoice {$job->invoice_no} for job {$job->job_no} is ready. Total: Rs. " . number_format($job->grandTotal(), 2) . ". View invoice: $link")) ?>">💬 Send Invoice on WhatsApp</a>
                <?= Html::beginForm(['invoice-send', 'id' => $job->id]) ?>
                <button class="btn btn-outline-primary">🔁 Send Updated Invoice (auto)</button>
                <?= Html::endForm() ?>
            </div>
            <div class="muted small mt-2">Invoice made on <?= H::dt($job->invoice_at) ?>. The invoice always shows the latest charges, so after an update just send it again.</div>
        <?php elseif ($job->canInvoice()): ?>
            <?= Html::beginForm(['invoice-generate', 'id' => $job->id]) ?>
            <button class="btn btn-primary fw-bold">🧾 Generate Invoice</button>
            <span class="muted small ms-2">Check the charges first. The invoice is also made automatically when you close the job.</span>
            <?= Html::endForm() ?>
        <?php else: ?>
            <div class="muted small">The invoice can be made after the engineer completes the work.</div>
        <?php endif ?>
    </div>
</div>

<?php $logs = $job->whatsappLogs ?>
<?php if ($logs): ?>
    <div class="card mb-3">
        <div class="card-header">WhatsApp messages to customer</div>
        <div class="list-group list-group-flush">
            <?php foreach (array_slice($logs, 0, 15) as $log): ?>
                <div class="list-group-item">
                    <div class="small"><?= Html::encode($log->message) ?></div>
                    <div class="d-flex justify-content-between align-items-center mt-1">
                        <span class="muted small"><?= H::dt($log->created_at) ?></span>
                        <?php if ($log->status === 'sent'): ?>
                            <span class="badge text-bg-success">Sent</span>
                        <?php else: ?>
                            <span>
                                <span class="badge text-bg-<?= $log->status === 'failed' ? 'danger' : 'secondary' ?>" title="<?= Html::encode($log->error) ?>"><?= $log->status === 'failed' ? 'Failed' : 'Not sent (WhatsApp not set up)' ?></span>
                                <a class="btn btn-sm btn-outline-success ms-1" target="_blank" rel="noopener" href="<?= Html::encode(H::waUrl($log->mobile, $log->message)) ?>">Send by hand</a>
                            </span>
                        <?php endif ?>
                    </div>
                    <?php if ($log->status === 'failed' && $log->error): ?><div class="text-danger small"><?= Html::encode($log->error) ?></div><?php endif ?>
                </div>
            <?php endforeach ?>
        </div>
    </div>
<?php endif ?>
