<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Controller\AppController;
use Cake\Event\EventInterface;

class AdminController extends AppController
{
    protected array $authUser = [];

    public function beforeFilter(EventInterface $event)
    {
        parent::beforeFilter($event);

        $user = $this->request->getSession()->read('AuthUser');
        if (!$user) {
            return $this->redirect('/admin/login');
        }

        $this->authUser = (array)$user;
        $this->set('currentUser', $this->authUser);
        $this->viewBuilder()->setLayout('admin');

        return null;
    }
}
