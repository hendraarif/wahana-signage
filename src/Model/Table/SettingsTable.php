<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;

/**
 * @method \App\Model\Entity\Setting newEntity(array $data, array $options = [])
 */
class SettingsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('settings');
        $this->setDisplayField('setting_key');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
    }

    public function getValue(string $key, string $default = ''): string
    {
        $row = $this->find()->where(['setting_key' => $key])->first();

        return $row ? (string)$row->setting_value : $default;
    }

    public function setValue(string $key, string $value): void
    {
        $row = $this->find()->where(['setting_key' => $key])->first();
        if (!$row) {
            $row = $this->newEntity(['setting_key' => $key]);
        }
        $row->set('setting_value', $value);
        $this->save($row);
    }
}
