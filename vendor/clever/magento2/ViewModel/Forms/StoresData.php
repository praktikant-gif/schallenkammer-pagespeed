<?php

namespace CleverReach\CleverReachIntegration\ViewModel\Forms;

use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Configuration\Configuration;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\Logger;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\ConfigService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\DOI\DoubleOptInService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Store\StoreService;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * Class StoresData
 *
 * @package CleverReach\CleverReachIntegration\ViewModel\Forms
 */
class StoresData implements ArgumentInterface
{
    /**
     * @var ConfigService
     */
    private $configService;

    /**
     * @var StoreService
     */
    private $storeService;

    /**
     * @var DoubleOptInService
     */
    private $doiService;

    /**
     * StoresData constructor.
     *
     * @param StoreService $storeService
     * @param DoubleOptInService $doiService
     */
    public function __construct(StoreService $storeService, DoubleOptInService $doiService)
    {
        $this->storeService = $storeService;
        $this->doiService = $doiService;
    }

    /**
     * @return mixed[]
     */
    public function getStoresData(): array
    {
        $storesData = [];

        try {
            $stores = $this->storeService->getActiveStores();

            foreach ($stores as $store) {
                $storesData[] = [
                    'storeName' => $this->getConfigService()->getIntegrationName() . ' - ' . $store['name'],
                    'storeId' => $store['id'],
                    'defaultFormId' => $this->getConfigService()->getDefaultFormByStoreId($store['id']),
                    'doiEnabled' => $this->doiService->isDoubleOptInTurnedOn($store['id']),
                    'doiActivationStoreWarning' => !$this->storeService->getStoreDOIOption($store['id']) ? __(
                        'Double opt-in can not be activated since it is not activated in the shop.'
                    ) : '',
                ];
            }
        } catch (QueryFilterInvalidParamException $e) {
            Logger::logError($e->getMessage(), 'Integration');
        }

        return $storesData;
    }

    /**
     * @return ConfigService
     */
    private function getConfigService(): ConfigService
    {
        if ($this->configService === null) {
            /** @var ConfigService $configService */
            $configService = ServiceRegister::getService(Configuration::CLASS_NAME);
            $this->configService = $configService;
        }

        return $this->configService;
    }
}
