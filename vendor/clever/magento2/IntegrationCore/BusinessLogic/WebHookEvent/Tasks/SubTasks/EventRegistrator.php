<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\WebHookEvent\Tasks\SubTasks;

class EventRegistrator extends SubTask
{
    const CLASS_NAME = __CLASS__;

    /**
     * @inheritDoc
     *
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Exceptions\FailedToRefreshAccessToken
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Exceptions\FailedToRetrieveAuthInfoException
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Http\Exceptions\HttpCommunicationException
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Http\Exceptions\HttpRequestException
     */
    public function execute()
    {
        $result = $this->getEventsProxy()->registerEvent($this->getExecutionContext()->getEvent());
        $this->getExecutionContext()->setEventResult($result);

        $this->reportProgress(100);
    }
}
