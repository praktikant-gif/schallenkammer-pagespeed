<?php

namespace CleverReach\CleverReachIntegration\Repository;

use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Interfaces\ArchivedQueueItemRepository as BaseArchivedQueueItemRepository;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\QueueItem;
use CleverReach\CleverReachIntegration\Model\ResourceModel\ArchiveEntity;
use Exception;

/**
 * Class ArchivedQueueItemRepository
 *
 * @package CleverReach\CleverReachIntegration\Repository
 */
class ArchivedQueueItemRepository extends QueueItemRepository implements BaseArchivedQueueItemRepository
{
    /**
     * Fully qualified name of this class.
     */
    public const THIS_CLASS_NAME = __CLASS__;

    /**
     * Number of indexes in cleverreach_archived_entity table.
     */
    public const NUMBER_OF_INDEXES = 10;

    /**
     * Name of the table in database.
     */
    public const TABLE_NAME = 'cleverreach_archived_entity';

    /**
     * @var string
     */
    protected $entityClass;

    /**
     * @var ArchiveEntity
     */
    protected $resourceEntity;

    /**
     * Returns resource entity.
     *
     * @return string Resource entity class name.
     */
    protected function getResourceEntity(): string
    {
        return ArchiveEntity::class;
    }

    /**
     * Archives given queue item.
     *
     * @param QueueItem $queueItem
     * @param mixed[] $additionalWhere
     *
     * @return void
     *
     * @throws Exception
     */
    public function archiveQueueItem(QueueItem $queueItem, array $additionalWhere = [])
    {
        $this->save($queueItem);
    }
}
