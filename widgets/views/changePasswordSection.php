<?php

use humhub\helpers\Html;
use humhub\widgets\bootstrap\Button;
use humhub\widgets\form\ActiveForm;

/**
 * @var $this \humhub\components\View
 */
?>
<?php $form = ActiveForm::begin(['action' => ['/auth-keycloak/user/change-password'], 'sudo' => true]) ?>

<div class="mb-3">
    <label class="form-label" for="auth-keycloak-new-password"><?= Yii::t('AuthKeycloakModule.base', 'New password') ?> *</label>
    <?= Html::passwordInput('newPassword', null, ['id' => 'auth-keycloak-new-password', 'class' => 'form-control', 'required' => true, 'autocomplete' => 'new-password']) ?>
</div>

<div class="mb-3">
    <label class="form-label" for="auth-keycloak-new-password-confirm"><?= Yii::t('AuthKeycloakModule.base', 'Confirm new password') ?> *</label>
    <?= Html::passwordInput('newPasswordConfirm', null, ['id' => 'auth-keycloak-new-password-confirm', 'class' => 'form-control', 'required' => true, 'autocomplete' => 'new-password']) ?>
</div>

<?= Button::save()->submit() ?>

<?php ActiveForm::end() ?>
