<?php

namespace CleverReach\CleverReachIntegration\Repository;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Scheduler\Exceptions\ScheduleSaveException;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Scheduler\Interfaces\ScheduleRepositoryInterface;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Scheduler\Models\Schedule;
use CleverReach\CleverReachIntegration\Model\ResourceModel\ScheduleEntity;

/**
 * Class ScheduleRepository
 *
 * @package CleverReach\CleverReachIntegration\Repository
 */
class ScheduleRepository extends BaseRepository implements ScheduleRepositoryInterface
{
    /**
     * Fully qualified name of this class.
     */
    public const THIS_CLASS_NAME = __CLASS__;

    /**
     * Creates or updates given schedule. If schedule id is not set, new schedule will be created otherwise
     * update will be performed.
     *
     * @param Schedule $schedule Schedule to save
     * @param mixed[] $additionalWhere List of key/value pairs that must be satisfied upon saving schedule. Key is
     *  schedule property and value is condition value for that property. Example for MySql storage:
     *  $storage->save($schedule, array('lastUpdateTimestamp' => 123456798)) should produce query
     *  UPDATE schedule_storage_table SET .... WHERE .... AND lastUpdateTimestamp = 123456798
     *
     * @return int Id of saved queue item
     *
     * @throws ScheduleSaveException
     */
    public function saveWithCondition(Schedule $schedule, array $additionalWhere = []): int
    {
        /** @var ScheduleEntity $entity */
        $entity = $this->resourceEntity;

        return $entity->saveWithCondition($schedule, $additionalWhere);
    }

    /**
     * Returns resource entity.
     *
     * @return string Resource entity class name.
     */
    protected function getResourceEntity(): string
    {
        return ScheduleEntity::class;
    }
}
