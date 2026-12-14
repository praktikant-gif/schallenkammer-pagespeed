<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\SyncSettings;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Contracts\SyncServicePriority;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Config\SyncService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Customers\SubscriberService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Merger\SubscriberMerger;

/**
 * Class SubscriberSyncSettings
 *
 * @package CleverReach\CleverReachIntegration\Services\BusinessLogic\SyncSettings
 */
class SubscriberSyncSettings extends SyncService
{
    /**
     * SubscriberSyncSettings constructor.
     */
    public function __construct()
    {
        parent::__construct('subscriber-service', SyncServicePriority::HIGH, SubscriberService::class, SubscriberMerger::class);
    }

    /**
     * @param mixed[] $data
     *
     * @return SubscriberSyncSettings
     */
    public static function fromArray(array $data): SubscriberSyncSettings
    {
        return new self();
    }
}
