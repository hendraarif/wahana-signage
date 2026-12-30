<?php
declare(strict_types=1);

namespace App\Command;

use App\Service\VideoProcessor;
use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOptionParser;

/**
 * Proses job video di background:
 * bin/cake.php video:process <job_id>
 */
class ProcessVideoCommand extends Command
{
    public static function getDescription(): string
    {
        return 'Download, kompres FFmpeg, upload ke Google Drive, dan simpan playlist untuk satu video job.';
    }

    public static function defaultName(): string
    {
        return 'video:process';
    }

    protected function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        $parser->addArgument('job_id', [
            'help' => 'ID job pada tabel video_jobs',
            'required' => true,
        ]);

        return $parser;
    }

    public function execute(Arguments $args, ConsoleIo $io): ?int
    {
        @ini_set('memory_limit', '1024M');
        @set_time_limit(0);

        $jobId = (int)$args->getArgument('job_id');
        if ($jobId <= 0) {
            $io->err('job_id tidak valid.');

            return static::CODE_ERROR;
        }

        try {
            $processor = new VideoProcessor();
            $ok = $processor->process($jobId);
            if ($ok) {
                $io->out('Job #' . $jobId . ' selesai.');

                return static::CODE_SUCCESS;
            }
            $io->err('Job #' . $jobId . ' gagal. Lihat kolom message pada tabel video_jobs.');

            return static::CODE_ERROR;
        } catch (\Throwable $e) {
            $io->err('Job #' . $jobId . ' error: ' . $e->getMessage());

            return static::CODE_ERROR;
        }
    }
}
