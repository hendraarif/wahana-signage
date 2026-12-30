<?php
declare(strict_types=1);

namespace App\Controller\Admin;

class SettingsController extends AdminController
{
    public function index()
    {
        $settings = $this->fetchTable('Settings');

        if ($this->request->is(['post', 'put', 'patch'])) {
            $apiKey = trim((string)($this->request->getData('gdrive_api_key') ?? ''));
            $settings->setValue('gdrive_api_key', $apiKey);
            $this->Flash->success(
                $apiKey === ''
                    ? 'API Key dikosongkan. Sistem memakai fallback link publik Google Drive.'
                    : 'Google Drive API Key berhasil disimpan.'
            );

            return $this->redirect('/admin/settings');
        }

        $apiKey = $settings->getValue('gdrive_api_key');
        $this->set(compact('apiKey'));
        $this->viewBuilder()->setTemplatePath('Admin/Settings');
        $this->viewBuilder()->setTemplate('index');

        return null;
    }
}
