<?php

namespace Swissup\Orderattachment\Controller\Attachment;

class Preview extends \Magento\Framework\App\Action\Action
{
    private \Magento\Framework\Controller\Result\RawFactory $resultRawFactory;

    private \Swissup\Orderattachment\Helper\Attachment $attachmentHelper;

    public function __construct(
        \Magento\Framework\App\Action\Context $context,
        \Magento\Framework\Controller\Result\RawFactory $resultRawFactory,
        \Swissup\Orderattachment\Helper\Attachment $attachmentHelper
    ) {
        parent::__construct($context);
        $this->resultRawFactory = $resultRawFactory;
        $this->attachmentHelper = $attachmentHelper;
    }

    public function execute()
    {
        $response = $this->resultRawFactory->create();
        $result = $this->attachmentHelper
            ->previewAttachment($this->getRequest(), $response);

        return $result;
    }
}
