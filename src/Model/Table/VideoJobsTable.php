<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\VideoJob;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * @method \App\Model\Entity\VideoJob newEntity(array $data, array $options = [])
 * @method \App\Model\Entity\VideoJob newEmptyEntity()
 * @method \App\Model\Entity\VideoJob get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\VideoJob patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 */
class VideoJobsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('video_jobs');
        $this->setDisplayField('judul');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Dealers', [
            'foreignKey' => 'target_dealer_id',
            'joinType' => 'LEFT',
        ]);
        $this->belongsTo('TargetDevices', [
            'className' => 'DealerDevices',
            'foreignKey' => 'target_device_id',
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
            ->inList('source_type', ['gdrive', 'upload'])
            ->integer('urutan')
            ->inList('status', [
                VideoJob::STATUS_QUEUED,
                VideoJob::STATUS_DOWNLOADING,
                VideoJob::STATUS_COMPRESSING,
                VideoJob::STATUS_UPLOADING,
                VideoJob::STATUS_DONE,
                VideoJob::STATUS_FAILED,
            ]);

        return $validator;
    }

    /**
     * Update kolom job tanpa melempar exception agar proses background tetap berjalan.
     */
    public function updateJob(int $id, array $fields): void
    {
        try {
            $job = $this->get($id);
            $this->patchEntity($job, $fields, ['fields' => array_keys($fields)]);
            $this->save($job);
        } catch (\Throwable $e) {
            // Abaikan kegagalan update status; error utama tetap tercatat di log proses.
        }
    }

    public function findActive(\Cake\ORM\Query\SelectQuery $query): \Cake\ORM\Query\SelectQuery
    {
        return $query->where(['VideoJobs.status IN' => VideoJob::ACTIVE_STATUSES]);
    }
}
