<?php

namespace Swissup\Orderattachment\Controller\Adminhtml\Attachment;

use Magento\Framework\Exception\LocalizedException;

class Upload extends \Magento\Backend\App\Action
{
    const ADMIN_RESOURCE = 'Swissup_Orderattachment::upload';

    private \Swissup\Orderattachment\Helper\Attachment $attachmentHelper;

    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        \Swissup\Orderattachment\Helper\Attachment $attachmentHelper
    ) {
        parent::__construct($context);
        $this->attachmentHelper = $attachmentHelper;
    }

    public function execute(): \Magento\Framework\Controller\Result\Json
    {
        $attachment = $this->attachmentHelper->createAttachment();
        $attachment->setOrderId((int) $this->getRequest()->getParam('order_id'));
        $attachment->setUploadData($this->getRequest()->getFiles()->get('order-attachment')[0]);
        $attachment->setNotify(\Swissup\Orderattachment\Model\Attachment::NOTIFY_CUSTOMER);

        try {
            $result = $this->attachmentHelper->uploadAttachment($attachment);
        } catch (LocalizedException $e) {
            $result = [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        } catch (\Exception $e) {
            $result = [
                'success' => false,
                'error' => __("We can't upload attachment right now."),
            ];
        }

        return $this->resultFactory->create('json')->setData($result);
    }
}
