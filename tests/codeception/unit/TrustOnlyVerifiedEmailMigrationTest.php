<?php

/**
 * Keycloak Sign-In
 * @link https://github.com/cuzy-app/auth-keycloak
 * @license https://github.com/cuzy-app/auth-keycloak/blob/main/docs/LICENCE.md
 * @author [Marc FARRE](https://marc.fun) for [CUZY.app]([REDACTED:CUZY_SEO_SITE])
 */

namespace tests\codeception\unit\modules\authKeycloak;

use humhub\components\Migration;
use humhub\modules\authKeycloak\models\ConfigureForm;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

/**
 * The email of Keycloak is trusted only when verified by default, but the installs configured before keep their behaviour.
 */
class TrustOnlyVerifiedEmailMigrationTest extends HumHubDbTestCase
{
    private function runMigration(): void
    {
        $name = 'm261201_100000_keep_email_trust_of_existing_installs';
        require_once Yii::getAlias('@authkeycloak/migrations/' . $name . '.php');
        /** @var Migration $migration */
        $migration = new $name(['db' => Yii::$app->db, 'compact' => true]);
        ob_start();
        $migration->safeUp();
        ob_end_clean();
        Yii::$app->getModule('auth-keycloak')->settings->reload();
    }

    private function clearSettings(): void
    {
        Yii::$app->db->createCommand()->delete('setting', ['module_id' => 'auth-keycloak'])->execute();
        Yii::$app->getModule('auth-keycloak')->settings->reload();
    }

    public function testNewInstallGetsTheNewDefault(): void
    {
        $this->clearSettings();
        $this->runMigration();

        $settings = Yii::$app->getModule('auth-keycloak')->settings;
        $this->assertNull($settings->get('trustOnlyVerifiedEmail'));
        $this->assertTrue((new ConfigureForm())->trustOnlyVerifiedEmail);
    }

    public function testConfiguredInstallKeepsTheOldBehaviour(): void
    {
        $this->clearSettings();
        $settings = Yii::$app->getModule('auth-keycloak')->settings;
        $settings->set('clientId', 'humhub');

        $this->runMigration();

        $this->assertSame(0, $settings->get('trustOnlyVerifiedEmail', true));
        $this->assertFalse((new ConfigureForm())->trustOnlyVerifiedEmail);
    }

    public function testAStoredValueIsKept(): void
    {
        $this->clearSettings();
        $settings = Yii::$app->getModule('auth-keycloak')->settings;
        $settings->set('clientId', 'humhub');
        $settings->set('trustOnlyVerifiedEmail', true);

        $this->runMigration();

        $this->assertSame(1, $settings->get('trustOnlyVerifiedEmail', false));
    }
}
