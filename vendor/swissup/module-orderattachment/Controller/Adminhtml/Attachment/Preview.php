<?php

namespace Swissup\Orderattachment\Controller\Adminhtml\Attachment;

class Preview extends \Magento\Backend\App\Action
{
    const ADMIN_RESOURCE = 'Swissup_Orderattachment::orderattachment_attachment';

    private \Magento\Framework\Controller\Result\RawFactory $resultRawFactory;

    private \Swissup\Orderattachment\Helper\Attachment $attachmentHelper;

    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        \Magento\Framework\Controller\Result\RawFactory $resultRawFactory,
        \Swissup\Orderattachment\Helper\Attachment $attachmentHelper
    ) {
        parent::__construct($context);
        $this->resultRawFactory = $resultRawFactory;
        $this->attachmentHelper = $attachmentHelper;
    }

    /**
     * @return \Magento\Framework\Controller\Result\Raw
     */
    public function execute()
    {
        return $this->attachmentHelper->previewAttachment(
            $this->getRequest(),
            $this->resultRawFactory->create()
        );
    }
}
