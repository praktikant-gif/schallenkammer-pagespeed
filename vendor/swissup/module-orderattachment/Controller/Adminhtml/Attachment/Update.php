<?php

namespace Swissup\Orderattachment\Controller\Adminhtml\Attachment;

use Magento\Framework\Exception\LocalizedException;

class Update extends \Magento\Backend\App\Action
{
    const ADMIN_RESOURCE = 'Swissup_Orderattachment::update';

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
        try {
            $attachment = $this->attachmentHelper->loadAttachment(
                $this->getRequest()->getParam('attachment'),
                $this->getRequest()->getParam('hash')
            );
            $attachment->setComment($this->getRequest()->getParam('comment'));
            $attachment->setNotify(\Swissup\Orderattachment\Model\Attachment::NOTIFY_CUSTOMER);
            $result = $this->attachmentHelper->updateAttachment($attachment);
        } catch (LocalizedException $e) {
            $result = [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        } catch (\Exception $e) {
            $result = [
                'success' => false,
                'error' => __("We can't update attachment right now."),
            ];
        }

        return $this->resultFactory->create('json')->setData($result);
    }
}
