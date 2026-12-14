<?php

namespace CleverReach\CleverReachIntegration\Repository;

use CleverReach\CleverReachIntegration\Model\ResourceModel\DataResourcesEntity;

/**
 * Class BaseRepository
 *
 * @package CleverReach\CleverReachIntegration\Repository
 */
class DataResourcesRepository extends BaseRepository
{
    /**
     * Fully qualified name of this class.
     */
    public const THIS_CLASS_NAME = __CLASS__;

    /**
     * Name of the data resources entity table in database.
     */
    public const TABLE_NAME = 'cleverreach_data_resources_entity';

    /**
     * @var DataResourcesEntity
     */
    protected $resourceEntity;

    /**
     * Returns resource entity.
     *
     * @return string Resource entity class name.
     */
    protected function getResourceEntity(): string
    {
        return DataResourcesEntity::class;
    }
}
