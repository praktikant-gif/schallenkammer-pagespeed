<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\PaymentPlan;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\PaymentPlan\Contracts\PaymentPlanService as BaseService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\PaymentPlan\Http\Proxy;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;

class PaymentPlanService implements BaseService
{
    /**
     * Retrieves payment plan.
     *
     * @param string $clientId
     *
     * @return \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\PaymentPlan\DTO\PaymentPlan
     *
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Exceptions\FailedToRefreshAccessToken
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Exceptions\FailedToRetrieveAuthInfoException
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Http\Exceptions\HttpCommunicationException
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Http\Exceptions\HttpRequestException
     */
    public function getPlanInfo($clientId)
    {
        return $this->getProxy()->getPaymentPlan($clientId);
    }

    /**
     * Retrieves the count of active receivers.
     *
     * @param string $clientId
     *
     * @return int
     *
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Exceptions\FailedToRefreshAccessToken
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Exceptions\FailedToRetrieveAuthInfoException
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Http\Exceptions\HttpCommunicationException
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Http\Exceptions\HttpRequestException
     */
    public function getActiveReceiversCount($clientId)
    {
        return $this->getProxy()->getActiveReceiversCount($clientId);
    }

    /**
     * Retrieves payment plan proxy.
     *
     * @return Proxy
     */
    private function getProxy()
    {
        /** @var Proxy $proxy */
        $proxy = ServiceRegister::getService(Proxy::CLASS_NAME);

        return $proxy;
    }
}
