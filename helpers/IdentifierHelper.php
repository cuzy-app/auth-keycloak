<?php

/**
 * Keycloak Sign-In
 * @link https://github.com/cuzy-app/auth-keycloak
 * @license https://github.com/cuzy-app/auth-keycloak/blob/main/docs/LICENCE.md
 * @author [Marc FARRE](https://marc.fun) for [CUZY.app](https://www.cuzy.app)
 */

namespace humhub\modules\authKeycloak\helpers;

use humhub\modules\authKeycloak\authclient\Keycloak;
use humhub\modules\user\models\Auth;
use humhub\modules\user\models\User;

/**
 * Finds users by the email or the Keycloak ID (`sub`) Keycloak sends.
 *
 * The database collation treats values as equal that differ in accents, character width or trailing spaces, so a
 * lookalike email would find another user's account. The found value is compared again with the searched one,
 * ignoring only the case of ASCII letters, as HumHub does since 1.19.6.
 */
class IdentifierHelper
{
    public static function isSame(?string $found, mixed $searched): bool
    {
        if ($found === null || (!is_string($searched) && !is_int($searched))) {
            return false;
        }

        return strtolower($found) === strtolower((string)$searched);
    }

    /**
     * @param array $condition other conditions on the user, e.g. `['user_source' => ...]`
     */
    public static function findUserByEmail(mixed $email, array $condition = []): ?User
    {
        if (!is_string($email) || $email === '') {
            return null;
        }

        $user = User::findOne(array_merge($condition, ['email' => $email]));

        return $user !== null && self::isSame($user->email, $email) ? $user : null;
    }

    /**
     * @template T of Auth
     * @param class-string<T> $authClass
     * @return T|null
     */
    public static function findAuth(mixed $sourceId, string $authClass = Auth::class): ?Auth
    {
        if ((!is_string($sourceId) && !is_int($sourceId)) || (string)$sourceId === '') {
            return null;
        }

        foreach ($authClass::find()->where(['source' => Keycloak::DEFAULT_NAME, 'source_id' => (string)$sourceId])->all() as $auth) {
            if (self::isSame($auth->source_id, $sourceId)) {
                return $auth;
            }
        }

        return null;
    }
}
