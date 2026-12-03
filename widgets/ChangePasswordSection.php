<?php

/**
 * Keycloak Sign-In
 * @link https://github.com/cuzy-app/auth-keycloak
 * @license https://github.com/cuzy-app/auth-keycloak/blob/main/docs/LICENCE.md
 * @author [Marc FARRE](https://marc.fun) for [CUZY.app](https://www.cuzy.app)
 */

namespace humhub\modules\authKeycloak\widgets;

use humhub\modules\authKeycloak\authclient\Keycloak;
use humhub\modules\authKeycloak\components\KeycloakApi;
use humhub\modules\authKeycloak\Module;
use humhub\modules\user\models\Auth;
use humhub\modules\user\widgets\security\SecuritySection;
use Yii;

/**
 * The "Change password on Keycloak" section of the account's "Security & Privacy" › "Login" tab,
 * when the setting `addChangePasswordFormToAccount` is enabled and the user signs in with Keycloak.
 *
 * @since 2.0.0
 */
class ChangePasswordSection extends SecuritySection
{
    /**
     * @var KeycloakApi|null|false the API connection, shared by the sections of the request
     * (the security menu checks the visibility of the sections on each page); false while not created
     */
    private static KeycloakApi|false|null $api = false;

    public function getTitle(): string
    {
        return Yii::t('AuthKeycloakModule.base', 'Change password on {keycloakRealmDisplayName}', [
            'keycloakRealmDisplayName' => static::getApi()?->realm['displayName'] ?? '',
        ]);
    }

    public function getDescription(): string
    {
        return Yii::t('AuthKeycloakModule.base', 'Your current password can be changed here.');
    }

    public function isVisible(): bool
    {
        /** @var Module $module */
        $module = Yii::$app->getModule('auth-keycloak');

        // The cheap checks first: the API is only connected for the users signing in with Keycloak
        return !Yii::$app->user->isGuest
            && $module->settings->get('addChangePasswordFormToAccount')
            && Auth::find()->where(['source' => Keycloak::DEFAULT_NAME, 'user_id' => Yii::$app->user->id])->exists()
            && static::getApi() !== null;
    }

    protected function renderContent(): string
    {
        return $this->render('changePasswordSection');
    }

    /**
     * @return KeycloakApi|null the connected API, null if it is not configured or the connection failed
     */
    private static function getApi(): ?KeycloakApi
    {
        if (static::$api === false) {
            $api = new KeycloakApi();
            static::$api = $api->isConnected() ? $api : null;
        }

        return static::$api;
    }
}
