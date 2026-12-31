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
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('dealers');
        $this->setDisplayField('nama_dealer');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->hasMany('DealerDevices', [
            'foreignKey' => 'dealer_id',
        ]);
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
            ->maxLength('kategori_jaringan', 50);

        return $validator;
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
