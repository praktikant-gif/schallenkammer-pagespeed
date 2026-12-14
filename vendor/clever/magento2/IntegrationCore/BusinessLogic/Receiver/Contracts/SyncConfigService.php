<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Contracts;

/**
 * Interface SyncConfigService
 *
 * @package CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Contracts
 */
interface SyncConfigService
{
    const CLASS_NAME = __CLASS__;

    /**
     * Retrieves enabled services.
     *
     * @return \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Config\SyncService[]
     */
    public function getEnabledServices();

    /**
     * Sets enabled services.
     *
     * @param \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Config\SyncService[] $services
     *
     * @return void
     */
    public function setEnabledServices(array $services);
}
