<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Model\Entity\DealerDevice;
use App\Service\DealerStatus;
use Cake\Core\Configure;
use Cake\I18n\DateTime;

class DealersController extends AdminController
{
    public function index(): void
    {
        $dealersTable = $this->fetchTable('Dealers');
        $devicesTable = $this->fetchTable('DealerDevices');
        $q = trim((string)$this->request->getQuery('q'));
        $wilayah = trim((string)$this->request->getQuery('wilayah'));

        $query = $dealersTable->find('forDashboard')
            ->contain(['DealerDevices' => ['sort' => ['DealerDevices.id' => 'ASC']]]);
        if ($q !== '') {
            $deviceDealerIds = $devicesTable->find()
                ->select(['dealer_id'])
                ->where(['OR' => [
                    'DealerDevices.nama_layar LIKE' => '%' . $q . '%',
                    'DealerDevices.kode_perangkat LIKE' => '%' . $q . '%',
                    'DealerDevices.tipe_tv LIKE' => '%' . $q . '%',
                ]])
                ->all()
                ->extract('dealer_id')
                ->toList();
            $query->where(['OR' => [
                'Dealers.nama_dealer LIKE' => '%' . $q . '%',
                'Dealers.kode_dealer_ahm LIKE' => '%' . $q . '%',
                'Dealers.kode_dealer_wms LIKE' => '%' . $q . '%',
                'Dealers.id IN' => $deviceDealerIds ?: [0],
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
        $now = DateTime::now();
        $rows = [];
        foreach ($dealers as $dealer) {
            $devices = $dealer->dealer_devices ?? [];
            $online = 0;
            $playing = 0;
            $error = 0;
            foreach ($devices as $device) {
                $st = DealerStatus::evaluate($device->last_heartbeat, $device->status_player, $now);
                $online += $st['online'] ? 1 : 0;
                $playing += $st['state'] === 'playing' ? 1 : 0;
                $error += $st['state'] === 'error' ? 1 : 0;
            }
            $rows[] = [
                'dealer' => $dealer,
                'device_count' => count($devices),
                'online_count' => $online,
                'playing_count' => $playing,
                'error_count' => $error,
            ];
        }
        $baseUrl = rtrim((string)Configure::read('App.fullBaseUrl'), '/');

        $this->set(compact('rows', 'wilayahList', 'q', 'wilayah', 'baseUrl', 'now'));
        $this->viewBuilder()->setTemplatePath('Admin/Dealers');
        $this->viewBuilder()->setTemplate('index');
    }

    public function edit(int $id)
    {
        $dealers = $this->fetchTable('Dealers');
        $dealer = $dealers->get($id);

        if ($this->request->is(['post', 'put', 'patch'])) {
            $data = $this->request->getData();
            $payload = [
                'nama_wilayah' => trim((string)($data['nama_wilayah'] ?? '')),
                'nama_dealer' => trim((string)($data['nama_dealer'] ?? '')),
                'kategori_jaringan' => trim((string)($data['kategori_jaringan'] ?? '')),
            ];
            $dealer = $dealers->patchEntity($dealer, $payload, [
                'fields' => ['nama_wilayah', 'nama_dealer', 'kategori_jaringan'],
            ]);
            if ($dealers->save($dealer)) {
                $this->Flash->success('Informasi dealer berhasil disimpan.');

                return $this->redirect('/admin/dealers/edit/' . $id);
            }
            $this->Flash->error('Gagal menyimpan informasi dealer. Periksa kembali isian Anda.');
        }

        $devices = $this->fetchTable('DealerDevices')->find()
            ->where(['DealerDevices.dealer_id' => $id])
            ->orderBy(['DealerDevices.id' => 'ASC'])
            ->all();
        $now = DateTime::now();
        $deviceRows = [];
        foreach ($devices as $device) {
            $deviceRows[] = [
                'device' => $device,
                'status' => DealerStatus::evaluate($device->last_heartbeat, $device->status_player, $now),
            ];
        }
        $baseUrl = rtrim((string)Configure::read('App.fullBaseUrl'), '/');
        $this->set(compact('dealer', 'deviceRows', 'baseUrl'));
        $this->viewBuilder()->setTemplatePath('Admin/Dealers');
        $this->viewBuilder()->setTemplate('edit');
    }

    public function addDevice(int $dealerId)
    {
        $this->request->allowMethod(['post']);
        $dealers = $this->fetchTable('Dealers');
        $devices = $this->fetchTable('DealerDevices');
        $dealer = $dealers->get($dealerId);
        $data = $this->request->getData();

        $namaLayar = trim((string)($data['nama_layar'] ?? ''));
        $osType = (string)($data['os_type'] ?? 'vidaa_web');
        $orientasi = (int)($data['orientasi_layar'] ?? 0);
        if (!in_array($osType, $devices::OS_TYPES, true)) {
            $osType = 'vidaa_web';
        }
        if (!in_array($orientasi, $devices::ORIENTATIONS, true)) {
            $orientasi = 0;
        }
        if ($namaLayar === '') {
            $count = $devices->find()->where(['dealer_id' => $dealer->id])->count();
            $namaLayar = 'TV ' . ($count + 1);
        }

        $device = $devices->newEntity([
            'dealer_id' => (int)$dealer->id,
            'nama_layar' => $namaLayar,
            'kode_perangkat' => $devices->generateKodePerangkat((int)$dealer->id, (string)$dealer->kode_dealer_ahm),
            'api_token' => $devices->generateToken(),
            'tipe_tv' => trim((string)($data['tipe_tv'] ?? '')) ?: null,
            'os_type' => $osType,
            'orientasi_layar' => $orientasi,
            'status_player' => 'offline',
        ]);
        if ($device->hasErrors() || !$devices->save($device)) {
            $details = [];
            foreach ($device->getErrors() as $field => $fieldErrors) {
                foreach ($fieldErrors as $msg) {
                    $details[] = $field . ': ' . $msg;
                }
            }
            $this->Flash->error('Gagal menambah TV: ' . ($details ? implode('; ', $details) : 'kesalahan database'));
        } else {
            $this->Flash->success('TV baru "' . $device->nama_layar . '" berhasil ditambahkan (Kode TV: ' . $device->kode_perangkat . ').');
        }

        return $this->redirect('/admin/dealers/edit/' . $dealerId);
    }

    public function editDevice(int $id)
    {
        $devices = $this->fetchTable('DealerDevices');
        $device = $devices->find()->contain(['Dealers'])->where(['DealerDevices.id' => $id])->firstOrFail();
        $dealer = $device->dealer;

        if ($this->request->is(['post', 'put', 'patch'])) {
            $data = $this->request->getData();
            $payload = [
                'nama_layar' => trim((string)($data['nama_layar'] ?? '')),
                'tipe_tv' => trim((string)($data['tipe_tv'] ?? '')),
                'os_type' => (string)($data['os_type'] ?? 'vidaa_web'),
                'orientasi_layar' => (int)($data['orientasi_layar'] ?? 0),
            ];
            $device = $devices->patchEntity($device, $payload, [
                'fields' => ['nama_layar', 'tipe_tv', 'os_type', 'orientasi_layar'],
            ]);
            if (!$device->hasErrors() && $devices->save($device)) {
                $this->Flash->success('Konfigurasi TV berhasil disimpan.');

                return $this->redirect('/admin/dealers/device/edit/' . $id);
            }
            $this->Flash->error('Gagal menyimpan konfigurasi TV. Periksa kembali isian Anda.');
        }

        $status = DealerStatus::evaluate($device->last_heartbeat, $device->status_player);
        $isLastDevice = $devices->find()->where(['dealer_id' => $device->dealer_id])->count() <= 1;
        $baseUrl = rtrim((string)Configure::read('App.fullBaseUrl'), '/');
        $this->set(compact('device', 'dealer', 'status', 'baseUrl', 'isLastDevice'));
        $this->viewBuilder()->setTemplatePath('Admin/Dealers');
        $this->viewBuilder()->setTemplate('device_edit');
    }

    public function deleteDevice(int $id)
    {
        $this->request->allowMethod(['post']);
        $devices = $this->fetchTable('DealerDevices');
        $device = $devices->get($id);
        $dealerId = (int)$device->dealer_id;
        $count = $devices->find()->where(['dealer_id' => $dealerId])->count();
        if ($count <= 1) {
            $this->Flash->error('Tidak dapat menghapus TV terakhir milik dealer. Minimal harus ada 1 TV per dealer.');
            return $this->redirect('/admin/dealers/device/edit/' . $id);
        }
        if ($devices->delete($device)) {
            $this->Flash->success('TV "' . $device->nama_layar . '" berhasil dihapus.');
        } else {
            $this->Flash->error('Gagal menghapus TV.');
        }

        return $this->redirect('/admin/dealers/edit/' . $dealerId);
    }

    public function regenerateDeviceToken(int $id)
    {
        $this->request->allowMethod(['post']);
        $devices = $this->fetchTable('DealerDevices');
        $device = $devices->get($id);
        $device->set('api_token', $devices->generateToken());
        if ($devices->save($device)) {
            $this->Flash->success('Token baru untuk TV "' . $device->nama_layar . '" berhasil dibuat. Perangkat yang memakai token lama harus login ulang.');
        } else {
            $this->Flash->error('Gagal membuat token baru.');
        }

        return $this->redirect('/admin/dealers/device/edit/' . $id);
    }
}
