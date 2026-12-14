<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\Automation\Trigger\Filter;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\DTO\Trigger;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Entities\AutomationRecord;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Exceptions\FailedToPassFilterException;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Tasks\Trigger\Filter\Filter;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Customers\SubscriberService;
use Exception;

/**
 * Class UserFilter
 *
 * @package CleverReach\CleverReachIntegration\Services\BusinessLogic\Automation\Trigger\Filter
 */
class UserFilter extends Filter
{
    /**
     * @inheritDoc
     *
     * @throws Exception
     */
    public function pass(AutomationRecord $record, Trigger $cartData)
    {
        try {
            $subscriber = $this->getSubscriberService()->getSubscriberByEmail($cartData->getPoolId());
        } catch (Exception $e) {
            throw new FailedToPassFilterException('User is not in newsletter_subscriber table. User email: ' . $cartData->getPoolId());
        }

        if ($subscriber === null) {
            throw new FailedToPassFilterException('User is not in newsletter_subscriber table. User email: ' . $cartData->getPoolId());
        }
    }

    /**
     * @return SubscriberService
     */
    private function getSubscriberService(): SubscriberService
    {
        /** @var SubscriberService $subscriberService */
        $subscriberService = ServiceRegister::getService(SubscriberService::class);

        return $subscriberService;
    }
}
