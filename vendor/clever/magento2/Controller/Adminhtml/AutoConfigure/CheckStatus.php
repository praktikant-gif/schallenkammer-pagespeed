<?php

namespace CleverReach\CleverReachIntegration\Controller\Adminhtml\AutoConfigure;

use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Configuration\Configuration;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\ConfigService;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;

/**
 * Class CheckStatus
 *
 * @package CleverReach\CleverReachIntegration\Controller\Adminhtml\AutoConfigure
 */
class CheckStatus extends Action
{
    /**
     * @var JsonFactory
     */
    private $resultJsonFactory;

    /**
     * @var ConfigService
     */
    private $configService;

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

    public function execute()
    {
        $status = $this->getConfigService()->getAutoConfigurationState();

        return $this->resultJsonFactory->create()->setData([
            'status' => !empty($status) ? $status : 'pending'
        ]);
    }

    /**
     * @return ConfigService
     */
    private function getConfigService(): ConfigService
    {
        if ($this->configService === null) {
            /** @var ConfigService $configService */
            $configService = ServiceRegister::getService(Configuration::CLASS_NAME);
            $this->configService = $configService;
        }

        return $this->configService;
    }
}
