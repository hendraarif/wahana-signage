<?php
declare(strict_types=1);

use Cake\Datasource\FactoryLocator;
use Migrations\BaseSeed;

class SettingsSeed extends BaseSeed
{
    public function run(): void
    {
        $settings = FactoryLocator::get('Table')->get('Settings');
        if (!$settings->find()->where(['setting_key' => 'gdrive_api_key'])->first()) {
            $settings->save($settings->newEntity([
                'setting_key' => 'gdrive_api_key',
                'setting_value' => '',
            ]));
        }
        if ($this->io) {
            $this->io->out('Default settings ensured.');
        }
    }
}
