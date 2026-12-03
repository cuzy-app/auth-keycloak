<?php

/**
 * Keycloak Sign-In
 * @link https://github.com/cuzy-app/auth-keycloak
 * @license https://github.com/cuzy-app/auth-keycloak/blob/main/docs/LICENCE.md
 * @author [Marc FARRE](https://marc.fun) for [CUZY.APP](https://www.cuzy.app)
 */

namespace tests\codeception\unit\modules\authKeycloak;

use humhub\modules\authKeycloak\authclient\Keycloak;
use humhub\modules\authKeycloak\controllers\UserController;
use humhub\modules\authKeycloak\Events;
use humhub\modules\authKeycloak\widgets\ChangePasswordSection;
use humhub\modules\user\models\Auth;
use humhub\modules\user\widgets\security\SecurityLoginSections;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\base\Event;
use yii\web\ForbiddenHttpException;

/**
 * The "Change password on Keycloak" section of the account's "Security & Privacy" › "Login" tab (HumHub 1.20)
 */
class ChangePasswordSectionTest extends HumHubDbTestCase
{
    public function testSectionIsAddedToTheLoginTab(): void
    {
        // The handler adds the section to the stack (the handler of config.php already ran on init: removed first)
        $stack = new SecurityLoginSections();
        $stack->removeWidget(ChangePasswordSection::class);
        $this->assertFalse($this->hasSection($stack));

        Events::onSecurityLoginSectionsInit(new Event(['sender' => $stack]));
        $this->assertTrue($this->hasSection($stack));
    }

    public function testHiddenWhileTheSettingIsDisabled(): void
    {
        $this->becomeUser('User1');
        $this->addKeycloakAuth();
        Yii::$app->getModule('auth-keycloak')->settings->set('addChangePasswordFormToAccount', false);

        $this->assertFalse((new ChangePasswordSection())->isVisible());
    }

    public function testHiddenForUsersNotSigningInWithKeycloak(): void
    {
        $this->becomeUser('User1');
        Yii::$app->getModule('auth-keycloak')->settings->set('addChangePasswordFormToAccount', true);

        $this->assertFalse((new ChangePasswordSection())->isVisible());
    }

    public function testChangePasswordActionIsForbiddenWhenTheSectionIsHidden(): void
    {
        $this->becomeUser('User1');
        Yii::$app->getModule('auth-keycloak')->settings->set('addChangePasswordFormToAccount', false);

        $this->expectException(ForbiddenHttpException::class);
        (new UserController('user', Yii::$app->getModule('auth-keycloak')))->actionChangePassword();
    }

    private function hasSection(SecurityLoginSections $stack): bool
    {
        return (bool) array_filter(
            (fn() => $this->getWidgets())->call($stack),
            static fn(array $widget) => $widget[0] === ChangePasswordSection::class,
        );
    }

    private function addKeycloakAuth(): void
    {
        $auth = new Auth(['user_id' => Yii::$app->user->id, 'source' => Keycloak::DEFAULT_NAME, 'source_id' => 'sub-1']);
        $this->assertTrue($auth->save());
    }
}
