<?php
/**
 * @var yii\web\View $this
 * @var yii\data\ActiveDataProvider $provider
 * @var array $categories
 */

use app\helpers\H;
use app\models\Enquiry;
use app\models\Status;
use yii\bootstrap5\LinkPager;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Enquiries';
$get = Yii::$app->request->get();
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="page-title">Enquiries</h1>
    <a class="btn btn-primary" href="<?= Url::to(['create']) ?>">+ Phone / Walk-in Enquiry</a>
</div>

<form class="card p-3 mb-3" method="get" action="<?= Url::to(['index']) ?>">
    <div class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label">Search</label>
            <?= Html::textInput('q', $get['q'] ?? '', ['class' => 'form-control', 'placeholder' => 'Enquiry no, name or mobile']) ?>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label">Status</label>
            <?= Html::dropDownList('status', $get['status'] ?? '', Enquiry::STATUSES, ['class' => 'form-select', 'prompt' => 'All']) ?>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label">Device</label>
            <?= Html::dropDownList('category', $get['category'] ?? '', $categories, ['class' => 'form-select', 'prompt' => 'All']) ?>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label">From date</label>
            <?= Html::input('date', 'from', $get['from'] ?? '', ['class' => 'form-control']) ?>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label">To date</label>
            <?= Html::input('date', 'to', $get['to'] ?? '', ['class' => 'form-control']) ?>
        </div>
        <div class="col-md-1 d-grid">
            <button class="btn btn-outline-primary">Find</button>
        </div>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
            <tr><th>Enquiry</th><th>Customer</th><th>Device</th><th>Service</th><th>Received</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($provider->getModels() as $e): /** @var Enquiry $e */ ?>
                <tr>
                    <td class="fw-semibold"><?= Html::encode($e->enquiry_no) ?><div class="muted small fw-normal"><?= Enquiry::SOURCES[$e->source] ?? '' ?></div></td>
                    <td><?= Html::encode($e->customer->name) ?><div class="small"><a href="tel:<?= Html::encode($e->customer->mobile) ?>">📞 <?= Html::encode($e->customer->mobile) ?></a>
                        &middot; <a class="text-success" target="_blank" rel="noopener" href="<?= Html::encode(H::waUrl($e->customer->mobile)) ?>">💬 WhatsApp</a></div></td>
                    <td><?= Html::encode($e->category->name) ?></td>
                    <td><?= Enquiry::MODES[$e->service_mode] ?? '' ?></td>
                    <td class="small"><?= H::dt($e->created_at) ?></td>
                    <td><?= Status::badge($e->status, $e->statusLabel()) ?></td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-sm btn-outline-primary" href="<?= Url::to(['view', 'id' => $e->id]) ?>">Open</a>
                        <?php if (in_array($e->status, ['new', 'contacted'])): ?>
                            <a class="btn btn-sm btn-primary" href="<?= Url::to(['/admin/job/create', 'enquiry_id' => $e->id]) ?>">Create Job</a>
                        <?php endif ?>
                    </td>
                </tr>
            <?php endforeach ?>
            <?php if (!$provider->getCount()): ?>
                <tr><td colspan="7" class="text-center muted py-5">No enquiries found.</td></tr>
            <?php endif ?>
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3 d-flex justify-content-between align-items-center">
    <span class="muted small"><?= $provider->getTotalCount() ?> enquiries</span>
    <?= LinkPager::widget(['pagination' => $provider->getPagination()]) ?>
</div>
