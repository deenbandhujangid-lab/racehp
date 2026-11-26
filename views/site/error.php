<?php
/**
 * @var yii\web\View $this
 * @var string $name
 * @var string $message
 */

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = $name;
$this->context->layout = 'main';
?>
<div class="card p-4 text-center mx-auto" style="max-width: 520px">
    <div class="display-5">⚠️</div>
    <h1 class="h4 fw-bold mt-2"><?= Html::encode($message) ?></h1>
    <p class="muted">Please go back and try again.</p>
    <div><a class="btn btn-outline-primary" href="<?= Url::home() ?>">Go to Home</a></div>
</div>
