<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Model\Entity\Playlist as PlaylistEntity;

class PlaylistsController extends AdminController
{
    public function index(): void
    {
        $playlists = $this->fetchTable('Playlists')->find()
            ->contain(['Dealers'])
            ->orderBy(['Playlists.urutan' => 'ASC', 'Playlists.id' => 'ASC'])
            ->all();
        $apiKey = $this->fetchTable('Settings')->getValue('gdrive_api_key');

        $this->set(compact('playlists', 'apiKey'));
        $this->viewBuilder()->setTemplatePath('Admin/Playlists');
        $this->viewBuilder()->setTemplate('index');
    }

    public function add()
    {
        return $this->form(null);
    }

    public function edit(int $id)
    {
        $playlist = $this->fetchTable('Playlists')->get($id);

        return $this->form($playlist);
    }

    private function form(?PlaylistEntity $playlist)
    {
        $playlists = $this->fetchTable('Playlists');
        if ($playlist === null) {
            $playlist = $playlists->newEmptyEntity();
            $playlist->set('urutan', 0);
            $playlist->set('is_active', true);
        }

        if ($this->request->is(['post', 'put', 'patch'])) {
            $data = $this->request->getData();
            $data['urutan'] = (int)($data['urutan'] ?? 0);
            $playlist = $playlists->patchEntity($playlist, $data, [
                'fields' => ['judul', 'gdrive_original_url', 'target_wilayah', 'target_kategori', 'target_dealer_id', 'urutan', 'is_active'],
            ]);

            $fileId = PlaylistEntity::extractFileId((string)$playlist->get('gdrive_original_url'));
            if ($fileId === null) {
                $playlist->setError('gdrive_original_url', [
                    'invalid' => 'Link Google Drive tidak valid. Contoh: https://drive.google.com/file/d/FILE_ID/view?usp=sharing',
                ]);
            } else {
                $playlist->set('gdrive_file_id', $fileId);
            }

            if (!$playlist->hasErrors() && $playlists->save($playlist)) {
                $this->Flash->success('Playlist berhasil disimpan.');

                return $this->redirect('/admin/playlists');
            }
            if (!$playlist->hasErrors()) {
                $this->Flash->error('Gagal menyimpan playlist.');
            }
        }

        $dealers = $this->fetchTable('Dealers')->find('forDashboard')->all();
        $wilayahList = $this->fetchTable('Dealers')->find()
            ->select(['nama_wilayah'])->distinct()->orderBy(['nama_wilayah' => 'ASC'])->all()
            ->extract('nama_wilayah')->toList();
        $kategoriList = $this->fetchTable('Dealers')->find()
            ->select(['kategori_jaringan'])->distinct()->orderBy(['kategori_jaringan' => 'ASC'])->all()
            ->extract('kategori_jaringan')->toList();
        $apiKey = $this->fetchTable('Settings')->getValue('gdrive_api_key');

        $this->set(compact('playlist', 'dealers', 'wilayahList', 'kategoriList', 'apiKey'));
        $this->viewBuilder()->setTemplatePath('Admin/Playlists');
        $this->viewBuilder()->setTemplate($playlist->isNew() ? 'add' : 'edit');

        return null;
    }

    public function delete(int $id)
    {
        $this->request->allowMethod(['post']);
        $playlists = $this->fetchTable('Playlists');
        $playlist = $playlists->get($id);
        if ($playlists->delete($playlist)) {
            $this->Flash->success('Playlist berhasil dihapus.');
        } else {
            $this->Flash->error('Gagal menghapus playlist.');
        }

        return $this->redirect('/admin/playlists');
    }
}
