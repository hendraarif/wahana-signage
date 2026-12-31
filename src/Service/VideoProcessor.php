<?php
declare(strict_types=1);

namespace App\Service;

use App\Model\Entity\VideoJob;
use Cake\I18n\DateTime;
use Cake\ORM\Locator\LocatorAwareTrait;
use RuntimeException;
use Throwable;

/**
 * Pipeline background satu job video:
 * download -> kompres FFmpeg -> upload Google Drive -> simpan playlist -> hapus file temp.
 */
class VideoProcessor
{
    use LocatorAwareTrait;

    private string $videosDir;

    public function __construct(?string $videosDir = null)
    {
        $this->videosDir = rtrim($videosDir ?: (TMP . 'videos'), '/\\') . DIRECTORY_SEPARATOR;
    }

    public function getVideosDir(): string
    {
        return $this->videosDir;
    }

    public function ensureVideosDir(): void
    {
        if (!is_dir($this->videosDir) && !@mkdir($this->videosDir, 0775, true) && !is_dir($this->videosDir)) {
            throw new RuntimeException('Gagal membuat folder sementara: ' . $this->videosDir);
        }
    }

    /**
     * Jalankan job. Mengembalikan true bila job selesai (done).
     */
    public function process(int $jobId): bool
    {
        $jobs = $this->fetchTable('VideoJobs');
        $job = $jobs->get($jobId);
        if ($job->status === VideoJob::STATUS_DONE) {
            return true;
        }

        $this->ensureVideosDir();
        $inputPath = null;
        $outputPath = null;
        $uploadedPath = null;
        $lastProgress = ['time' => 0];
        $progress = 0;

        $set = function (array $fields) use ($jobs, $jobId): void {
            $jobs->updateJob($jobId, $fields);
        };
        $throttle = function (array $fields, bool $force = false) use (&$lastProgress, $set): void {
            if ($force || (time() - $lastProgress['time']) >= 2) {
                $lastProgress['time'] = time();
                $set($fields);
            }
        };

        try {
            $set([
                'status' => VideoJob::STATUS_DOWNLOADING,
                'progress' => 2,
                'message' => 'Menyiapkan sumber video...',
                'started_at' => DateTime::now(),
                'finished_at' => null,
                'result_file_id' => null,
                'result_url' => null,
                'playlist_id' => null,
            ]);

            $this->ensureFfmpeg();

            if ($job->source_type === 'upload') {
                $uploadName = basename((string)$job->upload_path);
                if ($uploadName === '' || !is_file($this->videosDir . $uploadName)) {
                    throw new RuntimeException('File upload tidak ditemukan di folder sementara.');
                }
                $uploadedPath = $this->videosDir . $uploadName;
                $inputPath = $uploadedPath;
                $set([
                    'status' => VideoJob::STATUS_COMPRESSING,
                    'progress' => 30,
                    'message' => 'Sumber: file upload (' . number_format((int)filesize($inputPath) / 1048576, 1) . ' MB). Mulai kompresi...',
                ]);
            } else {
                $fileId = trim((string)$job->gdrive_file_id);
                if ($fileId === '') {
                    throw new RuntimeException('ID file Google Drive sumber kosong.');
                }
                $inputPath = $this->videosDir . 'job_' . $jobId . '_input';
                $drive = new GoogleDriveService();
                $set([
                    'status' => VideoJob::STATUS_DOWNLOADING,
                    'progress' => 3,
                    'message' => 'Mengunduh video dari Google Drive...',
                ]);
                $drive->downloadFile($fileId, $inputPath, function (int $done, int $total) use ($throttle): void {
                    if ($total > 0) {
                        $pct = min(100, (int)floor($done * 100 / $total));
                        $throttle([
                            'status' => VideoJob::STATUS_DOWNLOADING,
                            'progress' => max(3, min(30, 3 + (int)round($pct * 0.27))),
                            'message' => 'Mengunduh video dari Google Drive... ' . $pct . '% (' . number_format($done / 1048576, 1) . ' MB)',
                        ]);
                    } else {
                        $throttle([
                            'status' => VideoJob::STATUS_DOWNLOADING,
                            'progress' => 15,
                            'message' => 'Mengunduh video dari Google Drive... ' . number_format($done / 1048576, 1) . ' MB',
                        ]);
                    }
                });
                $progress = 30;
                $set([
                    'status' => VideoJob::STATUS_COMPRESSING,
                    'progress' => 30,
                    'message' => 'Unduhan selesai (' . number_format((int)filesize($inputPath) / 1048576, 1) . ' MB). Mulai kompresi FFmpeg...',
                ]);
            }

            $outputPath = $this->videosDir . 'job_' . $jobId . '_output.mp4';
            $this->compress($inputPath, $outputPath, $jobId, $throttle);

            $progress = 85;
            $set([
                'status' => VideoJob::STATUS_UPLOADING,
                'progress' => 85,
                'message' => 'Mengunggah hasil kompresi ke Google Drive...',
            ]);

            $settings = $this->fetchTable('Settings');
            $folderId = $settings->getValue('gdrive_upload_folder_id', GoogleDriveService::DEFAULT_FOLDER_ID);
            $fileName = $this->buildFileName((string)$job->judul);
            $drive = new GoogleDriveService();
            $uploaded = $drive->uploadFile($outputPath, $fileName, $folderId);

            $set([
                'status' => VideoJob::STATUS_UPLOADING,
                'progress' => 95,
                'message' => 'Menyimpan ke playlist...',
                'result_file_id' => $uploaded['id'],
                'result_url' => $uploaded['url'],
            ]);

            $playlists = $this->fetchTable('Playlists');
            $playlist = $playlists->newEntity([
                'judul' => (string)$job->judul,
                'gdrive_original_url' => 'https://drive.google.com/file/d/' . $uploaded['id'] . '/view?usp=sharing',
                'gdrive_file_id' => $uploaded['id'],
                'target_wilayah' => $job->target_wilayah ?: null,
                'target_kategori' => $job->target_kategori ?: null,
                'target_dealer_id' => $job->target_dealer_id ?: null,
                'target_device_id' => $job->target_device_id ?: null,
                'urutan' => (int)$job->urutan,
                'is_active' => true,
            ]);
            if ($playlist->hasErrors() || !$playlists->save($playlist)) {
                throw new RuntimeException('Gagal menyimpan playlist: ' . json_encode($playlist->getErrors(), JSON_UNESCAPED_UNICODE));
            }

            $set([
                'status' => VideoJob::STATUS_DONE,
                'progress' => 100,
                'message' => 'Selesai. Video berhasil diunggah ke Google Drive dan ditambahkan ke playlist.',
                'result_file_id' => $uploaded['id'],
                'result_url' => $uploaded['url'],
                'playlist_id' => (int)$playlist->id,
                'finished_at' => DateTime::now(),
            ]);

            return true;
        } catch (Throwable $e) {
            $message = trim($e->getMessage()) !== '' ? $e->getMessage() : get_class($e);
            $set([
                'status' => VideoJob::STATUS_FAILED,
                'progress' => $progress,
                'message' => mb_substr('Gagal: ' . $message, 0, 2000),
                'finished_at' => DateTime::now(),
            ]);
            error_log('[video:process] job#' . $jobId . ' failed: ' . $message);

            return false;
        } finally {
            foreach (array_unique(array_filter([$uploadedPath, $inputPath, $outputPath])) as $path) {
                if (is_file($path)) {
                    @unlink($path);
                }
            }
        }
    }

    private function ensureFfmpeg(): string
    {
        $candidates = ['/usr/bin/ffmpeg', '/usr/local/bin/ffmpeg', '/bin/ffmpeg'];
        foreach ($candidates as $bin) {
            if (is_executable($bin)) {
                return $bin;
            }
        }
        $found = trim((string)@shell_exec('command -v ffmpeg 2>/dev/null'));
        if ($found !== '' && is_executable($found)) {
            return $found;
        }
        throw new RuntimeException('FFmpeg tidak ditemukan di server. Install dengan: sudo apt install -y ffmpeg');
    }

    /**
     * @param callable(array,bool=):void $throttle
     */
    private function compress(string $inputPath, string $outputPath, int $jobId, callable $throttle): void
    {
        $ffmpeg = $this->ensureFfmpeg();
        $cmd = escapeshellarg($ffmpeg) . ' -y -i ' . escapeshellarg($inputPath)
            . ' -vcodec libx264 -crf 24 -preset veryfast -vf ' . escapeshellarg("scale='min(1920,iw)':-2")
            . ' -movflags +faststart -acodec aac -b:a 128k '
            . escapeshellarg($outputPath) . ' 2>&1';

        $descriptors = [
            1 => ['pipe', 'w'],
        ];
        $proc = proc_open($cmd, $descriptors, $pipes);
        if (!is_resource($proc)) {
            throw new RuntimeException('Gagal menjalankan FFmpeg.');
        }

        stream_set_blocking($pipes[1], false);
        $duration = 0.0;
        $buffer = '';
        $logTail = '';
        $exitCode = -1;
        $lastParse = microtime(true);

        while (true) {
            $status = proc_get_status($proc);
            $chunk = stream_get_contents($pipes[1]);
            if ($chunk !== false && $chunk !== '') {
                $buffer .= $chunk;
                $logTail = substr($logTail . $chunk, -4000);
                if (strlen($buffer) > 16384) {
                    $buffer = substr($buffer, -8192);
                }
            }

            if (microtime(true) - $lastParse >= 1.0) {
                $lastParse = microtime(true);
                if ($duration <= 0.0 && preg_match('/Duration:\s*(\d+):(\d+):(\d+(?:\.\d+)?)/', $buffer, $m)) {
                    $duration = ((int)$m[1] * 3600) + ((int)$m[2] * 60) + (float)$m[3];
                }
                if ($duration > 0.0 && preg_match_all('/time=(\d+):(\d+):(\d+(?:\.\d+)?)/', $buffer, $matches, PREG_SET_ORDER)) {
                    $last = end($matches);
                    $seconds = ((int)$last[1] * 3600) + ((int)$last[2] * 60) + (float)$last[3];
                    $pct = max(0, min(100, (int)floor($seconds * 100 / $duration)));
                    $throttle([
                        'status' => VideoJob::STATUS_COMPRESSING,
                        'progress' => max(30, min(80, 30 + (int)round($pct * 0.5))),
                        'message' => 'Mengompres video dengan FFmpeg... ' . $pct . '%',
                    ], false);
                }
            }

            if (!$status['running']) {
                $exitCode = (int)$status['exitcode'];
                $rest = stream_get_contents($pipes[1]);
                if ($rest !== false && $rest !== '') {
                    $logTail .= $rest;
                }
                break;
            }
            usleep(200000);
        }

        fclose($pipes[1]);
        proc_close($proc);

        if ($exitCode !== 0) {
            $clean = trim(preg_replace('/\s+/', ' ', strip_tags($logTail)) ?? '');
            throw new RuntimeException('FFmpeg gagal (exit ' . $exitCode . '): ' . mb_substr($clean, -500));
        }
        if (!is_file($outputPath) || filesize($outputPath) <= 0) {
            throw new RuntimeException('FFmpeg selesai tetapi file hasil kompresi tidak ditemukan/kosong.');
        }

        $throttle([
            'status' => VideoJob::STATUS_COMPRESSING,
            'progress' => 80,
            'message' => 'Kompresi selesai (' . number_format((int)filesize($outputPath) / 1048576, 1) . ' MB).',
        ], true);
    }

    private function buildFileName(string $judul): string
    {
        $base = trim(preg_replace('/[\\\\\/:*?"<>|]+/', '-', $judul) ?? 'video');
        $base = trim($base, " .-");
        if ($base === '') {
            $base = 'video';
        }
        if (!str_ends_with(strtolower($base), '.mp4')) {
            $base .= '.mp4';
        }

        return mb_substr($base, 0, 150);
    }
}
