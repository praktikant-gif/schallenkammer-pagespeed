<?php

namespace CleverReach\CleverReachIntegration\Controller\Webhook;

use CleverReach\CleverReachIntegration\Handlers\EventsHandler;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Group\GroupEventsService as BaseGroupEventsService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Group\WebHooks\Handler as GroupHandler;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Events\GroupEventsService;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;

/**
 * Class GroupEventWebhook
 *
 * @package CleverReach\CleverReachIntegration\Controller\Webhook
 */
class GroupEventWebhook extends Action
{
    /**
     * @var GroupHandler
     */
    private $handler;

    /**
     * @var GroupEventsService
     */
    private $eventsService;

    /**
     * GroupEventWebhook Constructor.
     *
     * @param Context $context
     */
    public function __construct(Context $context)
    {
        parent::__construct($context);
    }

    /**
     * @return ResponseInterface|ResultInterface
     */
    public function execute()
    {
        $response = $this->resultFactory->create(ResultFactory::TYPE_RAW);
        $eventsHandler = new EventsHandler($this->getEventsService(), $this->getHandler());

        return $eventsHandler->handleRequest($this->_request, $response);
    }

    /**
     * @return GroupHandler
     */
    private function getHandler(): GroupHandler
    {
        if ($this->handler === null) {
            $this->handler = new GroupHandler();
        }

        return $this->handler;
    }

    /**
     * @return GroupEventsService
     */
    private function getEventsService(): GroupEventsService
    {
        if ($this->eventsService === null) {
            /** @var GroupEventsService $eventsService */
            $eventsService = ServiceRegister::getService(BaseGroupEventsService::CLASS_NAME);
            $this->eventsService = $eventsService;
        }

        return $this->eventsService;
    }
}
