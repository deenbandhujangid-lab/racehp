<?php
/**
 * Parts / stock page of the Super Admin.
 *
 * @var yii\web\View $this
 * @var app\models\Part[] $parts
 * @var app\models\EngineerPart[] $holdings  parts that are with engineers now
 * @var array $engineers  id => name of the active engineers
 * @var app\models\PartMove[] $moves
 */

use app\helpers\H;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Parts';

$partOptions = [];
foreach ($parts as $p) {
    if ($p->qty > 0) {
        $partOptions[$p->id] = $p->name . ' (' . $p->qty . ' in shop)';
    }
}
$moveColor = ['stock_in' => 'success', 'given' => 'primary', 'taken_back' => 'warning', 'used' => 'danger',
    'use_cancelled' => 'secondary', 'correction' => 'secondary'];
?>
<h1 class="page-title mb-2">Parts</h1>
<div class="alert alert-light border py-2 small">
    <b>How it works:</b> 1. Add the part with its quantity &rarr; 2. Give it to an engineer &rarr;
    3. When the engineer uses it on a job, the engineer's count goes down by itself.
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header">1. Add new part</div>
            <div class="card-body">
                <?= Html::beginForm(['create']) ?>
                <label class="form-label">Part name</label>
                <?= Html::textInput('name', '', ['class' => 'form-control mb-2', 'placeholder' => 'Example: 500GB SSD', 'required' => true, 'maxlength' => 150]) ?>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label">Quantity</label>
                        <?= Html::input('number', 'qty', '', ['class' => 'form-control', 'min' => 0, 'step' => 1, 'required' => true, 'placeholder' => 'How many']) ?>
                    </div>
                    <div class="col-6">
                        <label class="form-label">Price of one (₹)</label>
                        <?= Html::input('number', 'price', '', ['class' => 'form-control', 'min' => 0, 'step' => '0.01', 'placeholder' => 'For customer']) ?>
                    </div>
                </div>
                <div class="muted small mt-1">The price is put in the customer's bill when an engineer uses the part.</div>
                <button class="btn btn-primary w-100 fw-bold mt-3">Add Part</button>
                <?= Html::endForm() ?>
            </div>
        </div>

        <div class="card mb-3" id="give">
            <div class="card-header">2. Give part to engineer</div>
            <div class="card-body">
                <?php if (!$partOptions): ?>
                    <div class="muted">No part in the shop stock. Add a part first.</div>
                <?php elseif (!$engineers): ?>
                    <div class="muted">No active engineer. <a href="<?= Url::to(['/admin/engineer/create']) ?>">Add an engineer</a></div>
                <?php else: ?>
                    <?= Html::beginForm(['give']) ?>
                    <label class="form-label">Part</label>
                    <?= Html::dropDownList('part_id', null, $partOptions, ['class' => 'form-select mb-2', 'prompt' => 'Select part', 'required' => true]) ?>
                    <label class="form-label">Engineer</label>
                    <?= Html::dropDownList('engineer_id', Yii::$app->request->get('engineer'), $engineers, ['class' => 'form-select mb-2', 'prompt' => 'Select engineer', 'required' => true]) ?>
                    <label class="form-label">Quantity</label>
                    <?= Html::input('number', 'qty', 1, ['class' => 'form-control', 'min' => 1, 'step' => 1, 'required' => true]) ?>
                    <button class="btn btn-primary w-100 fw-bold mt-3">Give to Engineer</button>
                    <?= Html::endForm() ?>
                <?php endif ?>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header">Stock</div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Part</th><th class="text-end">Price</th><th class="text-end">In shop</th><th class="text-end">With engineers</th><th>Add stock</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($parts as $p): ?>
                        <tr>
                            <td class="fw-semibold"><?= Html::encode($p->name) ?></td>
                            <td class="text-end"><?= H::money($p->price) ?></td>
                            <td class="text-end fs-5 fw-bold <?= $p->qty ? '' : 'text-danger' ?>"><?= (int) $p->qty ?></td>
                            <td class="text-end"><?= $p->withEngineers() ?></td>
                            <td style="width: 170px">
                                <?= Html::beginForm(['stock', 'id' => $p->id], 'post', ['class' => 'input-group input-group-sm']) ?>
                                <?= Html::input('number', 'qty', '', ['class' => 'form-control', 'min' => 1, 'step' => 1, 'required' => true, 'placeholder' => 'Qty', 'aria-label' => 'Quantity to add']) ?>
                                <button class="btn btn-outline-primary">+ Add</button>
                                <?= Html::endForm() ?>
                            </td>
                            <td class="text-end"><a class="btn btn-sm btn-outline-secondary" href="<?= Url::to(['update', 'id' => $p->id]) ?>">Edit</a></td>
                        </tr>
                    <?php endforeach ?>
                    <?php if (!$parts): ?>
                        <tr><td colspan="6" class="text-center muted py-5">No parts yet. Use “Add new part”.</td></tr>
                    <?php endif ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header">Parts with engineers now</div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Engineer</th><th>Part</th><th class="text-end">In hand</th><th>Take back to shop</th></tr></thead>
                    <tbody>
                    <?php foreach ($holdings as $h): ?>
                        <tr>
                            <td class="fw-semibold"><?= Html::encode($h->engineer->name) ?></td>
                            <td><?= Html::encode($h->part->name) ?></td>
                            <td class="text-end fs-5 fw-bold"><?= (int) $h->qty ?></td>
                            <td style="width: 190px">
                                <?= Html::beginForm(['take-back', 'id' => $h->id], 'post', ['class' => 'input-group input-group-sm']) ?>
                                <?= Html::input('number', 'qty', '', ['class' => 'form-control', 'min' => 1, 'max' => (int) $h->qty, 'step' => 1, 'required' => true, 'placeholder' => 'Qty', 'aria-label' => 'Quantity to take back']) ?>
                                <button class="btn btn-outline-secondary">Take back</button>
                                <?= Html::endForm() ?>
                            </td>
                        </tr>
                    <?php endforeach ?>
                    <?php if (!$holdings): ?>
                        <tr><td colspan="4" class="text-center muted py-4">No engineer has a part right now.</td></tr>
                    <?php endif ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Latest stock history</div>
            <div class="list-group list-group-flush">
                <?php foreach ($moves as $m): ?>
                    <div class="list-group-item d-flex justify-content-between align-items-center gap-2">
                        <div>
                            <span class="badge text-bg-<?= $moveColor[$m->type] ?? 'secondary' ?>"><?= $m->qty > 0 && $m->type === 'correction' ? '+' : '' ?><?= (int) $m->qty ?></span>
                            <span class="fw-semibold"><?= Html::encode($m->part->name) ?></span>
                            &middot; <?= Html::encode($m->adminText()) ?>
                            <?php if ($m->job): ?><a class="small" href="<?= Url::to(['/admin/job/view', 'id' => $m->job_id]) ?>">Open job</a><?php endif ?>
                        </div>
                        <span class="muted small text-nowrap"><?= H::dt($m->created_at) ?></span>
                    </div>
                <?php endforeach ?>
                <?php if (!$moves): ?>
                    <div class="p-4 text-center muted">Nothing yet.</div>
                <?php endif ?>
            </div>
        </div>
    </div>
</div>
