<?php

namespace CleverReach\CleverReachIntegration\Controller\Webhook;

use CleverReach\CleverReachIntegration\Handlers\EventsHandler;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\ReceiverEventsService as BaseReceiverEventsService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\WebHooks\Handler as ReceiversHandler;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\WebHookEvent\Contracts\EventsService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;

/**
 * Class CleverReachWebhooks
 *
 * @package CleverReach\CleverReachIntegration\Controller\Webhook
 */
class CleverReachWebhooks extends Action
{
    /**
     * @return Raw|ResultInterface
     */
    public function execute()
    {
        /** @var Raw $response */
        $response = $this->resultFactory->create(ResultFactory::TYPE_RAW);

        $event = $this->_request->getParam('event');
        $eventsService = $this->getReceiverEventsService($event);
        $handler = $this->getHandler($event);

        if (!$eventsService || !$handler) {
            return $response->setHttpResponseCode(400);
        }

        $eventsHandler = new EventsHandler($eventsService, $handler);
        $response = $eventsHandler->handleRequest($this->_request, $response);

        return $response;
    }

    /**
     * Returns Receiver events service
     *
     * @param string $event
     *
     * @return EventsService
     */
    private function getReceiverEventsService(string $event): ?EventsService
    {
        if (strpos($event, 'receiver') !== false) {
            /** @var EventsService $eventsService */
            $eventsService = ServiceRegister::getService(BaseReceiverEventsService::class);

            return $eventsService;
        }

        return null;
    }

    /**
     * Returns proper handler
     *
     * @param mixed $event
     *
     * @return ReceiversHandler|null
     */
    private function getHandler($event): ?ReceiversHandler
    {
        if (strpos($event, 'receiver') !== false) {
            return new ReceiversHandler();
        }

        return null;
    }
}
