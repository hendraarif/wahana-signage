<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\Dealer;
use App\Model\Entity\Playlist as PlaylistEntity;
use ArrayObject;
use Cake\Datasource\EntityInterface;
use Cake\Event\EventInterface;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * @method \App\Model\Entity\Playlist newEntity(array $data, array $options = [])
 * @method \App\Model\Entity\Playlist newEmptyEntity()
 * @method \App\Model\Entity\Playlist get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\Playlist patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 */
class PlaylistsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('playlists');
        $this->setDisplayField('judul');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Dealers', [
            'foreignKey' => 'target_dealer_id',
            'joinType' => 'LEFT',
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->scalar('judul')
            ->requirePresence('judul', 'create')
            ->notEmptyString('judul')
            ->maxLength('judul', 150)
            ->scalar('gdrive_original_url')
            ->requirePresence('gdrive_original_url', 'create')
            ->notEmptyString('gdrive_original_url')
            ->maxLength('gdrive_original_url', 500)
            ->allowEmptyString('target_wilayah')
            ->maxLength('target_wilayah', 100)
            ->allowEmptyString('target_kategori')
            ->maxLength('target_kategori', 50)
            ->allowEmptyString('target_dealer_id')
            ->integer('urutan')
            ->boolean('is_active');

        return $validator;
    }

    /**
     * Normalize targets and extract the Google Drive file ID before persisting.
     */
    public function beforeSave(EventInterface $event, EntityInterface $entity, ArrayObject $options): void
    {
        foreach (['target_wilayah', 'target_kategori', 'target_dealer_id'] as $field) {
            $value = $entity->get($field);
            if ($value === '' || $value === null) {
                $entity->set($field, null);
            } elseif ($field === 'target_dealer_id') {
                $entity->set($field, (int)$value);
            } else {
                $entity->set($field, trim((string)$value));
            }
        }
        if ($entity->get('urutan') === null || $entity->get('urutan') === '') {
            $entity->set('urutan', 0);
        }
        if ($entity->get('is_active') === null) {
            $entity->set('is_active', true);
        }
        $fileId = PlaylistEntity::extractFileId((string)$entity->get('gdrive_original_url'));
        if ($fileId !== null) {
            $entity->set('gdrive_file_id', $fileId);
        }
    }

    /**
     * Active playlists applicable to a dealer.
     * A null/empty target means "all"; multiple targets are AND-ed.
     */
    public function findActiveForDealer(SelectQuery $query, array $options): SelectQuery
    {
        /** @var \App\Model\Entity\Dealer $dealer */
        $dealer = $options['dealer'];

        return $query
            ->where(['Playlists.is_active' => true])
            ->where([
                'OR' => [
                    ['Playlists.target_dealer_id IS' => null],
                    ['Playlists.target_dealer_id' => $dealer->id],
                ],
            ])
            ->where([
                'OR' => [
                    ['Playlists.target_wilayah IS' => null],
                    ['Playlists.target_wilayah' => ''],
                    ['Playlists.target_wilayah' => (string)$dealer->nama_wilayah],
                ],
            ])
            ->where([
                'OR' => [
                    ['Playlists.target_kategori IS' => null],
                    ['Playlists.target_kategori' => ''],
                    ['Playlists.target_kategori' => (string)$dealer->kategori_jaringan],
                ],
            ])
            ->orderBy(['Playlists.urutan' => 'ASC', 'Playlists.id' => 'ASC']);
    }
}
