<?php
/**
 * @var yii\web\View $this
 * @var string $enquiryNo
 */

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Thank you';
?>
<div class="row justify-content-center">
    <div class="col-md-7 col-lg-6">
        <div class="card p-4 text-center">
            <div class="display-4">✅</div>
            <h1 class="h3 fw-bold mt-2">Thank you!</h1>
            <p class="muted mb-2">We have received your enquiry. Your enquiry number is</p>
            <div class="fs-3 fw-bold text-brand mb-3"><?= Html::encode($enquiryNo) ?></div>
            <p class="mb-4">Our shop will call you soon to confirm the details and the time.<br>
                <span class="muted small">Please keep this number for reference.</span></p>
            <a class="btn btn-outline-primary" href="<?= Url::home() ?>">Back to Home</a>
        </div>
    </div>
</div>
