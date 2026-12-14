<?php

namespace CleverReach\CleverReachIntegration\Controller\Adminhtml\Settings;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\EventsBuffering\Contracts\BufferConfigurationInterface;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;

/**
 * Class GetIntervalSettings
 *
 * @package CleverReach\CleverReachIntegration\Controller\Adminhtml\Settings
 */
class GetIntervalSettings extends Action
{
    /**
     * @var JsonFactory
     */
    private $resultJsonFactory;

    /**
     * GetIntervalSettings constructor.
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
        $intervalConfig = $this->getBufferConfigService()->getConfiguration('');

        if (!$intervalConfig) {
            return $this->resultJsonFactory->create()->setData(['intervalType' => 'immediate']);
        }

        $result = $intervalConfig->toArray();
        $result['interval'] = $intervalConfig->getInterval() / 60;

        return $this->resultJsonFactory->create()->setData($result);
    }

    /**
     * @return BufferConfigurationInterface
     */
    private function getBufferConfigService(): BufferConfigurationInterface
    {
        /** @var BufferConfigurationInterface $service */
        $service = ServiceRegister::getService(BufferConfigurationInterface::CLASS_NAME);

        return $service;
    }
}
