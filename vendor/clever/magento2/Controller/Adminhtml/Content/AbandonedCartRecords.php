<?php

namespace CleverReach\CleverReachIntegration\Controller\Adminhtml\Content;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\View\Result\Page;
use Magento\Framework\View\Result\PageFactory;

/**
 * Class AbandonedCartRecords
 *
 * @package CleverReach\CleverReachIntegration\Controller\Adminhtml\Content
 */
class AbandonedCartRecords extends Action
{
    /**
     * @var PageFactory
     */
    private $resultPageFactory;

    /**
     * AbandonedCartRecords constructor.
     *
     * @param Context $context
     * @param PageFactory $resultPageFactory
     */
    public function __construct(Context $context, PageFactory $resultPageFactory)
    {
        parent::__construct($context);
        $this->resultPageFactory = $resultPageFactory;
    }

    /**
     * @return ResultInterface|Page
     */
    public function execute()
    {
        $resultPage = $this->resultPageFactory->create();
        $resultPage->getConfig()->getTitle()->prepend('CleverReach');

        return $resultPage;
    }
}
