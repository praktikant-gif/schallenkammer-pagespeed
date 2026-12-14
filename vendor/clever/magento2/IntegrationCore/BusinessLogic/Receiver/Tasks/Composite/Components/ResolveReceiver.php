<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Tasks\Composite\Components;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\BlacklistFilter\Contracts\BlacklistFilterService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Receiver;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Tasks\Composite\Context\SubscribtionStateChangedExecutionContext;

class ResolveReceiver extends ReceiverSyncSubTask
{
    const CLASS_NAME = __CLASS__;

    /**
     * Prepares receiver for subscription state change (subscribe / unsubscribe receiver task).
     */
    public function execute()
    {
        /** @var SubscribtionStateChangedExecutionContext $context */
        $context = $this->getExecutionContext();
        $context->email = $this->getBlacklistEmailService()->filterEmail($context->email);

        if (empty($context->email)) {
            $this->reportProgress(100);

            return;
        }

        $receiver = new Receiver();
        $receiver->setEmail($context->email);
        $context->receiver = $receiver;

        $this->reportProgress(100);
    }

    /**
     * @return BlacklistFilterService
     */
    protected function getBlacklistEmailService()
    {
        /** @var BlacklistFilterService $blacklistFilterService */
        $blacklistFilterService =  ServiceRegister::getService(BlacklistFilterService::CLASS_NAME);

        return $blacklistFilterService;
    }
}
