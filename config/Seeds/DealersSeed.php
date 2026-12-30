<?php
declare(strict_types=1);

use Cake\Core\Configure;
use Cake\Datasource\FactoryLocator;
use Migrations\BaseSeed;

class DealersSeed extends BaseSeed
{
    public function run(): void
    {
        $dealers = FactoryLocator::get('Table')->get('Dealers');
        $csvPath = Configure::read('App.paths.seed') ?? CONFIG . 'seed' . DS . 'dealers.csv';
        if (!is_file($csvPath)) {
            $example = CONFIG . 'seed' . DS . 'dealers.example.csv';
            if (!is_file($example)) {
                throw new RuntimeException('Cannot open dealer CSV: ' . $csvPath);
            }
            if ($this->io) {
                $this->io->warning('config/seed/dealers.csv tidak ditemukan, memakai dealers.example.csv (data contoh). Salin data dealer asli ke config/seed/dealers.csv untuk produksi.');
            }
            $csvPath = $example;
        }
        $handle = fopen($csvPath, 'r');
        if ($handle === false) {
            throw new RuntimeException('Cannot open dealer CSV: ' . $csvPath);
        }

        $header = fgetcsv($handle, 0, ',', '"', '\\');
        $created = 0;
        $skipped = 0;
        while (($row = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
            if (count($row) !== count($header)) {
                continue;
            }
            $data = array_combine($header, array_map('trim', $row));
            $kode = $data['kode_dealer_ahm'];
            if ($kode === '' || $dealers->exists(['kode_dealer_ahm' => $kode])) {
                $skipped++;
                continue;
            }
            $entity = $dealers->newEntity([
                'no_urut' => (int)$data['no_urut'],
                'nama_wilayah' => $data['nama_wilayah'],
                'nama_dealer' => $data['nama_dealer'],
                'kode_dealer_ahm' => $kode,
                'kode_dealer_wms' => $data['kode_dealer_wms'],
                'jenis' => $data['jenis'],
                'kategori_jaringan' => $data['kategori_jaringan'],
                'tipe_tv' => $data['tipe_tv'],
                'os_type' => in_array($data['os_type'], ['vidaa_web', 'android_tv', 'legacy_tv'], true) ? $data['os_type'] : 'vidaa_web',
                'orientasi_layar' => 0,
                'api_token' => $dealers->generateToken(),
                'status_player' => 'offline',
            ]);
            if ($dealers->save($entity)) {
                $created++;
            }
        }
        fclose($handle);

        if ($this->io) {
            $this->io->out(sprintf('Dealers seeded: %d created, %d skipped (already exist).', $created, $skipped));
        }
    }
}
