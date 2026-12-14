<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Automation\AbandonedCart\Pipeline;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Automation\AbandonedCart\Contracts\AbandonedCartEntityService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Automation\AbandonedCart\DTO\AbandonedCartTrigger;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Automation\AbandonedCart\Exceptions\FailedToPassFilterException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;

class CartCreatedFilter extends Filter
{
    /**
     * Checks whether the cart is created or not.
     *
     * @param \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Automation\AbandonedCart\DTO\AbandonedCartTrigger $trigger
     *
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Automation\AbandonedCart\Exceptions\FailedToPassFilterException
     */
    public function pass(AbandonedCartTrigger $trigger)
    {
        if ($this->getService()->get() === null) {
            throw new FailedToPassFilterException('Cart is not created.');
        }
    }

    /**
     * Retrieves abandoned cart service.
     *
     * @return AbandonedCartEntityService
     */
    private function getService()
    {
        /** @var AbandonedCartEntityService $abandonedCartEntityService */
        $abandonedCartEntityService = ServiceRegister::getService(AbandonedCartEntityService::CLASS_NAME);

        return $abandonedCartEntityService;
    }
}
