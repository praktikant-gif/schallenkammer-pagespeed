<?php

namespace CleverReach\CleverReachIntegration\Controller\Webhook;

use CleverReach\CleverReachIntegration\Handlers\EventsHandler;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\ReceiverEventsService as BaseReceiverEventsService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\WebHooks\Handler as ReceiversHandler;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Events\ReceiverEventsService;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;

/**
 * Class ReceiverEventWebhook
 *
 * @package CleverReach\CleverReachIntegration\Controller\Webhook
 */
class ReceiverEventWebhook extends Action
{
    /**
     * @var ReceiversHandler
     */
    private $handler;

    /**
     * @var ReceiverEventsService
     */
    private $eventsService;

    /**
     * @return ResultInterface
     */
    public function execute(): ResultInterface
    {
        $response = $this->resultFactory->create(ResultFactory::TYPE_RAW);
        $eventsHandler = new EventsHandler($this->getEventsService(), $this->getHandler());

        $response = $eventsHandler->handleRequest($this->_request, $response);

        return $response;
    }

    /**
     * @return ReceiverEventsService
     */
    private function getEventsService(): ReceiverEventsService
    {
        if ($this->eventsService === null) {
            /** @var ReceiverEventsService $receiverEventsService */
            $receiverEventsService = ServiceRegister::getService(BaseReceiverEventsService::CLASS_NAME);
            $this->eventsService = $receiverEventsService;
        }

        return $this->eventsService;
    }

    /**
     * @return ReceiversHandler
     */
    private function getHandler(): ReceiversHandler
    {
        if ($this->handler === null) {
            $this->handler = new ReceiversHandler();
        }

        return $this->handler;
    }
}
