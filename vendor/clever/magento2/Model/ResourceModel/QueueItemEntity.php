<?php

namespace CleverReach\CleverReachIntegration\Model\ResourceModel;

use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\QueryFilter\Operators;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\QueryFilter\QueryFilter;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\Exceptions\QueueItemSaveException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\QueueItem;
use Exception;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Exception\LocalizedException;

/**
 * Class QueueItemEntity
 *
 * @package CleverReach\CleverReachIntegration\Model\ResourceModel
 */
class QueueItemEntity extends BaseEntity
{
    public const QUEUE_NAME_INDEX = 'index_3';
    public const QUEUE_STATUS_INDEX = 'index_1';

    /**
     * Provides list of oldest queued queue items.
     *
     * @param int $limit
     *
     * @return mixed[]
     *
     * @throws LocalizedException
     */
    public function findOldestQueuedItems(int $limit = 10): array
    {
        $runningQueueNames = $this->getRunningQueueNames();
        $ids = $this->getIdsForExecution($runningQueueNames, $limit);

        if (empty($ids)) {
            return [];
        }

        return $this->getQueuedItems($ids);
    }

    /**
     * Creates or updates given queue item. If queue item id is not set, new queue item will be created otherwise
     * update will be performed.
     *
     * @param QueueItem $queueItem Item to save
     * @param mixed[] $additionalWhere List of key/value pairs that must be satisfied upon saving queue item. Key is
     *  queue item property and value is condition value for that property. Example for MySql storage:
     *  $storage->save($queueItem, array('status' => 'queued')) should produce query
     *  UPDATE queue_storage_table SET .... WHERE .... AND status => 'queued'
     *
     * @return int Id of saved queue item
     *
     * @throws QueueItemSaveException if queue item could not be saved
     */
    public function saveWithCondition(QueueItem $queueItem, array $additionalWhere = []): ?int
    {
        $savedItemId = null;

        try {
            $itemId = $queueItem->getId();
            if ($itemId === null || $itemId <= 0) {
                $savedItemId = $this->saveEntity($queueItem);
            } else {
                $this->updateQueueItem($queueItem, $additionalWhere);
            }
        } catch (Exception $e) {
            throw new QueueItemSaveException('Failed to save queue item.', 0, $e);
        }

        return $savedItemId ?: $itemId;
    }

    /**
     * @param QueueItem $queueItem
     *
     * @return bool
     *
     * @throws LocalizedException
     */
    public function forceFail(QueueItem $queueItem): bool
    {
        /** @var AdapterInterface $connection */
        $connection = $this->getConnection();

        $select = $connection->select()
            ->from($this->getMainTable())
            ->where('id = ?', $queueItem->getId());

        $entity = $connection->fetchRow($select);
        $result = false;

        if ($entity) {
            $data = $this->transformForceFailedItem($queueItem);
            $whereCondition = ['id=?' => (int)$queueItem->getId()];
            $connection->update($this->getMainTable(), $data, $whereCondition);

            $result = true;
        }

        return $result;
    }

    /**
     * @param QueueItem $queueItem
     *
     * @return mixed[]
     */
    private function transformForceFailedItem(QueueItem $queueItem): array
    {
        $data['type'] = $queueItem->getConfig()->getType();
        $data['index_1'] = $queueItem->getStatus();
        $data['index_3'] = $queueItem->getQueueName();
        $data['index_4'] = $queueItem->getContext();
        $data['index_5'] = $queueItem->getQueueTimestamp();
        $data['index_6'] = $queueItem->getLastExecutionProgress();
        $data['index_7'] = $queueItem->getLastUpdateTimestamp();
        $data['index_8'] = $queueItem->getPriority();

        $entityValues = $queueItem->toArray();

        if ('Form' === $data['type']) {
            $entityValues['content'] = htmlentities($entityValues['content']);
        }

        $data['data'] = json_encode($entityValues);

        if (!$data['data']) {
            $data['data'] = '';
        }

        return $data;
    }

    /**
     * Returns list of running queue names.
     *
     * @return mixed[]
     *
     * @throws LocalizedException
     */
    private function getRunningQueueNames(): array
    {
        $query = 'SELECT DISTINCT(' . self::QUEUE_NAME_INDEX . ') as queueName ' .
            'FROM ' . $this->getMainTable() . ' ' .
            "WHERE type='QueueItem' " .
            'AND ' . self::QUEUE_STATUS_INDEX . "='" . QueueItem::IN_PROGRESS . "'";

        /** @var AdapterInterface $connection */
        $connection = $this->getConnection();
        $records = $connection->fetchAll($query);

        return is_array($records) ? array_column($records, 'queueName') : [];
    }

    /**
     * Provides ids of queue items that can be executed.
     *
     * @param mixed[] $runningQueueNames
     * @param int $limit
     *
     * @return mixed[]
     *
     * @throws LocalizedException
     */
    private function getIdsForExecution(array $runningQueueNames, int $limit): array
    {
        $query = 'SELECT min(id) as id ' .
            'FROM ' . $this->getMainTable() . ' ' .
            "WHERE type='QueueItem' " .
            'AND ' . self::QUEUE_STATUS_INDEX . "='" . QueueItem::QUEUED . "' ";

        if (!empty($runningQueueNames)) {
            $strings = array_map(static function ($name) {
                return "'$name'";
            }, $runningQueueNames);
            $query .= "AND " . self::QUEUE_NAME_INDEX . " NOT IN (" . implode(', ', $strings) . ") ";
        }
        /** @var AdapterInterface $connection */
        $connection = $this->getConnection();
        $query .= 'GROUP BY ' . self::QUEUE_NAME_INDEX;

        $result = $connection->fetchAll($query);
        $result = is_array($result) ? $result : [];
        $result = array_column($result, 'id');
        sort($result);

        return array_slice($result, 0, $limit);
    }

    /**
     * Provides queue queue items.
     *
     * @param mixed[] $ids
     *
     * @return mixed[]
     *
     * @throws LocalizedException
     */
    private function getQueuedItems(array $ids): array
    {
        $query = 'SELECT id, data ' .
            'FROM ' . $this->getMainTable() . ' ' .
            'WHERE id IN (' . implode(', ', $ids) . ') ';
        /** @var AdapterInterface $connection */
        $connection = $this->getConnection();
        $records = $connection->fetchAll($query);

        return is_array($records) ? $records : [];
    }

    /**
     * Updates queue item.
     *
     * @param QueueItem $queueItem Queue item entity.
     * @param mixed[] $additionalWhere Array of additional where conditions.
     *
     * @throws QueueItemSaveException
     * @throws LocalizedException
     * @throws QueryFilterInvalidParamException
     */
    private function updateQueueItem(QueueItem $queueItem, array $additionalWhere): void
    {
        $filter = new QueryFilter();
        $filter->where('id', Operators::EQUALS, $queueItem->getId());

        foreach ($additionalWhere as $name => $value) {
            if ($value === null) {
                $filter->where($name, Operators::NULL);
            } else {
                $filter->where($name, Operators::EQUALS, $value);
            }
        }

        $filter->setLimit(1);
        $results = $this->selectEntities($filter, new QueueItem());
        if (empty($results)) {
            throw new QueueItemSaveException("Can not update queue item with id {$queueItem->getId()}.");
        }

        $this->updateEntity($queueItem);
    }
}
