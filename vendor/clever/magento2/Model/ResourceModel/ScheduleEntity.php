<?php

namespace CleverReach\CleverReachIntegration\Model\ResourceModel;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Scheduler\Exceptions\ScheduleSaveException;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Scheduler\Models\Schedule;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\QueryFilter\Operators;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\QueryFilter\QueryFilter;
use Exception;
use Magento\Framework\Exception\LocalizedException;

/**
 * Class ScheduleEntity
 *
 * @package CleverReach\CleverReachIntegration\Model\ResourceModel
 */
class ScheduleEntity extends BaseEntity
{
    /**
     * Creates or updates given schedule. If schedule id is not set, new schedule will be created otherwise
     * update will be performed.
     *
     * @param Schedule $schedule to save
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
        $savedItemId = null;

        try {
            $itemId = $schedule->getId();
            if ($itemId === null || $itemId <= 0) {
                $savedItemId = $this->saveEntity($schedule);
            } else {
                $this->updateSchedule($schedule, $additionalWhere);
            }
        } catch (Exception $e) {
            throw new ScheduleSaveException('Failed to save schedule.', 0, $e);
        }

        return $savedItemId ?: $itemId;
    }

    /**
     * Updates Schedule.
     *
     * @param Schedule $schedule Queue item entity.
     * @param mixed[] $additionalWhere Array of additional where conditions.
     *
     * @throws QueryFilterInvalidParamException
     * @throws LocalizedException
     * @throws ScheduleSaveException
     */
    private function updateSchedule(Schedule $schedule, array $additionalWhere): void
    {
        $filter = new QueryFilter();
        $filter->where('id', Operators::EQUALS, $schedule->getId());

        foreach ($additionalWhere as $name => $value) {
            if ($value === null) {
                $filter->where($name, Operators::NULL);
            } else {
                $filter->where($name, Operators::EQUALS, $value);
            }
        }

        $filter->setLimit(1);
        $results = $this->selectEntities($filter, new Schedule());
        if (empty($results)) {
            throw new ScheduleSaveException("Can not update schedule with id {$schedule->getId()}.");
        }

        $this->updateEntity($schedule);
    }
}
