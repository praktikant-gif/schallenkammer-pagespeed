<?php

namespace CleverReach\CleverReachIntegration\Controller\Adminhtml\AbandonedCart;

use CleverReach\CleverReachIntegration\Services\BusinessLogic\Automation\StoreAutomationService;
use Exception;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;

class Update extends Action
{
    /**
     * @var JsonFactory
     */
    private $resultJsonFactory;

    /**
     * @var StoreAutomationService
     */
    private $storeAutomationService;

    /**
     * Process constructor.
     *
     * @param Context $context
     * @param JsonFactory $resultJsonFactory
     * @param StoreAutomationService $storeAutomationService
     */
    public function __construct(
        Context $context,
        JsonFactory $resultJsonFactory,
        StoreAutomationService $storeAutomationService
    ) {
        parent::__construct($context);
        $this->resultJsonFactory = $resultJsonFactory;
        $this->storeAutomationService = $storeAutomationService;
    }

    /**
     * @return Json
     */
    public function execute(): Json
    {
        $storeId = $this->_request->getParam('activeStoreId');
        $delay = $this->_request->getParam('hours');

        try {
            if ($delay !== null) {
                $this->storeAutomationService->updateDelay($storeId, (int)$delay);
            }
        } catch (Exception $e) {
            $this->resultJsonFactory->create()->setData([
                'success' => false,
                'message' => $e->getMessage()
            ])->setHttpResponseCode(400);
        }

        return $this->resultJsonFactory->create()->setData(['success' => true]);
    }
}
