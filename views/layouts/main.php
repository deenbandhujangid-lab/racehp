<?php
/**
 * Public customer website layout.
 *
 * @var yii\web\View $this
 * @var string $content
 */

use app\widgets\Alert;
use yii\helpers\Html;
use yii\helpers\Url;

$user = Yii::$app->user->identity;
ob_start();
?>
<nav class="navbar topbar">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= Url::home() ?>">🔧 <?= Html::encode(Yii::$app->name) ?></a>
        <div class="d-flex gap-2 align-items-center">
            <a class="btn btn-light btn-sm fw-semibold" href="<?= Url::to(['/site/enquiry']) ?>">Book a Service</a>
            <a class="nav-link small" href="<?= Url::to(['/site/login']) ?>"><?= $user ? 'My Panel' : 'Staff Login' ?></a>
        </div>
    </div>
</nav>

<main class="container py-4">
    <?= Alert::widget() ?>
    <?= $content ?>
</main>

<footer class="container py-4 text-center muted small">
    &copy; <?= date('Y') ?> <?= Html::encode(Yii::$app->name) ?>
    <?php if (Yii::$app->params['shopPhone']): ?>
        &middot; Call us: <a href="tel:<?= Html::encode(Yii::$app->params['shopPhone']) ?>"><?= Html::encode(Yii::$app->params['shopPhone']) ?></a>
    <?php endif ?>
</footer>

<?php if ($waNumber = \app\helpers\H::shopWhatsapp()): ?>
    <!-- WhatsApp chat button, on every page of the customer website -->
    <a class="wa-float" target="_blank" rel="noopener" aria-label="Chat with us on WhatsApp" title="Chat with us on WhatsApp"
       href="<?= Html::encode(\app\helpers\H::waUrl($waNumber, 'Hello, I need help with a repair service.')) ?>">
        <svg viewBox="0 0 32 32" width="34" height="34" fill="#fff" aria-hidden="true"><path d="M16 3C8.8 3 3 8.8 3 16c0 2.3.6 4.5 1.7 6.400L3 29l6.800-1.700c1.900 1 4 1.600 6.200 1.600 7.200 0 13-5.800 13-13S23.200 3 16 3zm0 23.600c-2 0-3.900-.500-5.600-1.500l-.400-.200-4 1 1.100-3.900-.300-.400c-1.100-1.700-1.600-3.600-1.600-5.600C5.200 10 10 5.200 16 5.200S26.800 10 26.800 16 22 26.600 16 26.600zm5.900-7.900c-.300-.200-1.900-.900-2.200-1-.300-.100-.500-.200-.700.200-.200.300-.800 1-1 1.200-.200.200-.400.200-.700.100-.300-.200-1.400-.500-2.600-1.600-1-.900-1.600-1.900-1.800-2.200-.200-.300 0-.500.100-.700.100-.100.300-.400.500-.500.200-.200.200-.300.300-.500.100-.200.100-.400 0-.500-.100-.200-.700-1.800-1-2.400-.300-.600-.500-.500-.700-.500h-.600c-.200 0-.500.100-.800.400-.300.300-1.100 1-1.100 2.500s1.100 2.900 1.200 3.100c.200.200 2.200 3.300 5.200 4.600.700.300 1.300.500 1.700.600.700.200 1.400.200 1.900.100.600-.100 1.900-.800 2.100-1.500.300-.700.300-1.400.200-1.500-.100-.100-.300-.200-.600-.400z"/></svg>
    </a>
<?php endif ?>
<?php
echo $this->render('_page', ['body' => ob_get_clean()]);
