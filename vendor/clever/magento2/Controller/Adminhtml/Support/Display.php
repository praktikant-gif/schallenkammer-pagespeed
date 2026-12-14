<?php

namespace CleverReach\CleverReachIntegration\Controller\Adminhtml\Support;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\SupportConsole\Contracts\SupportService as SupportServiceInterface;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\SupportService;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;

class Display extends Action
{
    /**
     * @var JsonFactory
     */
    private $resultJsonFactory;

    /**
     * @var SupportService
     */
    private $supportService;

    /**
     * CheckStatus constructor.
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
     * @return Json
     */
    public function execute(): Json
    {
        $response = $this->resultJsonFactory->create();

        return $response->setData($this->getSupportService()->get());
    }

    /**
     * @return SupportService
     */
    private function getSupportService(): SupportService
    {
        if ($this->supportService === null) {
            /** @var SupportService $supportService */
            $supportService = ServiceRegister::getService(SupportServiceInterface::CLASS_NAME);
            $this->supportService = $supportService;
        }

        return $this->supportService;
    }
}
