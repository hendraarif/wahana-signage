<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Entity\DealerDevice;
use App\Model\Entity\Playlist as PlaylistEntity;
use Cake\Core\Configure;
use Cake\Event\EventInterface;
use Cake\Http\Response;
use Cake\I18n\DateTime;
use Laminas\Diactoros\Stream;

class ApiController extends AppController
{
    public function beforeFilter(EventInterface $event)
    {
        parent::beforeFilter($event);

        $this->response = $this->response
            ->withHeader('Access-Control-Allow-Origin', '*')
            ->withHeader('Access-Control-Allow-Methods', 'GET, POST, HEAD, OPTIONS')
            ->withHeader('Access-Control-Allow-Headers', 'Content-Type, X-Api-Token, Authorization, Accept, Range')
            ->withHeader('Access-Control-Max-Age', '86400');

        if ($this->request->getMethod() === 'OPTIONS') {
            return $this->response->withStatus(204);
        }

        return null;
    }

    /**
     * POST /api/login
     * Input: kode (Kode TV atau Kode Dealer AHM) atau token
     */
    public function login(): Response
    {
        $data = $this->request->getData();
        $kode = trim((string)($data['kode'] ?? $data['kode_dealer_ahm'] ?? ''));
        $token = trim((string)($data['token'] ?? ''));
        $devices = $this->fetchTable('DealerDevices');
        $device = null;

        if ($kode !== '') {
            $device = $devices->findByKodePerangkat($kode);
            if (!$device) {
                $device = $devices->findByToken($kode);
            }
            if (!$device) {
                $dealer = $this->fetchTable('Dealers')->findByKode($kode);
                if ($dealer) {
                    $dealerDevices = $devices->find()
                        ->contain(['Dealers'])
                        ->where(['DealerDevices.dealer_id' => $dealer->id])
                        ->orderBy(['DealerDevices.id' => 'ASC'])
                        ->all()
                        ->toList();
                    if (count($dealerDevices) === 1) {
                        $device = $dealerDevices[0];
                    } elseif (count($dealerDevices) > 1) {
                        $example = $dealerDevices[0]->kode_perangkat ?? '';

                        return $this->json([
                            'success' => false,
                            'message' => 'Dealer ' . $dealer->nama_dealer . ' memiliki ' . count($dealerDevices)
                                . ' TV. Gunakan Kode TV (mis. ' . $example . ') atau URL auto-login TV yang diinginkan.',
                        ], 409);
                    }
                }
            }
        }
        if (!$device && $token !== '') {
            $device = $devices->findByToken($token);
        }

        if (!$device) {
            return $this->json([
                'success' => false,
                'message' => 'Kode TV/dealer atau token tidak ditemukan.',
            ], 401);
        }

        return $this->json($this->buildPayload($device, true));
    }

    /**
     * GET /api/sync
     */
    public function sync(): Response
    {
        $device = $this->fetchTable('DealerDevices')->findByToken($this->getRequestToken());
        if (!$device) {
            return $this->json(['success' => false, 'message' => 'Token perangkat tidak valid.'], 401);
        }

        return $this->json($this->buildPayload($device, false));
    }

    /**
     * POST /api/heartbeat
     * Body: status (playing|error), current_video
     */
    public function heartbeat(): Response
    {
        $devices = $this->fetchTable('DealerDevices');
        $device = $devices->findByToken($this->getRequestToken());
        if (!$device) {
            return $this->json(['success' => false, 'message' => 'Token perangkat tidak valid.'], 401);
        }

        $data = $this->request->getData();
        $status = (string)($data['status'] ?? 'playing');
        if (!in_array($status, ['playing', 'offline', 'error'], true)) {
            $status = 'playing';
        }
        $currentVideo = isset($data['current_video']) ? trim((string)$data['current_video']) : null;
        if ($currentVideo !== null) {
            $currentVideo = mb_substr($currentVideo, 0, 240);
        }

        $now = DateTime::now();
        $device->set('last_heartbeat', $now);
        $device->set('status_player', $status);
        $device->set('current_video', $currentVideo !== '' ? $currentVideo : null);
        $devices->save($device);

        $payload = $this->buildPayload($device, false);

        return $this->json([
            'success' => true,
            'server_time' => $now->format('Y-m-d H:i:s'),
            'playlist_version' => $payload['playlist_version'],
            'orientasi_layar' => $payload['orientasi_layar'],
        ]);
    }

    /**
     * GET /api/stream/{id}?token=...
     * Same-origin proxy to Google Drive (avoids CORS issues on old TV browsers
     * and keeps the Google API key on the server).
     */
    public function stream(int $id): Response
    {
        $device = $this->fetchTable('DealerDevices')->findByToken($this->getRequestToken());
        if (!$device) {
            return $this->json(['success' => false, 'message' => 'Token perangkat tidak valid.'], 401);
        }

        $playlist = $this->fetchTable('Playlists')
            ->find('activeForDevice', device: $device)
            ->where(['Playlists.id' => $id])
            ->first();
        if (!$playlist) {
            return $this->json(['success' => false, 'message' => 'Video tidak ditemukan untuk perangkat ini.'], 404);
        }

        $apiKey = $this->fetchTable('Settings')->getValue('gdrive_api_key', '');
        $sources = [PlaylistEntity::buildStreamUrl($playlist->gdrive_file_id, $apiKey)];
        $fallback = PlaylistEntity::buildFallbackUrl($playlist->gdrive_file_id);
        if (!in_array($fallback, $sources, true)) {
            $sources[] = $fallback;
        }

        $range = $this->request->getHeaderLine('Range');
        foreach ($sources as $url) {
            $result = $this->openRemoteStream($url, $range);
            if ($result === null) {
                continue;
            }
            [$resource, $headers, $status] = $result;

            $response = $this->response
                ->withStatus($status)
                ->withHeader('Content-Type', $headers['content-type'] ?? 'video/mp4')
                ->withHeader('Accept-Ranges', 'bytes')
                ->withHeader('Cache-Control', 'no-store')
                ->withBody(new Stream($resource));

            if (isset($headers['content-length'])) {
                $response = $response->withHeader('Content-Length', $headers['content-length']);
            }
            if (isset($headers['content-range'])) {
                $response = $response->withHeader('Content-Range', $headers['content-range']);
            }

            return $response;
        }

        return $this->json(['success' => false, 'message' => 'Gagal mengambil video dari Google Drive.'], 502);
    }

    private function json(array $payload, int $status = 200): Response
    {
        return $this->response
            ->withStatus($status)
            ->withType('application/json')
            ->withHeader('Cache-Control', 'no-store')
            ->withStringBody((string)json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    private function getRequestToken(): string
    {
        $token = trim($this->request->getHeaderLine('X-Api-Token'));
        if ($token === '') {
            $auth = $this->request->getHeaderLine('Authorization');
            if (stripos($auth, 'Bearer ') === 0) {
                $token = trim(substr($auth, 7));
            }
        }
        if ($token === '') {
            $token = trim((string)$this->request->getQuery('token'));
        }
        if ($token === '') {
            $data = $this->request->getData();
            $token = trim((string)($data['token'] ?? ''));
        }

        return $token;
    }

    /**
     * @return array{0: resource, 1: array<string, string>, 2: int}|null
     */
    private function openRemoteStream(string $url, string $range = ''): ?array
    {
        $requestHeaders = ['User-Agent: Mozilla/5.0 (compatible; WahanaSignage/1.0)'];
        if ($range !== '') {
            $requestHeaders[] = 'Range: ' . $range;
        }

        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => implode("\r\n", $requestHeaders),
                'follow_location' => 1,
                'max_redirects' => 5,
                'timeout' => 60,
                'ignore_errors' => true,
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);

        $resource = @fopen($url, 'rb', false, $context);
        if ($resource === false) {
            return null;
        }

        $meta = stream_get_meta_data($resource);
        $rawHeaders = $meta['wrapper_data'] ?? [];
        $parsed = [];
        $status = 0;
        foreach ((array)$rawHeaders as $line) {
            if (preg_match('~^HTTP/\S+\s+(\d{3})~', (string)$line, $matches)) {
                $status = (int)$matches[1];
                $parsed = [];
                continue;
            }
            $pos = strpos((string)$line, ':');
            if ($pos !== false) {
                $parsed[strtolower(trim(substr((string)$line, 0, $pos)))] = trim(substr((string)$line, $pos + 1));
            }
        }

        if ($status < 200 || $status >= 300) {
            fclose($resource);

            return null;
        }
        $contentType = strtolower($parsed['content-type'] ?? '');
        if (str_starts_with($contentType, 'text/html')) {
            fclose($resource);

            return null;
        }

        return [$resource, $parsed, $status];
    }

    private function buildPayload(DealerDevice $device, bool $includeToken): array
    {
        $dealer = $device->dealer;
        if ($dealer === null) {
            $device = $this->fetchTable('DealerDevices')
                ->find()
                ->contain(['Dealers'])
                ->where(['DealerDevices.id' => $device->id])
                ->firstOrFail();
            $dealer = $device->dealer;
        }

        $playlists = $this->fetchTable('Playlists')
            ->find('activeForDevice', device: $device)
            ->all()
            ->toList();
        $apiKey = $this->fetchTable('Settings')->getValue('gdrive_api_key', '');
        $token = (string)$device->api_token;
        $baseUrl = rtrim((string)Configure::read('App.fullBaseUrl'), '/');

        $items = [];
        $versionParts = [];
        foreach ($playlists as $playlist) {
            $streamUrl = PlaylistEntity::buildStreamUrl($playlist->gdrive_file_id, $apiKey);
            $items[] = [
                'id' => $playlist->id,
                'judul' => $playlist->judul,
                'gdrive_file_id' => $playlist->gdrive_file_id,
                'stream_url' => $streamUrl,
                'download_url' => $streamUrl,
                'fallback_url' => PlaylistEntity::buildFallbackUrl($playlist->gdrive_file_id),
                'proxy_url' => $baseUrl . '/api/stream/' . $playlist->id . '?token=' . rawurlencode($token),
                'urutan' => (int)$playlist->urutan,
                'modified' => $playlist->modified instanceof \DateTimeInterface ? $playlist->modified->format('Y-m-d H:i:s') : '',
            ];
            $versionParts[] = sprintf(
                '%d:%s:%d',
                $playlist->id,
                $playlist->gdrive_file_id,
                $playlist->modified instanceof \DateTimeInterface ? $playlist->modified->getTimestamp() : 0
            );
        }

        $versionParts[] = 'o' . (int)$device->orientasi_layar . ':' . $device->os_type . ':' . $device->id;
        sort($versionParts);

        $payload = [
            'success' => true,
            'server_time' => DateTime::now()->format('Y-m-d H:i:s'),
            'dealer' => [
                'id' => $dealer->id,
                'kode_dealer_ahm' => $dealer->kode_dealer_ahm,
                'nama_dealer' => $dealer->nama_dealer,
                'nama_wilayah' => $dealer->nama_wilayah,
                'kategori_jaringan' => $dealer->kategori_jaringan,
                'tipe_tv' => $device->tipe_tv,
            ],
            'device' => [
                'id' => $device->id,
                'dealer_id' => $device->dealer_id,
                'nama_layar' => $device->nama_layar,
                'kode_perangkat' => $device->kode_perangkat,
                'tipe_tv' => $device->tipe_tv,
                'os_type' => $device->os_type,
                'orientasi_layar' => (int)$device->orientasi_layar,
            ],
            'orientasi_layar' => (int)$device->orientasi_layar,
            'os_type' => $device->os_type,
            'playlist_version' => sha1(implode('|', $versionParts)),
            'playlists' => $items,
        ];
        if ($includeToken) {
            $payload['api_token'] = $token;
        }

        return $payload;
    }
}
