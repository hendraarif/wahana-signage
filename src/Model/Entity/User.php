<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * @property int $id
 * @property string $username
 * @property string $password
 * @property string|null $nama
 * @property string $role
 * @property \Cake\I18n\DateTime|null $last_login
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime $modified
 */
class User extends Entity
{
    protected array $_accessible = [
        '*' => true,
    ];

    protected array $_hidden = [
        'password',
    ];

    protected function _setPassword(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }
        if (str_starts_with($value, '$2y$') || str_starts_with($value, '$argon2')) {
            return $value;
        }

        return password_hash($value, PASSWORD_DEFAULT);
    }
}
