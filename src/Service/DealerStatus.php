<?php
declare(strict_types=1);

namespace App\Service;

use App\Model\Table\DealerDevicesTable;
use Cake\I18n\DateTime;

class DealerStatus
{
    /**
     * @return array{online: bool, state: string, label: string, seconds_ago: int|null, heartbeat_at: string|null, relative: string}
     */
    public static function evaluate(?DateTime $lastHeartbeat, ?string $statusPlayer, ?DateTime $now = null): array
    {
        $now = $now ?? DateTime::now();
        if ($lastHeartbeat === null) {
            return [
                'online' => false,
                'state' => 'offline',
                'label' => 'Offline',
                'seconds_ago' => null,
                'heartbeat_at' => null,
                'relative' => 'Belum pernah aktif',
            ];
        }

        $seconds = max(0, $now->getTimestamp() - $lastHeartbeat->getTimestamp());
        $online = $seconds <= DealerDevicesTable::HEARTBEAT_THRESHOLD_SECONDS;

        if (!$online) {
            $state = 'offline';
            $label = 'Offline';
        } elseif ($statusPlayer === 'error') {
            $state = 'error';
            $label = 'Online · Error';
        } else {
            $state = 'playing';
            $label = 'Online · Playing';
        }

        return [
            'online' => $online,
            'state' => $state,
            'label' => $label,
            'seconds_ago' => $seconds,
            'heartbeat_at' => $lastHeartbeat->format('Y-m-d H:i:s'),
            'relative' => self::relative($seconds),
        ];
    }

    public static function relative(int $seconds): string
    {
        if ($seconds < 60) {
            return $seconds . ' dtk lalu';
        }
        if ($seconds < 3600) {
            return intdiv($seconds, 60) . ' mnt lalu';
        }
        if ($seconds < 86400) {
            return intdiv($seconds, 3600) . ' jam lalu';
        }

        return intdiv($seconds, 86400) . ' hari lalu';
    }
}
