<?php

/**
 * Keycloak Sign-In
 * @link https://github.com/cuzy-app/auth-keycloak
 * @license https://github.com/cuzy-app/auth-keycloak/blob/main/docs/LICENCE.md
 * @author [Marc FARRE](https://marc.fun) for [CUZY.app](https://www.cuzy.app)
 */

namespace humhub\modules\authKeycloak\controllers;

use humhub\modules\authKeycloak\components\KeycloakApi;
use humhub\modules\authKeycloak\widgets\ChangePasswordSection;
use humhub\modules\user\components\BaseAccountController;
use humhub\modules\user\components\SudoFilter;
use Yii;
use yii\web\ForbiddenHttpException;
use yii\web\Response;

/**
 * Changes the user's password on Keycloak, from the section of the account's "Security & Privacy" › "Login" tab
 * (see ChangePasswordSection)
 */
class UserController extends BaseAccountController
{
    /**
     * @inheritdoc
     */
    public function behaviors()
    {
        return array_merge(parent::behaviors(), [
            'sudo' => ['class' => SudoFilter::class, 'only' => ['change-password']],
        ]);
    }

    public function actionChangePassword(): Response
    {
        if (!(new ChangePasswordSection())->isVisible()) {
            throw new ForbiddenHttpException();
        }

        if (
            ($post = Yii::$app->request->post())
            && ($newPassword = $post['newPassword'] ?? null)
        ) {
            $newPasswordConfirm = $post['newPasswordConfirm'] ?? null;
            if ($newPassword !== $newPasswordConfirm) {
                $this->view->error(Yii::t('AuthKeycloakModule.base', 'Password confirmation does not match.'));
            } else {
                $keycloakApi = new KeycloakApi();
                $return = $keycloakApi->resetUserPassword(Yii::$app->user->identity, $newPassword);
                if ($return === true) {
                    $this->view->saved();
                } else {
                    $this->view->error($return ?: Yii::t('AuthKeycloakModule.base', 'The new password could not be saved.'));
                }
            }
        }

        return $this->redirect(['/user/security/login']);
    }
}
