<?php

namespace CleverReach\CleverReachIntegration\Controller\Webhook;

use CleverReach\CleverReachIntegration\Handlers\EventsHandler;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\FormEventsService as BaseFormEventsService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\WebHooks\Handler as FormsHandler;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Events\FormEventsService;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;

/**
 * Class FormEventWebhook
 *
 * @package CleverReach\CleverReachIntegration\Controller\Webhook
 */
class FormEventWebhook extends Action
{
    /**
     * @var FormsHandler
     */
    private $handler;

    /**
     * @var FormEventsService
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
     * @return FormEventsService
     */
    private function getEventsService(): FormEventsService
    {
        if ($this->eventsService === null) {
            /** @var FormEventsService $formEventsService */
            $formEventsService = ServiceRegister::getService(BaseFormEventsService::CLASS_NAME);
            $this->eventsService = $formEventsService;
        }

        return $this->eventsService;
    }

    /**
     * @return FormsHandler
     */
    private function getHandler(): FormsHandler
    {
        if ($this->handler === null) {
            $this->handler = new FormsHandler();
        }

        return $this->handler;
    }
}
