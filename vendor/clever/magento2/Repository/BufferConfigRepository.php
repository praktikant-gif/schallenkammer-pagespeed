<?php

namespace CleverReach\CleverReachIntegration\Repository;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\EventsBuffering\Entities\BufferConfiguration;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\EventsBuffering\Repositories\BufferConfigurationRepositoryInterface;
use CleverReach\CleverReachIntegration\Model\ResourceModel\BufferConfigEntity;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\Exception\LocalizedException;

/**
 * Class BufferConfigRepository
 *
 * @package CleverReach\CleverReachIntegration\Repository
 */
class BufferConfigRepository implements BufferConfigurationRepositoryInterface
{
    /**
     * Fully qualified name of this class.
     */
    public const THIS_CLASS_NAME = __CLASS__;

    /**
     * Name of the data resources entity table in database.
     */
    public const TABLE_NAME = 'cleverreach_buffer_config_entity';

    /**
     * @var BufferConfigEntity
     */
    protected $resourceEntity;

    public function __construct()
    {
        $this->resourceEntity = ObjectManager::getInstance()->create($this->getResourceEntity());
        $this->resourceEntity->setTableName(static::TABLE_NAME);
    }

    /**
     * @inheritDoc
     *
     * @throws LocalizedException
     */
    public function createConfiguration(BufferConfiguration $bufferConfiguration): void
    {
        $this->resourceEntity->createConfiguration($bufferConfiguration);
    }

    /**
     * @inheritDoc
     *
     * @throws LocalizedException
     */
    public function getConfiguration($context): ?BufferConfiguration
    {
        return $this->resourceEntity->getConfiguration($context);
    }

    /**
     * @inheritDoc
     *
     * @throws LocalizedException
     */
    public function getFilteredConfigurations($fromTimestamp, $hasEvents): array
    {
        return $this->resourceEntity->getFilteredConfigurations($fromTimestamp, $hasEvents);
    }

    /**
     * @inheritDoc
     *
     * @throws LocalizedException
     */
    public function updateHasEvents($context, $hasEvents)
    {
        $this->resourceEntity->updateHasEvents($context, $hasEvents);
    }

    /**
     * @inheritDoc
     *
     * @throws LocalizedException
     */
    public function updateNextRun($context, $nextRun)
    {
        $this->resourceEntity->updateNextRun($context, $nextRun);
    }

    /**
     * @inheritDoc
     *
     * @throws LocalizedException
     */
    public function saveInterval($context, $intervalType, $interval, $nextRun)
    {
        $this->resourceEntity->saveInterval($context, $intervalType, $interval, $nextRun);
    }

    /**
     * Returns resource entity.
     *
     * @return string Resource entity class name.
     */
    protected function getResourceEntity(): string
    {
        return BufferConfigEntity::class;
    }
}
