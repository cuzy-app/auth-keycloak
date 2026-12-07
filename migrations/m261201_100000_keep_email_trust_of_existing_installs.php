<?php

use humhub\components\Migration;
use humhub\components\SettingsManager;
use yii\db\Query;

/**
 * The default value of the `trustOnlyVerifiedEmail` setting changed from false to true.
 *
 * Installs already configured before this change (the module has stored settings) and that never saved this setting
 * keep the previous behaviour: the old default is stored explicitly. A fresh install (no stored setting yet, this
 * migration runs when the module is enabled for the first time) gets the new default.
 */
class m261201_100000_keep_email_trust_of_existing_installs extends Migration
{
    private const MODULE_ID = 'auth-keycloak';
    private const SETTING_NAME = 'trustOnlyVerifiedEmail';

    public function safeUp()
    {
        $isConfigured = (new Query())
            ->from('{{%setting}}')
            ->where(['module_id' => self::MODULE_ID])
            ->exists();
        $hasSetting = (new Query())
            ->from('{{%setting}}')
            ->where(['module_id' => self::MODULE_ID, 'name' => self::SETTING_NAME])
            ->exists();

        if (!$isConfigured || $hasSetting) {
            return;
        }

        // The settings manager also takes care of the settings cache
        (new SettingsManager(['moduleId' => self::MODULE_ID]))->set(self::SETTING_NAME, false);
    }

    public function safeDown()
    {
        echo "m261201_100000_keep_email_trust_of_existing_installs cannot be reverted.\n";

        return false;
    }
}
