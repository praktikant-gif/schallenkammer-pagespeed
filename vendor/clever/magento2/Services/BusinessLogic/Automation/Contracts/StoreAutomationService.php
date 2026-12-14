<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\Automation\Contracts;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Entities\CartAutomation;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Exceptions\FailedToCreateCartException;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Exceptions\FailedToDeleteAutomationRecordException;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Exceptions\FailedToDeleteCartException;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Exceptions\FailedToUpdateCartException;

interface StoreAutomationService
{
    /**
     * Provides cart automation identified by the id.
     *
     * @param mixed $storeId
     *
     * @return CartAutomation|null
     */
    public function get($storeId): ?CartAutomation;

    /**
     * Creates cart automation.
     *
     * @param mixed $storeId
     *
     * @return CartAutomation
     *
     * @throws FailedToCreateCartException
     */
    public function create($storeId): CartAutomation;

    /**
     * Deletes automation for a given shop.
     *
     * @param mixed $storeId
     *
     * @throws FailedToDeleteAutomationRecordException
     * @throws FailedToDeleteCartException
     */
    public function delete($storeId): void;

    /**
     * Updates cart delay.
     *
     * @param mixed $storeId
     *
     * @param mixed $delay
     *
     * @return CartAutomation
     *
     * @throws FailedToCreateCartException
     * @throws FailedToUpdateCartException
     * @throws FailedToUpdateCartException
     */
    public function updateDelay($storeId, $delay): CartAutomation;
}
