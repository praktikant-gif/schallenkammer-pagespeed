<?php

namespace CleverReach\CleverReachIntegration\Repository;

use CleverReach\CleverReachIntegration\Model\ResourceModel\AutomationEntity;

/**
 * Class AutomationRepository
 *
 * @package CleverReach\CleverReachIntegration\Repository
 */
class AutomationRepository extends BaseRepository
{
    /**
     * Fully qualified name of this class.
     */
    public const THIS_CLASS_NAME = __CLASS__;

    /**
     * Number of indexes in CleverReach automation table.
     */
    public const NUMBER_OF_INDEXES = 10;

    /**
     * Name of the base entity table in database.
     */
    public const TABLE_NAME = 'cleverreach_automation';

    /**
     * @var string
     */
    protected $entityClass;

    /**
     * @var AutomationEntity
     */
    protected $resourceEntity;

    /**
     * Returns resource entity.
     *
     * @return string Resource entity class name.
     */
    protected function getResourceEntity(): string
    {
        return AutomationEntity::class;
    }
}
