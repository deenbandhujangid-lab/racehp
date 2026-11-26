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
<?php
echo $this->render('_page', ['body' => ob_get_clean()]);
