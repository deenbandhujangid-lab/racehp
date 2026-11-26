<?php
/**
 * One login page for the Super Admin and the engineers.
 *
 * @var yii\web\View $this
 * @var app\models\LoginForm $model
 */

use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

$this->title = 'Staff Login';
?>
<div class="row justify-content-center">
    <div class="col-sm-9 col-md-6 col-lg-4">
        <div class="card p-4 mt-3">
            <h1 class="h4 fw-bold mb-1">Staff Login</h1>
            <p class="muted small">For the shop owner and engineers only.</p>

            <?php $form = ActiveForm::begin() ?>
            <?= $form->field($model, 'username')->textInput(['autofocus' => true, 'autocomplete' => 'username']) ?>
            <?= $form->field($model, 'password')->passwordInput(['autocomplete' => 'current-password']) ?>
            <?= $form->field($model, 'rememberMe')->checkbox() ?>
            <?= Html::submitButton('Login', ['class' => 'btn btn-primary w-100 fw-bold']) ?>
            <?php ActiveForm::end() ?>
        </div>
    </div>
</div>
