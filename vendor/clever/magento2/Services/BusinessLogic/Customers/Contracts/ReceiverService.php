<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\Customers\Contracts;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Contracts\ReceiverService as BaseReceiverService;

interface ReceiverService extends BaseReceiverService
{
    /**
     * Returns recipients emails by website
     *
     * @param mixed $websiteId
     *
     * @return mixed[]
     */
    public function getEmailsByWebsite($websiteId): array;

    /**
     * Returns recipients emails by store group
     *
     * @param mixed $storeGroupId
     *
     * @return mixed[]
     */
    public function getEmailsByStoreGroup($storeGroupId): array;

    /**
     * Returns recipients emails by store
     *
     * @param int $storeId
     *
     * @return mixed[]
     */
    public function getEmailsByStore(int $storeId): array;
}
