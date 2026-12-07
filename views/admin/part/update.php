<?php
/**
 * Edit one part.
 *
 * @var yii\web\View $this
 * @var app\models\Part $part
 */

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Edit ' . $part->name;
$post = Yii::$app->request;
$with = $part->withEngineers();
?>
<a class="small" href="<?= Url::to(['index']) ?>">&larr; All parts</a>
<h1 class="page-title mt-1 mb-3">Edit part</h1>

<div class="card" style="max-width: 520px">
    <div class="card-body">
        <?= Html::beginForm(['update', 'id' => $part->id]) ?>
        <label class="form-label">Part name</label>
        <?= Html::textInput('name', $post->post('name', $part->name), ['class' => 'form-control mb-3', 'required' => true, 'maxlength' => 150]) ?>

        <label class="form-label">Price of one (₹)</label>
        <?= Html::input('number', 'price', $post->post('price', number_format((float) $part->price, 2, '.', '')), ['class' => 'form-control mb-3', 'min' => 0, 'step' => '0.01']) ?>

        <label class="form-label">Quantity in shop</label>
        <?= Html::input('number', 'qty', $post->post('qty', (int) $part->qty), ['class' => 'form-control', 'min' => 0, 'step' => 1, 'required' => true]) ?>
        <div class="muted small mt-1 mb-3">
            Change this only to correct a wrong count. <?= $with ? "$with more are with engineers (not counted here)." : '' ?>
        </div>

        <button class="btn btn-primary fw-bold">Save</button>
        <a class="btn btn-link" href="<?= Url::to(['index']) ?>">Cancel</a>
        <?= Html::endForm() ?>
    </div>
</div>
