<?php

/**
 * Keycloak Sign-In
 * @link https://github.com/cuzy-app/auth-keycloak
 * @license https://github.com/cuzy-app/auth-keycloak/blob/main/docs/LICENCE.md
 * @author [Marc FARRE](https://marc.fun) for [CUZY.app](https://www.cuzy.app)
 */

namespace humhub\modules\authKeycloak\controllers;

use humhub\modules\admin\components\Controller;
use humhub\modules\authKeycloak\components\KeycloakApi;
use humhub\modules\authKeycloak\models\ConfigureForm;
use humhub\modules\user\components\SudoFilter;
use Yii;

/**
 * Module configuation
 */
class ConfigController extends Controller
{
    /**
     * @inheritdoc
     */
    public function behaviors()
    {
        // Replacing a secret asks for the sudo mode confirmation (own key: the `sudo` filter of the parent may
        // already protect the whole administration)
        return array_merge(parent::behaviors(), [
            'sudoSecrets' => [
                'class' => SudoFilter::class,
                'only' => ['index'],
                'when' => function () {
                    $model = new ConfigureForm();
                    $storedClientSecret = $model->clientSecret;
                    $storedApiPassword = $model->apiPassword;

                    return $model->load(Yii::$app->request->post())
                        && $model->changesSecrets($storedClientSecret, $storedApiPassword);
                },
            ],
        ]);
    }

    /**
     * Render admin only page
     *
     * @return string
     */
    public function actionIndex()
    {
        $model = new ConfigureForm();
        $storedClientSecret = $model->clientSecret;
        $storedApiPassword = $model->apiPassword;

        if ($model->load(Yii::$app->request->post())) {
            $model->restoreSecretsIfUnchanged($storedClientSecret, $storedApiPassword);
            if ($model->validate() && $model->save()) {
                $this->view->saved();
            }
        }

        // Uses the real secrets, so this must run before they are masked for display below.
        $keycloakApi = new KeycloakApi();
        $apiAuthentificationSuccess = $keycloakApi->isConnected();

        // Never echo a real stored secret back into the form: any other admin could read or copy
        // it via the password field's reveal icon.
        $model->maskSecretsForDisplay();

        return $this->render('index', [
            'model' => $model,
            'apiAuthentificationSuccess' => $apiAuthentificationSuccess,
        ]);
    }
}
