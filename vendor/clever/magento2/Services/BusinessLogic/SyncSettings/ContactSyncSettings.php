<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\SyncSettings;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Contracts\SyncServicePriority;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Config\SyncService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Customers\ContactService;

/**
 * Class ContactSyncSettings
 *
 * @package CleverReach\CleverReachIntegration\Services\BusinessLogic\SyncSettings
 */
class ContactSyncSettings extends SyncService
{
    /**
     * ContactSyncSettings constructor.
     */
    public function __construct()
    {
        parent::__construct('contact-service', SyncServicePriority::LOWEST, ContactService::class);
    }

    /**
     * @param mixed[] $data
     *
     * @return ContactSyncSettings
     */
    public static function fromArray(array $data): ContactSyncSettings
    {
        return new self();
    }
}
