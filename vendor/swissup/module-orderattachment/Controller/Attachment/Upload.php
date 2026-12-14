<?php

namespace Swissup\Orderattachment\Controller\Attachment;

use Magento\Framework\Exception\LocalizedException;

class Upload extends AbstractAction
{
    public function execute(): \Magento\Framework\Controller\Result\Json
    {
        $attachment = $this->attachmentHelper->createAttachment();
        $orderId = (int) $this->getRequest()->getParam('order_id');

        try {
            $this->validate();

            if ($orderId) {
                $attachment->setOrderId($orderId);
                $attachment->setNotify(\Swissup\Orderattachment\Model\Attachment::NOTIFY_ADMIN);

                if (!$this->configHelper->isAllowedFileUpload() ||
                    !$this->canEditOrderAttachment($orderId, $attachment)
                ) {
                    throw new LocalizedException(__('You are not allowed to edit this order'));
                }
            } else {
                $attachment->setQuoteId($this->checkoutSession->getQuote()->getId());
            }

            $attachment->setUploadData($this->getRequest()->getFiles()->get('order-attachment')[0]);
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
