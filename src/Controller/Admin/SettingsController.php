<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Service\GoogleDriveService;

class SettingsController extends AdminController
{
    public function index()
    {
        $settings = $this->fetchTable('Settings');

        if ($this->request->is(['post', 'put', 'patch'])) {
            $apiKey = trim((string)($this->request->getData('gdrive_api_key') ?? ''));
            $folderId = trim((string)($this->request->getData('gdrive_upload_folder_id') ?? ''));
            if ($folderId === '') {
                $folderId = GoogleDriveService::DEFAULT_FOLDER_ID;
            }
            $settings->setValue('gdrive_api_key', $apiKey);
            $settings->setValue('gdrive_upload_folder_id', $folderId);
            $this->Flash->success('Pengaturan Google Drive berhasil disimpan.');

            return $this->redirect('/admin/settings');
        }

        $apiKey = $settings->getValue('gdrive_api_key');
        $folderId = $settings->getValue('gdrive_upload_folder_id', GoogleDriveService::DEFAULT_FOLDER_ID);
        $saStatus = GoogleDriveService::status();
        $this->set(compact('apiKey', 'folderId', 'saStatus'));
        $this->viewBuilder()->setTemplatePath('Admin/Settings');
        $this->viewBuilder()->setTemplate('index');

        return null;
    }
}
