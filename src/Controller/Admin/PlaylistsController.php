<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Model\Entity\Playlist as PlaylistEntity;
use App\Model\Entity\VideoJob;
use App\Service\GoogleDriveService;
use App\Service\VideoProcessor;

class PlaylistsController extends AdminController
{
    private const UPLOAD_EXTENSIONS = ['mp4', 'mov', 'm4v', 'mkv', 'webm', 'avi', 'mpg', 'mpeg'];

    public function index(): void
    {
        $playlists = $this->fetchTable('Playlists')->find()
            ->contain(['Dealers', 'TargetDevices'])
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
                'fields' => ['judul', 'gdrive_original_url', 'target_wilayah', 'target_kategori', 'target_dealer_id', 'target_device_id', 'urutan', 'is_active'],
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
        $devices = $this->fetchTable('DealerDevices')->find()
            ->contain(['Dealers'])
            ->orderBy(['DealerDevices.dealer_id' => 'ASC', 'DealerDevices.id' => 'ASC'])
            ->all();
        $wilayahList = $this->fetchTable('Dealers')->find()
            ->select(['nama_wilayah'])->distinct()->orderBy(['nama_wilayah' => 'ASC'])->all()
            ->extract('nama_wilayah')->toList();
        $kategoriList = $this->fetchTable('Dealers')->find()
            ->select(['kategori_jaringan'])->distinct()->orderBy(['kategori_jaringan' => 'ASC'])->all()
            ->extract('kategori_jaringan')->toList();
        $apiKey = $this->fetchTable('Settings')->getValue('gdrive_api_key');

        $this->set(compact('playlist', 'dealers', 'devices', 'wilayahList', 'kategoriList', 'apiKey'));
        $this->viewBuilder()->setTemplatePath('Admin/Playlists');
        $this->viewBuilder()->setTemplate($playlist->isNew() ? 'add' : 'edit');

        return null;
    }

    public function process()
    {
        $jobs = $this->fetchTable('VideoJobs');
        $settings = $this->fetchTable('Settings');
        $old = [];

        if ($this->request->is('post')) {
            $data = $this->request->getData();
            $old = $data;
            $judul = trim((string)($data['judul'] ?? ''));
            $link = trim((string)($data['gdrive_original_url'] ?? ''));
            $urutan = max(0, (int)($data['urutan'] ?? 0));
            $targetWilayah = trim((string)($data['target_wilayah'] ?? ''));
            $targetKategori = trim((string)($data['target_kategori'] ?? ''));
            $targetDealerId = (int)($data['target_dealer_id'] ?? 0);
            $targetDeviceId = (int)($data['target_device_id'] ?? 0);
            $errors = [];

            if ($targetDeviceId > 0) {
                $targetDevice = $this->fetchTable('DealerDevices')->find()
                    ->where(['DealerDevices.id' => $targetDeviceId])
                    ->first();
                if ($targetDevice === null) {
                    $errors[] = 'Target TV spesifik tidak ditemukan.';
                    $targetDeviceId = 0;
                } else {
                    $targetDealerId = (int)$targetDevice->dealer_id;
                }
            }

            if ($judul === '') {
                $errors[] = 'Judul video wajib diisi.';
            } elseif (mb_strlen($judul) > 150) {
                $errors[] = 'Judul video maksimal 150 karakter.';
            }

            $upload = $this->request->getUploadedFile('video_file');
            $hasUpload = $upload !== null && (int)$upload->getError() !== UPLOAD_ERR_NO_FILE;
            if ($hasUpload && $link !== '') {
                $errors[] = 'Pilih salah satu sumber: tempel link Google Drive ATAU upload file, bukan keduanya.';
            }

            $sourceType = null;
            $gdriveFileId = null;
            $storedUploadName = null;
            $uploadedFilePath = null;
            $clientName = '';
            $sourceUrl = '';

            if ($hasUpload) {
                $sourceType = 'upload';
                $uploadError = (int)$upload->getError();
                $clientName = (string)$upload->getClientFilename();
                $sourceUrl = $clientName !== '' ? $clientName : 'file upload';
                if ($uploadError !== UPLOAD_ERR_OK) {
                    $errors[] = $this->uploadErrorMessage($uploadError);
                } else {
                    $ext = strtolower(pathinfo($clientName, PATHINFO_EXTENSION));
                    if (!in_array($ext, self::UPLOAD_EXTENSIONS, true)) {
                        $errors[] = 'Format file tidak didukung. Gunakan: ' . implode(', ', self::UPLOAD_EXTENSIONS) . '.';
                    } else {
                        $storedUploadName = 'job_upload_' . bin2hex(random_bytes(8)) . '.' . $ext;
                    }
                }
            } elseif ($link !== '') {
                $sourceType = 'gdrive';
                $sourceUrl = $link;
                $gdriveFileId = PlaylistEntity::extractFileId($link);
                if ($gdriveFileId === null) {
                    $errors[] = 'Link Google Drive mentah tidak valid. Contoh: https://drive.google.com/file/d/FILE_ID/view?usp=sharing';
                }
            } else {
                $errors[] = 'Sumber video wajib diisi: tempel link Google Drive atau upload file.';
            }

            if (!$errors && $hasUpload && $storedUploadName !== null) {
                $processor = new VideoProcessor();
                try {
                    $processor->ensureVideosDir();
                    $uploadedFilePath = $processor->getVideosDir() . $storedUploadName;
                    $upload->moveTo($uploadedFilePath);
                    if (!is_file($uploadedFilePath) || filesize($uploadedFilePath) <= 0) {
                        $errors[] = 'File upload gagal disimpan ke server.';
                    }
                } catch (\Throwable $e) {
                    $errors[] = 'Gagal memindahkan file upload: ' . $e->getMessage();
                }
            }

            if ($errors) {
                if ($uploadedFilePath !== null && is_file($uploadedFilePath)) {
                    @unlink($uploadedFilePath);
                }
                foreach ($errors as $error) {
                    $this->Flash->error($error);
                }
            } else {
                $jobEntity = $jobs->newEntity([
                    'judul' => $judul,
                    'source_type' => $sourceType,
                    'source_url' => mb_substr((string)$sourceUrl, 0, 500),
                    'gdrive_file_id' => $gdriveFileId,
                    'upload_path' => $storedUploadName,
                    'target_wilayah' => $targetWilayah !== '' ? $targetWilayah : null,
                    'target_kategori' => $targetKategori !== '' ? $targetKategori : null,
                    'target_dealer_id' => $targetDealerId > 0 ? $targetDealerId : null,
                    'target_device_id' => $targetDeviceId > 0 ? $targetDeviceId : null,
                    'urutan' => $urutan,
                    'status' => VideoJob::STATUS_QUEUED,
                    'progress' => 0,
                    'message' => 'Menunggu diproses di background...',
                ]);
                if ($jobEntity->hasErrors() || !$jobs->save($jobEntity)) {
                    if ($uploadedFilePath !== null && is_file($uploadedFilePath)) {
                        @unlink($uploadedFilePath);
                    }
                    $details = [];
                    foreach ($jobEntity->getErrors() as $field => $fieldErrors) {
                        foreach ($fieldErrors as $msg) {
                            $details[] = $field . ': ' . $msg;
                        }
                    }
                    $this->Flash->error('Gagal membuat job: ' . ($details ? implode('; ', $details) : 'kesalahan database'));
                } else {
                    $jobId = (int)$jobEntity->id;
                    if (!$this->spawnVideoProcess($jobId)) {
                        $jobs->updateJob($jobId, [
                            'status' => VideoJob::STATUS_FAILED,
                            'message' => 'Gagal menjalankan proses background (exec tidak tersedia / command gagal).',
                        ]);
                        $this->Flash->error('Job #' . $jobId . ' dibuat tetapi proses background gagal dijalankan. Cek konfigurasi PHP exec.');
                    } else {
                        $this->Flash->success('Job #' . $jobId . ' masuk antrean. Proses download, kompres FFmpeg, dan upload berjalan di background.');
                    }

                    return $this->redirect('/admin/playlists/process');
                }
            }
        }

        $dealers = $this->fetchTable('Dealers')->find('forDashboard')->all();
        $devices = $this->fetchTable('DealerDevices')->find()
            ->contain(['Dealers'])
            ->orderBy(['DealerDevices.dealer_id' => 'ASC', 'DealerDevices.id' => 'ASC'])
            ->all();
        $wilayahList = $this->fetchTable('Dealers')->find()
            ->select(['nama_wilayah'])->distinct()->orderBy(['nama_wilayah' => 'ASC'])->all()
            ->extract('nama_wilayah')->toList();
        $kategoriList = $this->fetchTable('Dealers')->find()
            ->select(['kategori_jaringan'])->distinct()->orderBy(['kategori_jaringan' => 'ASC'])->all()
            ->extract('kategori_jaringan')->toList();
        $jobsList = $jobs->find()
            ->contain(['Dealers', 'TargetDevices'])
            ->orderBy(['VideoJobs.id' => 'DESC'])
            ->limit(50)
            ->all();
        $folderId = $settings->getValue('gdrive_upload_folder_id', GoogleDriveService::DEFAULT_FOLDER_ID);
        $saStatus = GoogleDriveService::status();
        $ffmpegPath = $this->findFfmpeg();
        $maxUpload = (string)ini_get('upload_max_filesize');
        $maxPost = (string)ini_get('post_max_size');
        $hasActiveJobs = $jobs->find('active')->count() > 0;

        $this->set(compact(
            'dealers',
            'devices',
            'wilayahList',
            'kategoriList',
            'jobsList',
            'folderId',
            'saStatus',
            'ffmpegPath',
            'maxUpload',
            'maxPost',
            'hasActiveJobs',
            'old'
        ));
        $this->viewBuilder()->setTemplatePath('Admin/Playlists');
        $this->viewBuilder()->setTemplate('process');

        return null;
    }

    public function jobs()
    {
        $this->request->allowMethod(['get']);
        $jobs = $this->fetchTable('VideoJobs')->find()
            ->contain(['Dealers', 'TargetDevices'])
            ->orderBy(['VideoJobs.id' => 'DESC'])
            ->limit(50)
            ->all();
        $data = [];
        foreach ($jobs as $job) {
            $targets = [];
            if ($job->dealer) {
                $targets[] = 'Dealer: ' . $job->dealer->nama_dealer;
            }
            if ($job->target_device) {
                $targets[] = 'TV: ' . $job->target_device->nama_layar . ' (' . $job->target_device->kode_perangkat . ')';
            }
            if ($job->target_wilayah) {
                $targets[] = 'Wilayah: ' . $job->target_wilayah;
            }
            if ($job->target_kategori) {
                $targets[] = 'Kategori: ' . $job->target_kategori;
            }
            $data[] = [
                'id' => (int)$job->id,
                'judul' => (string)$job->judul,
                'source_type' => (string)$job->source_type,
                'status' => (string)$job->status,
                'progress' => (int)$job->progress,
                'message' => (string)($job->message ?? ''),
                'result_file_id' => (string)($job->result_file_id ?? ''),
                'result_url' => (string)($job->result_url ?? ''),
                'playlist_id' => $job->playlist_id ? (int)$job->playlist_id : null,
                'target' => $targets ? implode(', ', $targets) : 'Semua Dealer',
                'urutan' => (int)$job->urutan,
                'created' => $job->created ? $job->created->format('Y-m-d H:i') : '',
                'finished_at' => $job->finished_at ? $job->finished_at->format('Y-m-d H:i') : '',
                'active' => $job->isActive(),
            ];
        }

        return $this->response
            ->withType('application/json')
            ->withStringBody(json_encode(['success' => true, 'jobs' => $data], JSON_UNESCAPED_UNICODE));
    }

    private function spawnVideoProcess(int $jobId): bool
    {
        if (!function_exists('exec')) {
            return false;
        }
        $php = PHP_BINARY;
        $base = strtolower(basename($php));
        if (str_contains($base, 'fpm') || str_contains($base, 'cgi')) {
            $candidate = getenv('SIGNAGE_PHP_BIN') ?: '/usr/bin/php';
            if (is_executable($candidate)) {
                $php = $candidate;
            }
        }
        $cake = ROOT . DS . 'bin' . DS . 'cake.php';
        $logFile = ROOT . DS . 'logs' . DS . 'video_jobs.log';
        $cmd = 'cd ' . escapeshellarg(ROOT) . ' && nohup '
            . escapeshellarg($php) . ' ' . escapeshellarg($cake)
            . ' video:process ' . $jobId . ' >> ' . escapeshellarg($logFile) . ' 2>&1 &';
        $output = [];
        $code = 1;
        @exec($cmd, $output, $code);

        return $code === 0;
    }

    private function uploadErrorMessage(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran file melebihi batas upload server (upload_max_filesize=' . ini_get('upload_max_filesize') . ', post_max_size=' . ini_get('post_max_size') . ').',
            UPLOAD_ERR_PARTIAL => 'Upload file terputus / tidak selesai.',
            UPLOAD_ERR_NO_FILE => 'Tidak ada file yang diupload.',
            UPLOAD_ERR_NO_TMP_DIR => 'Folder sementara PHP tidak tersedia.',
            UPLOAD_ERR_CANT_WRITE => 'Server tidak dapat menulis file upload ke disk.',
            UPLOAD_ERR_EXTENSION => 'Upload dihentikan oleh ekstensi PHP.',
            default => 'Upload file gagal (kode ' . $code . ').',
        };
    }

    private function findFfmpeg(): string
    {
        foreach (['/usr/bin/ffmpeg', '/usr/local/bin/ffmpeg', '/bin/ffmpeg'] as $bin) {
            if (is_executable($bin)) {
                return $bin;
            }
        }
        $found = trim((string)@shell_exec('command -v ffmpeg 2>/dev/null'));

        return is_executable($found) ? $found : '';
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
