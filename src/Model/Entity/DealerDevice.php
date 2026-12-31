<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * @property int $id
 * @property int $dealer_id
 * @property string $nama_layar
 * @property string $kode_perangkat
 * @property string $api_token
 * @property string|null $tipe_tv
 * @property string $os_type
 * @property int $orientasi_layar
 * @property \Cake\I18n\DateTime|null $last_heartbeat
 * @property string|null $current_video
 * @property string $status_player
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime $modified
 * @property \App\Model\Entity\Dealer $dealer
 */
class DealerDevice extends Entity
{
    protected array $_accessible = [
        '*' => true,
    ];
}
