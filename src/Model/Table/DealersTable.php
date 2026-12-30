<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Query\SelectQuery;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * @method \App\Model\Entity\Dealer newEntity(array $data, array $options = [])
 * @method \App\Model\Entity\Dealer get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\Dealer patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 */
class DealersTable extends Table
{
    public const OS_TYPES = ['vidaa_web', 'android_tv', 'legacy_tv'];
    public const ORIENTATIONS = [0, 90, 270];
    public const HEARTBEAT_THRESHOLD_SECONDS = 120;

    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('dealers');
        $this->setDisplayField('nama_dealer');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->scalar('nama_dealer')
            ->requirePresence('nama_dealer', 'update')
            ->notEmptyString('nama_dealer')
            ->maxLength('nama_dealer', 150)
            ->scalar('nama_wilayah')
            ->maxLength('nama_wilayah', 100)
            ->scalar('kategori_jaringan')
            ->maxLength('kategori_jaringan', 50)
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

    public function findByToken(string $token): ?\App\Model\Entity\Dealer
    {
        $token = trim($token);
        if ($token === '') {
            return null;
        }

        return $this->find()->where(['api_token' => $token])->first();
    }

    public function findByKode(string $kode): ?\App\Model\Entity\Dealer
    {
        $kode = trim($kode);
        if ($kode === '') {
            return null;
        }
        $dealer = $this->find()->where(['kode_dealer_ahm' => $kode])->first();
        if (!$dealer && ctype_digit($kode)) {
            $dealer = $this->find()->where(['kode_dealer_ahm' => str_pad($kode, 5, '0', STR_PAD_LEFT)])->first();
        }

        return $dealer;
    }

    public function findForDashboard(SelectQuery $query): SelectQuery
    {
        return $query->orderBy(['Dealers.no_urut' => 'ASC', 'Dealers.id' => 'ASC']);
    }
}
