<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Service\DealerStatus;
use Cake\Core\Configure;
use Cake\I18n\DateTime;

class DealersController extends AdminController
{
    public function index(): void
    {
        $dealersTable = $this->fetchTable('Dealers');
        $q = trim((string)$this->request->getQuery('q'));
        $wilayah = trim((string)$this->request->getQuery('wilayah'));

        $query = $dealersTable->find('forDashboard');
        if ($q !== '') {
            $query->where(['OR' => [
                'Dealers.nama_dealer LIKE' => '%' . $q . '%',
                'Dealers.kode_dealer_ahm LIKE' => '%' . $q . '%',
                'Dealers.kode_dealer_wms LIKE' => '%' . $q . '%',
                'Dealers.tipe_tv LIKE' => '%' . $q . '%',
            ]]);
        }
        if ($wilayah !== '') {
            $query->where(['Dealers.nama_wilayah' => $wilayah]);
        }

        $dealers = $query->all();
        $wilayahList = $dealersTable->find()
            ->select(['nama_wilayah'])
            ->distinct()
            ->orderBy(['nama_wilayah' => 'ASC'])
            ->all()
            ->extract('nama_wilayah')
            ->toList();
        $baseUrl = rtrim((string)Configure::read('App.fullBaseUrl'), '/');
        $now = DateTime::now();

        $this->set(compact('dealers', 'wilayahList', 'q', 'wilayah', 'baseUrl', 'now'));
        $this->viewBuilder()->setTemplatePath('Admin/Dealers');
        $this->viewBuilder()->setTemplate('index');
    }

    public function edit(int $id)
    {
        $dealers = $this->fetchTable('Dealers');
        $dealer = $dealers->get($id);

        if ($this->request->is(['post', 'put', 'patch'])) {
            $data = $this->request->getData();
            $action = (string)($data['action'] ?? 'save');

            if ($action === 'regenerate_token') {
                $dealer->set('api_token', $dealers->generateToken());
                if ($dealers->save($dealer)) {
                    $this->Flash->success('Token baru berhasil dibuat. Perangkat yang memakai token lama harus login ulang.');
                } else {
                    $this->Flash->error('Gagal membuat token baru.');
                }

                return $this->redirect('/admin/dealers/edit/' . $id);
            }

            $payload = [
                'nama_wilayah' => trim((string)($data['nama_wilayah'] ?? '')),
                'nama_dealer' => trim((string)($data['nama_dealer'] ?? '')),
                'kategori_jaringan' => trim((string)($data['kategori_jaringan'] ?? '')),
                'tipe_tv' => trim((string)($data['tipe_tv'] ?? '')),
                'os_type' => (string)($data['os_type'] ?? 'vidaa_web'),
                'orientasi_layar' => (int)($data['orientasi_layar'] ?? 0),
            ];
            $dealer = $dealers->patchEntity($dealer, $payload, [
                'fields' => ['nama_wilayah', 'nama_dealer', 'kategori_jaringan', 'tipe_tv', 'os_type', 'orientasi_layar'],
            ]);
            if ($dealers->save($dealer)) {
                $this->Flash->success('Konfigurasi perangkat berhasil disimpan.');

                return $this->redirect('/admin/dealers/edit/' . $id);
            }
            $this->Flash->error('Gagal menyimpan konfigurasi. Periksa kembali isian Anda.');
        }

        $status = DealerStatus::evaluate($dealer->last_heartbeat, $dealer->status_player);
        $baseUrl = rtrim((string)Configure::read('App.fullBaseUrl'), '/');
        $this->set(compact('dealer', 'status', 'baseUrl'));
        $this->viewBuilder()->setTemplatePath('Admin/Dealers');
        $this->viewBuilder()->setTemplate('edit');
    }
}
