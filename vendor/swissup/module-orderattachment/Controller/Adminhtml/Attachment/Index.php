<?php

namespace Swissup\Orderattachment\Controller\Adminhtml\Attachment;

use Magento\Backend\App\Action\Context;
use Magento\Framework\View\Result\PageFactory;

class Index extends \Magento\Backend\App\Action
{
    const ADMIN_RESOURCE = 'Swissup_Orderattachment::orderattachment_attachment';

    private PageFactory $resultPageFactory;

    public function __construct(
        Context $context,
        PageFactory $resultPageFactory
    ) {
        parent::__construct($context);
        $this->resultPageFactory = $resultPageFactory;
    }

    /**
     * Index action
     *
     * @return \Magento\Backend\Model\View\Result\Page
     */
    public function execute()
    {
        /** @var \Magento\Backend\Model\View\Result\Page $resultPage */
        $resultPage = $this->resultPageFactory->create();
        $resultPage->setActiveMenu('Swissup_Orderattachment::orderattachment_attachment');
        $resultPage->addBreadcrumb(__('OrderAttachment'), __('OrderAttachment'));
        $resultPage->addBreadcrumb(__('Attachments'), __('Attachments'));
        $resultPage->getConfig()->getTitle()->prepend(__('Order Attachments'));

        return $resultPage;
    }
}
