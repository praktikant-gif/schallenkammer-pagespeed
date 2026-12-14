<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\SyncSettings;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Contracts\SyncServicePriority;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Config\SyncService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Customers\BuyerService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Merger\BuyerMerger;

/**
 * Class BuyerSyncSettings
 *
 * @package CleverReach\CleverReachIntegration\Services\BusinessLogic\SyncSettings
 */
class BuyerSyncSettings extends SyncService
{
    /**
     * BuyerSyncSettings constructor.
     */
    public function __construct()
    {
        parent::__construct('buyer-service', SyncServicePriority::MEDIUM, BuyerService::class, BuyerMerger::class);
    }

    /**
     * @param mixed[] $data
     *
     * @return BuyerSyncSettings
     */
    public static function fromArray(array $data): BuyerSyncSettings
    {
        return new self();
    }
}
