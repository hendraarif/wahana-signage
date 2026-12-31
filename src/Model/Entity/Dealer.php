<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * @property int $id
 * @property int|null $no_urut
 * @property string $nama_wilayah
 * @property string $nama_dealer
 * @property string $kode_dealer_ahm
 * @property string|null $kode_dealer_wms
 * @property string|null $jenis
 * @property string|null $kategori_jaringan
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime $modified
 * @property \App\Model\Entity\DealerDevice[] $dealer_devices
 */
class Dealer extends Entity
{
    protected array $_accessible = [
        '*' => true,
    ];
}
