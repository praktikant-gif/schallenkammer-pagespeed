<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\SyncSettings\Events;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Config\SyncService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Utility\Events\Event;

/**
 * Class EnabledServicesSet
 *
 * @package CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\SyncSettings\Events
 */
class EnabledServicesSetEvent extends Event
{
    const CLASS_NAME = __CLASS__;

    /**
     * @var SyncService[]
     */
    private $previousServices;
    /**
     * @var SyncService[]
     */
    private $newServices;

    /**
     * EnabledServicesSet constructor.
     *
     * @param \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Config\SyncService[] $previousServices
     * @param \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Config\SyncService[] $newServices
     */
    public function __construct(array $previousServices, array $newServices)
    {
        $this->previousServices = $previousServices;
        $this->newServices = $newServices;
    }

    /**
     * @return \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Config\SyncService[]
     */
    public function getPreviousServices()
    {
        return $this->previousServices;
    }

    /**
     * @return \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Config\SyncService[]
     */
    public function getNewServices()
    {
        return $this->newServices;
    }
}
