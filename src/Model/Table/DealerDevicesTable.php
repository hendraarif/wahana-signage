<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\DealerDevice;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * @method \App\Model\Entity\DealerDevice newEntity(array $data, array $options = [])
 * @method \App\Model\Entity\DealerDevice newEmptyEntity()
 * @method \App\Model\Entity\DealerDevice get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 */
class DealerDevicesTable extends Table
{
    public const OS_TYPES = ['vidaa_web', 'android_tv', 'legacy_tv'];
    public const ORIENTATIONS = [0, 90, 270];
    public const HEARTBEAT_THRESHOLD_SECONDS = 120;

    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('dealer_devices');
        $this->setDisplayField('nama_layar');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Dealers', [
            'foreignKey' => 'dealer_id',
            'joinType' => 'INNER',
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->integer('dealer_id')
            ->requirePresence('dealer_id', 'create')
            ->notEmptyString('nama_layar')
            ->maxLength('nama_layar', 100)
            ->scalar('kode_perangkat')
            ->requirePresence('kode_perangkat', 'create')
            ->notEmptyString('kode_perangkat')
            ->maxLength('kode_perangkat', 40)
            ->scalar('tipe_tv')
            ->maxLength('tipe_tv', 150)
            ->inList('os_type', self::OS_TYPES)
            ->inList('orientasi_layar', self::ORIENTATIONS);

        return $validator;
    }

    public function generateToken(): string
    {
        do {
            $token = bin2hex(random_bytes(16));
        } while ($this->exists(['api_token' => $token]));

        return $token;
    }

    public function generateKodePerangkat(int $dealerId, string $kodeDealer = ''): string
    {
        $prefix = trim($kodeDealer) !== '' ? trim($kodeDealer) : 'TV';
        $existing = $this->find()
            ->select(['kode_perangkat'])
            ->where(['dealer_id' => $dealerId])
            ->all()
            ->extract('kode_perangkat')
            ->toList();
        $max = 0;
        $pattern = '/^' . preg_quote($prefix, '/') . '-(\d+)$/';
        foreach ($existing as $kode) {
            if (preg_match($pattern, (string)$kode, $matches)) {
                $max = max($max, (int)$matches[1]);
            }
        }
        $next = $max + 1;
        do {
            $candidate = sprintf('%s-%02d', $prefix, $next);
            $next++;
        } while ($this->exists(['kode_perangkat' => $candidate]));

        return $candidate;
    }

    public function findByToken(string $token): ?DealerDevice
    {
        $token = trim($token);
        if ($token === '') {
            return null;
        }

        return $this->find()
            ->contain(['Dealers'])
            ->where(['DealerDevices.api_token' => $token])
            ->first();
    }

    public function findByKodePerangkat(string $kode): ?DealerDevice
    {
        $kode = trim($kode);
        if ($kode === '') {
            return null;
        }

        return $this->find()
            ->contain(['Dealers'])
            ->where(['DealerDevices.kode_perangkat' => $kode])
            ->first();
    }

    public function findForDashboard(SelectQuery $query): SelectQuery
    {
        return $query
            ->contain(['Dealers'])
            ->orderBy(['DealerDevices.dealer_id' => 'ASC', 'DealerDevices.id' => 'ASC']);
    }
}
