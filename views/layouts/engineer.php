<?php
/**
 * Engineer layout: made for a phone screen.
 *
 * @var yii\web\View $this
 * @var string $content
 */

use app\widgets\Alert;
use yii\helpers\Html;
use yii\helpers\Url;

$user = Yii::$app->user->identity;
$current = Yii::$app->controller->id;
ob_start();
?>
<nav class="navbar topbar sticky-top">
    <div class="eng-wrap w-100 d-flex justify-content-between align-items-center pb-0">
        <span class="navbar-brand fw-bold mb-0">🔧 <?= Html::encode($this->title ?: 'My Jobs') ?></span>
        <span class="text-white small opacity-75"><?= Html::encode($user->name) ?></span>
    </div>
</nav>

<main class="eng-wrap pt-3">
    <?= Alert::widget() ?>
    <?= $content ?>
</main>

<div class="eng-bottom">
    <a class="<?= $current === 'engineer/job' ? 'active' : '' ?>" href="<?= Url::to(['/engineer/job/index']) ?>">
        <span class="i">📋</span>My Jobs
    </a>
    <a class="<?= $current === 'engineer/part' ? 'active' : '' ?>" href="<?= Url::to(['/engineer/part/index']) ?>">
        <span class="i">🧰</span>My Parts
    </a>
    <a class="<?= $current === 'engineer/profile' ? 'active' : '' ?>" href="<?= Url::to(['/engineer/profile/index']) ?>">
        <span class="i">👤</span>Profile
    </a>
</div>
<?php
echo $this->render('_page', ['body' => ob_get_clean()]);
