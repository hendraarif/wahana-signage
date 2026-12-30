<?php
declare(strict_types=1);

use Cake\Core\env;
use Cake\Datasource\FactoryLocator;
use Migrations\BaseSeed;

class AdminUserSeed extends BaseSeed
{
    public function run(): void
    {
        $users = FactoryLocator::get('Table')->get('Users');
        $username = (string)(env('SIGNAGE_ADMIN_USER') ?: 'admin');
        $password = (string)(env('SIGNAGE_ADMIN_PASSWORD') ?: 'ChangeMe#2026');

        $existing = $users->find()->where(['username' => $username])->first();
        if ($existing) {
            if ($this->io) {
                $this->io->out("Admin user '{$username}' already exists, skipping.");
            }
            return;
        }

        if ($password === 'ChangeMe#2026' && $this->io) {
            $this->io->warning('Menggunakan password admin default. Set SIGNAGE_ADMIN_PASSWORD lalu ganti password setelah login.');
        }

        $user = $users->newEntity([
            'username' => $username,
            'password' => $password,
            'nama' => 'Administrator',
            'role' => 'admin',
        ]);
        if ($users->save($user)) {
            if ($this->io) {
                $this->io->out("Admin user created: {$username}");
            }
        } else {
            throw new RuntimeException('Failed to create admin user: ' . json_encode($user->getErrors()));
        }
    }
}
