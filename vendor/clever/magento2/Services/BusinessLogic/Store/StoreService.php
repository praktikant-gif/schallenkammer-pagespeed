<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\Store;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Newsletter\Model\Subscriber;
use Magento\Store\Model\ResourceModel\Store\CollectionFactory as StoreFactory;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\Store;

class StoreService
{
    /**
     * @var StoreFactory $storeFactory
     */
    private $storeFactory;

    /**
     * Core store config
     *
     * @var ScopeConfigInterface
     */
    private $scopeConfig;


    /**
     * TagService constructor.
     *
     * @param StoreFactory $storeFactory
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(StoreFactory $storeFactory, ScopeConfigInterface $scopeConfig)
    {
        $this->storeFactory = $storeFactory;
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * @return mixed[]
     */
    public function getActiveStores(): array
    {
        return $this->storeFactory->create()
            ->addFieldToFilter('is_active', true)
            ->addFieldToFilter('store_id', ['gt' => 0])
            ->addFieldToSelect('store_id', 'id')
            ->addFieldToSelect('name')
            ->getData();
    }

    /**
     * @inheridoc
     *
     * @param mixed $storeId
     * @param mixed $websiteId
     *
     * @return mixed[]
     */
    public function getStores($storeId, $websiteId): array
    {
        $storeCollection = $this->storeFactory->create()
            ->addFieldToFilter('store_id', ['gt' => 0]);

        if ($storeId && $storeId > 0) {
            $storeCollection->addFieldToFilter('store_id', $storeId);
        } elseif ($websiteId && $websiteId > 0) {
            $storeCollection->addFieldToFilter('website_id', $websiteId);
        }

        return $storeCollection->addFieldToSelect('store_id')->getData();
    }

    /**
     * @inheridoc
     * @param int $storeId
     * @return bool
     */
    public function getStoreDOIOption(int $storeId): bool
    {
        return $this->scopeConfig->getValue(
            Subscriber::XML_PATH_CONFIRMATION_FLAG,
            ScopeInterface::SCOPE_STORE,
            $storeId
        ) == 1;
    }

    /**
     * @param $storeId
     * @return Store|null
     */
    public function getStore(int $storeId): ?Store
    {
        $store = $this->storeFactory->create()
            ->addFieldToFilter('is_active', true)
            ->addFieldToFilter('store_id', $storeId)
            ->getFirstItem();

        if ($store->isEmpty()) {
            return null;
        }

        /** @noinspection PhpIncompatibleReturnTypeInspection */
        return $store;
    }
}
