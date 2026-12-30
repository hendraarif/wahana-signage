<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Http\Response;

class PagesController extends AppController
{
    public function display(...$path): ?Response
    {
        return $this->redirect('/admin');
    }

    public function home(): void
    {
        $this->viewBuilder()->setLayout('public')->setTemplate('home');
    }

    /**
     * /player → /player/index.html sambil mempertahankan query string (?token=...)
     * agar URL auto-login https://promosi-dev.wahanaartha.com/player?token=... bekerja.
     */
    public function player(): ?Response
    {
        $query = $this->request->getUri()->getQuery();
        $target = '/player/index.html' . ($query !== '' ? '?' . $query : '');

        return $this->redirect($target, 302);
    }

    public function privacyPolicy(): void
    {
        $this->viewBuilder()->setLayout('public')->setTemplate('privacy_policy');
    }

    public function termOfService(): void
    {
        $this->viewBuilder()->setLayout('public')->setTemplate('term_of_service');
    }
}
