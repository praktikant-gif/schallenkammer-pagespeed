<?php

namespace CleverReach\CleverReachIntegration\Controller\Adminhtml\Refresh;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;

/**
 * Class CheckStatus
 *
 * @package CleverReach\CleverReachIntegration\Controller\Adminhtml\Refresh
 */
class CheckStatus extends Action
{
    /**
     * @var JsonFactory
     */
    private $resultJsonFactory;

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
     * Dispatch request
     */
    public function execute()
    {
        return $this->resultJsonFactory->create()->setData(['status' => 'finished']);
    }
}
