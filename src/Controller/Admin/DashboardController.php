<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Service\DealerStatus;
use Cake\Core\Configure;
use Cake\I18n\DateTime;

class DashboardController extends AdminController
{
    public function index(): void
    {
        $now = DateTime::now();
        $devices = $this->fetchTable('DealerDevices')->find('forDashboard')->all();
        $totalDealers = $this->fetchTable('Dealers')->find()->count();

        $rows = [];
        $stats = ['dealers' => $totalDealers, 'total' => 0, 'devices' => 0, 'online' => 0, 'playing' => 0, 'offline' => 0, 'error' => 0];
        foreach ($devices as $device) {
            $status = DealerStatus::evaluate($device->last_heartbeat, $device->status_player, $now);
            $rows[] = ['device' => $device, 'dealer' => $device->dealer, 'status' => $status];
            $stats['total']++;
            $stats['devices']++;
            $stats['online'] += $status['online'] ? 1 : 0;
            $stats['offline'] += $status['online'] ? 0 : 1;
            $stats['playing'] += $status['state'] === 'playing' ? 1 : 0;
            $stats['error'] += $status['state'] === 'error' ? 1 : 0;
        }

        $playlists = $this->fetchTable('Playlists')->find()
            ->orderBy(['urutan' => 'ASC', 'id' => 'ASC'])->all();
        $apiKey = $this->fetchTable('Settings')->getValue('gdrive_api_key');
        $baseUrl = rtrim((string)Configure::read('App.fullBaseUrl'), '/');

        $this->set(compact('rows', 'stats', 'playlists', 'apiKey', 'baseUrl'));
        $this->viewBuilder()->setTemplatePath('Admin/Dashboard');
        $this->viewBuilder()->setTemplate('index');
    }

    public function status()
    {
        $now = DateTime::now();
        $devices = $this->fetchTable('DealerDevices')->find('forDashboard')->all();
        $totalDealers = $this->fetchTable('Dealers')->find()->count();
        $stats = ['dealers' => $totalDealers, 'total' => 0, 'devices' => 0, 'online' => 0, 'playing' => 0, 'offline' => 0, 'error' => 0];
        $items = [];
        foreach ($devices as $device) {
            $status = DealerStatus::evaluate($device->last_heartbeat, $device->status_player, $now);
            $stats['total']++;
            $stats['devices']++;
            $stats['online'] += $status['online'] ? 1 : 0;
            $stats['offline'] += $status['online'] ? 0 : 1;
            $stats['playing'] += $status['state'] === 'playing' ? 1 : 0;
            $stats['error'] += $status['state'] === 'error' ? 1 : 0;
            $items[] = [
                'id' => $device->id,
                'dealer_id' => $device->dealer_id,
                'nama_layar' => $device->nama_layar,
                'kode_perangkat' => $device->kode_perangkat,
                'state' => $status['state'],
                'online' => $status['online'],
                'label' => $status['label'],
                'relative' => $status['relative'],
                'heartbeat_at' => $status['heartbeat_at'],
                'seconds_ago' => $status['seconds_ago'],
                'current_video' => $device->current_video,
            ];
        }

        $payload = [
            'success' => true,
            'server_time' => $now->format('Y-m-d H:i:s'),
            'stats' => $stats,
            'devices' => $items,
        ];

        return $this->response
            ->withType('application/json')
            ->withHeader('Cache-Control', 'no-store')
            ->withStringBody((string)json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
