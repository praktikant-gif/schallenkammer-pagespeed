<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Automation\AbandonedCart\Webhooks\Tasks;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Automation\AbandonedCart\Contracts\AbandonedCartEntityService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Utility\Random\RandomString;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\WebHookEvent\DTO\Event;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\WebHookEvent\Tasks\SubTasks\SubTask;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;

class EventProvider extends SubTask
{
    const CLASS_NAME = __CLASS__;

    /**
     * @return void
     */
    public function execute()
    {
        $service = $this->getEventsService();

        $event = new Event();
        $event->setEvent($service->getType());
        $event->setUrl($service->getEventUrl());
        $event->setGroupId($this->getEntityService()->get()->getId());

        $token = $service->getVerificationToken();
        if (empty($token)) {
            $token = RandomString::generate();
            $service->setVerificationToken($token);
        }

        $event->setVerificationToken($token);

        $this->getExecutionContext()->setEvent($event);
        $this->reportProgress(100);
    }

    /**
     * @return AbandonedCartEntityService
     */
    private function getEntityService()
    {
        /** @var AbandonedCartEntityService $entityService */
        $entityService = ServiceRegister::getService(AbandonedCartEntityService::CLASS_NAME);

        return $entityService;
    }
}
