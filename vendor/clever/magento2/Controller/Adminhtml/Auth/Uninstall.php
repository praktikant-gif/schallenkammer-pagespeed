<?php

namespace CleverReach\CleverReachIntegration\Controller\Adminhtml\Auth;

use CleverReach\CleverReachIntegration\Services\BusinessLogic\Uninstall\UninstallService;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;

/**
 * Class Uninstall
 *
 * @package CleverReach\CleverReachIntegration\Controller\Adminhtml\Refresh
 */
class Uninstall extends Action
{
    /**
     * @var JsonFactory
     */
    private $resultJsonFactory;

    /**
     * @var UninstallService
     */
    private $uninstallService;

    /**
     * CheckStatus constructor.
     *
     * @param Context $context
     * @param JsonFactory $resultJsonFactory
     * @param UninstallService $uninstallService
     */
    public function __construct(Context $context, JsonFactory $resultJsonFactory, UninstallService $uninstallService)
    {
        parent::__construct($context);
        $this->resultJsonFactory = $resultJsonFactory;
        $this->uninstallService = $uninstallService;
    }

    /**
     * Dispatch request
     */
    public function execute()
    {
        $this->uninstallService->removeData();
        return $this->resultJsonFactory->create()->setData(['success' => true]);
    }
}
