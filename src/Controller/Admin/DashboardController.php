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
        $dealers = $this->fetchTable('Dealers')->find('forDashboard')->all();

        $rows = [];
        $stats = ['total' => 0, 'online' => 0, 'playing' => 0, 'offline' => 0, 'error' => 0];
        foreach ($dealers as $dealer) {
            $status = DealerStatus::evaluate($dealer->last_heartbeat, $dealer->status_player, $now);
            $rows[] = ['dealer' => $dealer, 'status' => $status];
            $stats['total']++;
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
        $dealers = $this->fetchTable('Dealers')->find('forDashboard')->all();
        $stats = ['total' => 0, 'online' => 0, 'playing' => 0, 'offline' => 0, 'error' => 0];
        $items = [];
        foreach ($dealers as $dealer) {
            $status = DealerStatus::evaluate($dealer->last_heartbeat, $dealer->status_player, $now);
            $stats['total']++;
            $stats['online'] += $status['online'] ? 1 : 0;
            $stats['offline'] += $status['online'] ? 0 : 1;
            $stats['playing'] += $status['state'] === 'playing' ? 1 : 0;
            $stats['error'] += $status['state'] === 'error' ? 1 : 0;
            $items[] = [
                'id' => $dealer->id,
                'state' => $status['state'],
                'online' => $status['online'],
                'label' => $status['label'],
                'relative' => $status['relative'],
                'heartbeat_at' => $status['heartbeat_at'],
                'seconds_ago' => $status['seconds_ago'],
                'current_video' => $dealer->current_video,
            ];
        }

        $payload = [
            'success' => true,
            'server_time' => $now->format('Y-m-d H:i:s'),
            'stats' => $stats,
            'dealers' => $items,
        ];

        return $this->response
            ->withType('application/json')
            ->withHeader('Cache-Control', 'no-store')
            ->withStringBody((string)json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
