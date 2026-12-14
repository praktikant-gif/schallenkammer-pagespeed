<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\Store\Contracts;

use Magento\Store\Model\Store;

interface StoreService
{
    /**
     * @return mixed[]
     */
    public function getActiveStores(): array;

    /**
     * @param string|int $storeId
     * @param string|int $websiteId
     *
     * @return mixed[]
     */
    public function getStores($storeId, $websiteId): array;

    /**
     * @param int $storeId
     * @return bool
     */
    public function getStoreDOIOption(int $storeId): bool;

    /**
     * @param int $storeId
     *
     * @return Store|null
     */
    public function getStore(int $storeId): ?Store;
}
