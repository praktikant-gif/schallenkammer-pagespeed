<?php

namespace CleverReach\CleverReachIntegration\Controller\Adminhtml\AutoConfigure;

use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Exceptions\BaseException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Http\AutoConfiguration;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Controller\Result\Json;

/**
 * Class StartServerConfiguration
 *
 * @package CleverReach\CleverReachIntegration\Controller\Adminhtml\AutoConfigure
 */
class StartServerConfiguration extends Action
{
    /**
     * @var JsonFactory
     */
    private $resultJsonFactory;

    /**
     * BuildFirstEmail Controller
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
        $autoConfigService = $this->getAutoConfigService();

        try {
            $data = ['success' => $autoConfigService->start()];
        } catch (BaseException $e) {
            $data = ['success' => false];
        }

        return $this->resultJsonFactory->create()->setData($data);
    }

    /**
     * @return AutoConfiguration
     */
    private function getAutoConfigService(): AutoConfiguration
    {
        /** @var AutoConfiguration $autoConfiguration */
        $autoConfiguration = ServiceRegister::getService(AutoConfiguration::class);

        return $autoConfiguration;
    }
}
