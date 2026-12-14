<?php

namespace CleverReach\CleverReachIntegration\Observer;

use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\DOI\DoubleOptInService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Store\StoreService;
use Magento\Framework\Event\Observer;
use Magento\Newsletter\Model\Subscriber;

/**
 * Class DOISavedObserver
 *
 * @package CleverReach\CleverReachIntegration\Observer
 */
class DOISavedObserver extends BaseObserver
{
    /**
     * @var StoreService
     */
    private $storeService;

    /**
     * @var DoubleOptInService
     */
    private $doiService;

    /**
     * DOISavedObserver constructor.
     *
     * @param StoreService $storeService
     * @param DoubleOptInService $doiService
     */
    public function __construct(
        StoreService $storeService,
        DoubleOptInService $doiService
    ) {
        $this->storeService = $storeService;
        $this->doiService = $doiService;
    }

    /**
     * @param Observer $observer
     *
     * @throws QueryFilterInvalidParamException
     */
    public function execute(Observer $observer): void
    {
        $data = $observer->getEvent()->getData();

        if (empty($data['changed_paths'])
            || !in_array(Subscriber::XML_PATH_CONFIRMATION_FLAG, $data['changed_paths'], true)) {
            return;
        }

        $stores = $this->storeService->getStores($data['store'], $data['website']);

        if (!empty($stores)) {
            foreach ($stores as $store) {
                if ($this->storeService->getStoreDOIOption($store['store_id']) == 0) {
                    $this->doiService->saveDoubleOptIn($store['store_id'], false);
                }
            }
        }
    }
}
