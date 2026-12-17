<?php

/**
 * Keycloak Sign-In
 * @link https://github.com/cuzy-app/auth-keycloak
 * @license https://github.com/cuzy-app/auth-keycloak/blob/main/docs/LICENCE.md
 * @author [Marc FARRE](https://marc.fun) for [CUZY.app](https://www.cuzy.app)
 */

namespace humhub\modules\authKeycloak\authclient;

use humhub\modules\authKeycloak\models\AuthKeycloak;
use humhub\modules\authKeycloak\models\ConfigureForm;
use humhub\modules\authKeycloak\Module;
use humhub\modules\authKeycloak\source\KeycloakUserSource;
use humhub\modules\user\models\Auth;
use humhub\modules\user\models\User;
use humhub\modules\user\services\AuthClientUserService;
use PDOException;
use Yii;
use yii\authclient\InvalidResponseException;
use yii\authclient\OpenIdConnect;
use yii\base\InvalidConfigException;
use yii\db\StaleObjectException;
use yii\helpers\BaseInflector;
use yii\web\HttpException;

class Keycloak extends OpenIdConnect
{
    public const DEFAULT_NAME = 'Keycloak';

    /**
     * @inheritdoc
     */
    public $apiBaseUrl;
    /**
     * @var bool
     */
    protected $_userSynced = false;

    /**
     * @inheritdoc
     */
    public function init()
    {
        // web-token/jwt-library is not loaded here on purpose: yii\authclient\OpenIdConnect needs it
        // for ID token validation and HumHub core requires it (^4.1). Bundling a copy in this module
        // made the module's autoloader shadow core's for any Jose class not yet loaded, so token
        // validation could run against a mix of two library versions.
        $config = new ConfigureForm();
        $this->issuerUrl = $config->baseUrl . '/realms/' . $config->realm;
        $this->apiBaseUrl = $this->issuerUrl . '/protocol/openid-connect';

        parent::init();
    }

    /**
     * @param $request
     * @param $accessToken
     * @return void
     */
    public function applyAccessTokenToRequest($request, $accessToken)
    {
        $data = $request->getData();
        $data['Authorization'] = 'Bearer ' . $accessToken->getToken();
        $request->setHeaders($data);
    }

    /**
     * Verifies the signature and the claims of a back-channel logout token
     * https://openid.net/specs/openid-connect-backchannel-1_0.html#Validation
     *
     * @param string $logoutToken
     * @return array the token claims
     * @throws HttpException if the token is not valid
     */
    public function verifyLogoutToken(string $logoutToken): array
    {
        $claims = $this->loadJws($logoutToken);
        $this->validateClaims($claims);

        if (!isset($claims['events']['http://schemas.openid.net/event/backchannel-logout'])) {
            throw new HttpException(400, 'Invalid "events"');
        }
        if (isset($claims['nonce'])) {
            throw new HttpException(400, 'Invalid "nonce"');
        }

        return $claims;
    }

    /**
     * @inheritdoc
     */
    public function getId()
    {
        return self::DEFAULT_NAME;
    }

    /**
     * @inheridoc
     */
    public function getUser()
    {
        $userAttributes = $this->getUserAttributes();

        if (array_key_exists('id', $userAttributes)) {
            $userAuth = Auth::findOne(['source' => self::DEFAULT_NAME, 'source_id' => $userAttributes['id']]);
            if ($userAuth !== null && $userAuth->user !== null) {
                return $userAuth->user;
            }
        }

        if (array_key_exists('email', $userAttributes)) {
            $userByEmail = User::findOne(['email' => $userAttributes['email']]);
            if (
                $userByEmail !== null
                && KeycloakUserSource::isSameEmail($userByEmail->email, $userAttributes['email'])
                && $this->isUserSafeToLink($userByEmail, $userAttributes['id'] ?? null)
            ) {
                return $userByEmail;
            }
        }

        return null;
    }

    /**
     * Called among others by `user/controllers/AuthController::authSuccess()`
     * @inheridoc
     */
    public function getUserAttributes()
    {
        // Avoid looping getUserAttributes()
        if (!$this->_userSynced) {
            $this->_userSynced = true;
            $this->syncUserAttributes();
        }

        return parent::getUserAttributes();
    }

    /**
     * Checks whether a HumHub user found via email fallback is safe to link
     * to the current Keycloak identity.
     *
     * Returns false when the user already has a Keycloak auth record whose source_id
     * differs from the incoming one. Without this guard a Keycloak principal whose
     * email matches an existing HumHub account could impersonate that account even
     * though the two principals have completely different sub claims (source_ids).
     *
     * @param User        $user     The HumHub user found by the fallback lookup.
     * @param string|null $sourceId The source_id (sub) of the currently authenticating Keycloak principal.
     * @return bool
     */
    protected function isUserSafeToLink(User $user, ?string $sourceId): bool
    {
        // No source_id means we cannot reliably identify the Keycloak principal – block linking.
        if ($sourceId === null) {
            return false;
        }

        $existingAuth = Auth::findOne([
            'user_id' => $user->id,
            'source' => self::DEFAULT_NAME,
        ]);

        // No existing Keycloak auth record → safe to link (first Keycloak login for this user).
        // Existing record matches the current source_id → same principal, safe.
        // Existing record has a different source_id → different Keycloak identity already owns
        // this account; block linking to prevent impersonation.
        return $existingAuth === null || $existingAuth->source_id === $sourceId;
    }

    /**
     * Creates or updates the Keycloak Auth record for a given user.
     *
     * Extracted from syncUserAttributes() so the same logic can be called
     * from Events::onAfterLogin() as well. This is needed to recover the
     * Auth record for newly registered users: syncUserAttributes() runs
     * during OAuth callback processing, but at that point a brand-new user
     * does not yet exist in the database, so getUser() returns null and
     * the original logic exits before the Auth record can be written.
     * EVENT_AFTER_LOGIN fires after the user has been persisted, so calling
     * this method from there guarantees the Auth record is created on the
     * very first login.
     *
     * @param User $user
     * @return void
     */
    public function createOrUpdateAuthRecord(User $user)
    {
        $userAttributes = $this->getUserAttributes();
        $sourceId = $userAttributes['id'] ?? null;
        if (!$sourceId) {
            return;
        }

        $auth = AuthKeycloak::findOne([
            'source' => self::DEFAULT_NAME,
            'source_id' => $sourceId,
        ]);

        // Make sure authClient is not doubly assigned
        if ($auth !== null && $auth->user_id !== $user->id) {
            $auth->delete();
            $auth = null;
        }

        // Get Keycloak shared session identifier
        $sid = Yii::$app->request->get('session_state');

        if ($auth === null) {
            $auth = new AuthKeycloak([
                'user_id' => $user->id,
                'source' => self::DEFAULT_NAME,
                'source_id' => (string)$sourceId,
                'keycloak_sid' => $sid,
            ]);
            $auth->save();
        } elseif ($auth->keycloak_sid !== $sid) {
            $auth->keycloak_sid = $sid;
            $auth->save();
        }
    }

    /**
     * @inheridoc
     * @throws StaleObjectException
     * @throws \Throwable
     */
    public function syncUserAttributes()
    {
        $user = $this->getUser();
        if ($user === null) {
            return;
        }

        $userAttributes = $this->getUserAttributes();

        try {
            (new AuthClientUserService($user))->add($this);
        } catch (PDOException) {
        }

        $this->createOrUpdateAuthRecord($user);

        /** @var Module $module */
        $module = Yii::$app->getModule('auth-keycloak');
        $settings = $module->settings;
        $updateHumhubEmailFromBrokerEmail = (bool)$settings->get('updateHumhubEmailFromBrokerEmail');
        $updateHumhubUsernameFromBrokerUsername = (bool)$settings->get('updateHumhubUsernameFromBrokerUsername');

        if (
            $updateHumhubEmailFromBrokerEmail
            && isset($userAttributes['email'])
            && $user->email !== $userAttributes['email']
        ) {
            $user->email = $userAttributes['email'];
            $user->save();
        }

        if (
            $updateHumhubUsernameFromBrokerUsername
            && isset($userAttributes['username'])
            && $user->username !== $userAttributes['username']
        ) {
            $user->username = $userAttributes['username'];
            $user->save();
        }
    }

    /**
     * Returns the normalized user attributes from a Keycloak API user representation,
     * the same way as the ones received on sign in
     *
     * @param array $keycloakUser user representation returned by the Keycloak admin API
     * @return array
     * @throws InvalidConfigException
     */
    public function normalizeApiUserAttributes(array $keycloakUser): array
    {
        $claims = [
            'sub' => $keycloakUser['id'] ?? null,
            'preferred_username' => $keycloakUser['username'] ?? null,
            'email' => $keycloakUser['email'] ?? null,
            'email_verified' => $keycloakUser['emailVerified'] ?? false,
            'given_name' => $keycloakUser['firstName'] ?? null,
            'family_name' => $keycloakUser['lastName'] ?? null,
        ];

        // Custom claims (username mapper, profile fields mapping) can only be resolved from a user attribute having the same name
        foreach ($this->getNormalizeUserAttributeMap() as $actualName) {
            if (is_string($actualName) && !array_key_exists($actualName, $claims)) {
                $claims[$actualName] = $keycloakUser['attributes'][$actualName][0] ?? null;
            }
        }

        $attributes = $this->normalizeUserAttributes(array_filter($claims, static fn($value) => $value !== null));
        $attributes = array_filter($attributes, static fn($value) => $value !== null && $value !== '');

        // The API returns all the user attributes: a mapped profile field that is missing has been removed on Keycloak
        foreach (array_keys($this->getAttributeMapping()) as $field) {
            if ($field !== 'username') {
                $attributes[$field] ??= '';
            }
        }

        return $attributes;
    }

    /**
     * @return array HumHub profile field (or `username`) => Keycloak claim name, from the "Attribute mapping" setting
     */
    public function getAttributeMapping(): array
    {
        /** @var Module $module */
        $module = Yii::$app->getModule('auth-keycloak');
        return ConfigureForm::parseAttributeMapping($module->settings->get('attributeMapping'));
    }

    /**
     * @inheridoc
     */
    protected function initUserAttributes()
    {
        try {
            return $this->api('userinfo');
        } catch (InvalidResponseException|\Exception) {
            return [];
        }
    }

    /**
     * @inheritdoc
     */
    protected function defaultName()
    {
        return self::DEFAULT_NAME;
    }

    /**
     * @inheridoc
     */
    protected function defaultTitle()
    {
        /** @var Module $module */
        $module = Yii::$app->getModule('auth-keycloak');
        return $module->settings->get('title', Yii::t('AuthKeycloakModule.base', ConfigureForm::DEFAULT_TITLE));
    }

    protected function defaultViewOptions()
    {
        return [
            'cssIcon' => 'fa fa-sign-in',
            'buttonBackgroundColor' => '#e0492f',
        ];
    }

    protected function defaultNormalizeUserAttributeMap()
    {
        return array_merge([
            'username' => 'sub',
            'firstname' => 'given_name',
            'lastname' => 'family_name',
        ], $this->getAttributeMapping(), [
            'id' => 'sub',
            'email' => 'email',
        ]);
    }

    /**
     * If the username sent by Keycloak is the user's email, it is replaced by a username auto-generated from the first and last name (CamelCase formatted)
     * If enabled in the module settings, the email is removed if not verified on Keycloak
     * @inerhitdoc
     * @throws InvalidConfigException
     */
    protected function normalizeUserAttributes($attributes)
    {
        $attributes = parent::normalizeUserAttributes($attributes);

        // Multivalued claims: only the first value is used
        foreach (array_keys($this->getAttributeMapping()) as $field) {
            if (isset($attributes[$field]) && is_array($attributes[$field])) {
                $attributes[$field] = $attributes[$field] === [] ? null : reset($attributes[$field]);
            }
        }

        if (
            isset($attributes['username'], $attributes['email'])
            && $attributes['username'] === $attributes['email']
        ) {
            $attributes['username'] = BaseInflector::id2camel(
                BaseInflector::slug(
                    ($attributes['firstname'] ?? '') . ' ' . ($attributes['lastname'] ?? ''),
                ),
            );
        }

        // Ignore unverified emails, so that they cannot be used to sign in to an existing HumHub account
        // (by HumHub core or this module), to create a HumHub account, or to update the HumHub email
        /** @var Module $module */
        $module = Yii::$app->getModule('auth-keycloak');
        if (
            $module->settings->get('trustOnlyVerifiedEmail', true)
            && !filter_var($attributes['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN)
        ) {
            unset($attributes['email']);
        }

        return $attributes;
    }
}
