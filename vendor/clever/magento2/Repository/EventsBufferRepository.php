<?php

namespace CleverReach\CleverReachIntegration\Repository;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\EventsBuffering\Repositories\EventsBufferEntityRepository;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\QueryFilter\QueryFilter;
use CleverReach\CleverReachIntegration\Model\ResourceModel\EventsBufferEntity;
use Magento\Framework\Exception\LocalizedException;

/**
 * Class EventsBufferRepository
 *
 * @package CleverReach\CleverReachIntegration\Repository
 */
class EventsBufferRepository extends BaseRepository implements EventsBufferEntityRepository
{
    /**
     * Fully qualified name of this class.
     */
    public const THIS_CLASS_NAME = __CLASS__;

    /**
     * Name of the data resources entity table in database.
     */
    public const TABLE_NAME = 'cleverreach_events_buffer_entity';

    /**
     * @var EventsBufferEntity
     */
    protected $resourceEntity;

    /**
     * @param QueryFilter|null $queryFilter
     *
     * @return void
     *
     * @throws QueryFilterInvalidParamException
     * @throws LocalizedException
     */
    public function deleteWhere(QueryFilter $queryFilter = null)
    {
        $this->resourceEntity->deleteWhere($queryFilter, new $this->entityClass());
    }
}
