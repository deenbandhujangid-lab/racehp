<?php
/**
 * Shared HTML page frame used by the three layouts (website, admin, engineer).
 *
 * @var yii\web\View $this
 * @var string $body  the layout's own HTML
 * @var string $bodyClass
 */

use app\assets\AppAsset;
use yii\helpers\Html;

AppAsset::register($this);
$this->registerCsrfMetaTags();
$this->registerMetaTag(['charset' => Yii::$app->charset], 'charset');
$this->registerMetaTag(['name' => 'viewport', 'content' => 'width=device-width, initial-scale=1']);
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title><?= Html::encode($this->title ? $this->title . ' - ' . Yii::$app->name : Yii::$app->name) ?></title>
    <?php $this->head() ?>
</head>
<body class="<?= Html::encode($bodyClass ?? '') ?>">
<?php $this->beginBody() ?>
<?= $body ?>
<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
