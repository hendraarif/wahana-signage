<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Controller\AppController;
use Cake\I18n\DateTime;

class AuthController extends AppController
{
    public function login()
    {
        if ($this->request->getSession()->read('AuthUser')) {
            return $this->redirect('/admin');
        }

        if ($this->request->is('post')) {
            $data = $this->request->getData();
            $username = trim((string)($data['username'] ?? ''));
            $password = (string)($data['password'] ?? '');
            $users = $this->fetchTable('Users');
            $user = $users->find()->where(['username' => $username])->first();

            if ($user && $users->checkPassword($user, $password)) {
                $this->request->getSession()->write('AuthUser', [
                    'id' => $user->id,
                    'username' => $user->username,
                    'nama' => $user->nama,
                ]);
                $user->set('last_login', DateTime::now());
                $users->save($user);
                $this->Flash->success('Selamat datang, ' . ($user->nama ?: $user->username) . '!');

                return $this->redirect('/admin');
            }

            $this->Flash->error('Username atau password salah.');
            $this->set('username', $username);
        }

        $this->viewBuilder()->setLayout('login');
        $this->viewBuilder()->setTemplatePath('Admin/Auth');
        $this->viewBuilder()->setTemplate('login');
    }

    public function logout()
    {
        $this->request->getSession()->destroy();

        return $this->redirect('/admin/login');
    }
}
