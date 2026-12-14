<?php

namespace CleverReach\CleverReachIntegration\Controller\Async;

use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\Logger;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\Interfaces\AsyncProcessService;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;

/**
 * Class Process
 *
 * @package CleverReach\CleverReachIntegration\Controller\Async
 */
class Process extends Action
{
    /**
     * @var JsonFactory
     */
    private $resultJsonFactory;

    /**
     * @var AsyncProcessService
     */
    private $asyncProcessService;

    /**
     * Process constructor.
     *
     * @param Context $context
     * @param JsonFactory $resultJsonFactory
     */
    public function __construct(Context $context, JsonFactory $resultJsonFactory)
    {
        parent::__construct($context);
        $this->resultJsonFactory = $resultJsonFactory;
    }

    /**
     * Dispatch request
     */
    public function execute()
    {
        $guid = $this->_request->getParam('guid');
        Logger::logInfo('Received async process request.', 'Integration', ['guid' => $guid]);

        $this->getAsyncProcessService()->runProcess($guid);

        return $this->resultJsonFactory->create();
    }

    /**
     * @return AsyncProcessService
     */
    private function getAsyncProcessService(): AsyncProcessService
    {
        if ($this->asyncProcessService === null) {
            /** @var AsyncProcessService $asyncProcessService */
            $asyncProcessService = ServiceRegister::getService(AsyncProcessService::CLASS_NAME);
            $this->asyncProcessService = $asyncProcessService;
        }

        return $this->asyncProcessService;
    }
}
