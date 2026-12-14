<?php

namespace CleverReach\CleverReachIntegration\Controller\Forms;

use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Configuration\Configuration;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\ConfigService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\DOI\DoubleOptInService;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;

class Save extends Action
{
    /**
     * @var JsonFactory
     */
    private $resultJsonFactory;

    /**
     * @var DoubleOptInService
     */
    private $doiService;

    /**
     * @var ConfigService
     */
    private $configService;

    /**
     * Process constructor.
     *
     * @param Context $context
     * @param JsonFactory $resultJsonFactory
     * @param DoubleOptInService $doiService
     */
    public function __construct(
        Context $context,
        JsonFactory $resultJsonFactory,
        DoubleOptInService $doiService
    ) {
        parent::__construct($context);
        $this->resultJsonFactory = $resultJsonFactory;
        $this->doiService = $doiService;
    }

    /**
     * Dispatch request
     *
     * @return Json
     */
    public function execute(): Json
    {
        try {
            $params = json_decode($this->_request->getParams()['data'], true);

            foreach ($params as $storeId => $value) {
                $this->doiService->saveDoubleOptIn($storeId, (bool)$value['doi']);
                $this->getConfigService()->setDefaultFormByStoreId($storeId, (int)$value['defaultFormId']);
            }

        } catch (QueryFilterInvalidParamException $e) {
            return $this->resultJsonFactory->create()->setData(['success' => false]);
        }

        return $this->resultJsonFactory->create()->setData(['success' => true]);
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
