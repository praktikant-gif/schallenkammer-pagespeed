<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\SyncSettings\Listeners;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\SyncSettings\Entities\EnabledServicesChangeLog;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\SyncSettings\Events\EnabledServicesSetEvent;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Configuration\ConfigurationManager;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Data\Transformer;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\RepositoryRegistry;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Utility\TimeProvider;

class EnabledSyncServicesChangeRecorder
{
    const CLASS_NAME = __CLASS__;

    /**
     * Saves current services in change log.
     *
     * @param \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\SyncSettings\Events\EnabledServicesSetEvent $event
     *
     * @return void
     *
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\RepositoryNotRegisteredException
     */
    public static function handle(EnabledServicesSetEvent $event)
    {
        $entity = new EnabledServicesChangeLog();
        $entity->createdAt = TimeProvider::getInstance()->getDateTime(time());
        $entity->services = Transformer::batchTransform($event->getNewServices());
        $entity->context = static::getConfigManager()->getContext();

        static::getRepository()->save($entity);
    }

    /**
     * Retrieves repository.
     *
     * @return \CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Interfaces\RepositoryInterface
     *
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\RepositoryNotRegisteredException
     */
    protected static function getRepository()
    {
        return RepositoryRegistry::getRepository(EnabledServicesChangeLog::getClassName());
    }

    /**
     * Return configuration manager.
     *
     * @return ConfigurationManager
     */
    protected static function getConfigManager()
    {
        /** @var ConfigurationManager $configurationManager */
        $configurationManager = ServiceRegister::getService(ConfigurationManager::CLASS_NAME);

        return $configurationManager;
    }
}
