<?php

namespace CleverReach\CleverReachIntegration\Controller\Adminhtml\AbandonedCart;

use CleverReach\CleverReachIntegration\Services\BusinessLogic\Automation\StoreAutomationService;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;

/**
 * Class CheckTheaStatus
 *
 * @package CleverReach\CleverReachIntegration\Controller\Adminhtml\AbandonedCart
 */
class TheaCheckStatus extends Action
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
     * CheckTheaStatus constructor.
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
     * Check THEA status EXECUTION
     *
     * @return Json
     */
    public function execute(): Json
    {
        $storeId = $this->_request->getParam('activeStoreId');
        $cart = $this->storeAutomationService->get($storeId);

        return $this->resultJsonFactory->create()->setData([
            'theaIsActive' => $cart === null ? false : $cart->isActive(),
            'automationIsActive' => $cart === null ? false : $cart->getStatus() === 'created'
        ]);
    }
}
