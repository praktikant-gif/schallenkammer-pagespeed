<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\Automation\Trigger\Filter;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\DTO\Trigger;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Entities\AutomationRecord;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Exceptions\FailedToPassFilterException;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Tasks\Trigger\Filter\Filter;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Configuration\Configuration;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\ConfigService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Store\StoreService;
use Magento\Framework\App\MaintenanceMode;

/**
 * Class StoreFilter
 *
 * @package CleverReach\CleverReachIntegration\Services\BusinessLogic\Automation\Trigger\Filter
 */
class StoreFilter extends Filter
{
    /**
     * @var MaintenanceMode
     */
    private $maintenanceMode;

    /**
     * @var StoreService
     */
    private $storeService;

    /**
     * StoreFilter constructor.
     *
     * @param MaintenanceMode $maintenanceMode
     * @param StoreService $storeService
     */
    public function __construct(MaintenanceMode $maintenanceMode, StoreService $storeService)
    {
        $this->maintenanceMode = $maintenanceMode;
        $this->storeService = $storeService;
    }

    /**
     * @inheritDoc
     */
    public function pass(AutomationRecord $record, Trigger $cartData)
    {
        $storeId = $cartData->getCart()->getStoreId();

        $prefix = $this->getConfigService()->getIntegrationName() . ' - ';
        $storeId = str_replace($prefix, '', $storeId);

        if ($this->storeService->getStore((int)$storeId) === null) {
            throw  new FailedToPassFilterException('Store is not active. Store id: ' . $storeId);
        }

        if ($this->maintenanceMode->isOn()) {
            throw  new FailedToPassFilterException('Maintenance mode is enabled.');
        }
    }

    /**
     * Returns Config Service
     *
     * @return ConfigService
     */
    private function getConfigService(): ConfigService
    {
        /** @var ConfigService $configService */
        $configService = ServiceRegister::getService(Configuration::CLASS_NAME);

        return $configService;
    }
}
