<?php

/**
 * Keycloak Sign-In
 * @link https://github.com/cuzy-app/auth-keycloak
 * @license https://github.com/cuzy-app/auth-keycloak/blob/main/docs/LICENCE.md
 * @author [Marc FARRE](https://marc.fun) for [CUZY.APP](https://www.cuzy.app)
 */

namespace tests\codeception\unit\modules\authKeycloak;

use humhub\modules\authKeycloak\controllers\ConfigController;
use humhub\modules\authKeycloak\models\ConfigureForm;
use humhub\modules\user\components\SudoFilter;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

/**
 * Replacing a secret of the configuration asks for the sudo mode confirmation (HumHub 1.20)
 */
class ConfigSudoTest extends HumHubDbTestCase
{
    public function testUnchangedSecretsDoNotAsk(): void
    {
        $model = new ConfigureForm();
        $model->clientSecret = ConfigureForm::SECRET_PLACEHOLDER;
        $model->apiPassword = ConfigureForm::SECRET_PLACEHOLDER;
        $this->assertFalse($model->changesSecrets('stored-secret', 'stored-password'));

        // Nothing stored and nothing entered
        $model->clientSecret = '';
        $model->apiPassword = null;
        $this->assertFalse($model->changesSecrets(null, ''));
    }

    public function testReplacedOrDeletedSecretAsks(): void
    {
        $model = new ConfigureForm();
        $model->clientSecret = 'new-secret';
        $model->apiPassword = ConfigureForm::SECRET_PLACEHOLDER;
        $this->assertTrue($model->changesSecrets('stored-secret', 'stored-password'));

        $model->clientSecret = ConfigureForm::SECRET_PLACEHOLDER;
        $model->apiPassword = '';
        $this->assertTrue($model->changesSecrets('stored-secret', 'stored-password'));
    }

    public function testTheConfigurationIsProtected(): void
    {
        $controller = new ConfigController('config', Yii::$app->getModule('auth-keycloak'));
        $filter = $controller->getBehavior('sudoSecrets');

        $this->assertInstanceOf(SudoFilter::class, $filter);
        $this->assertSame(['index'], $filter->only);
    }
}
