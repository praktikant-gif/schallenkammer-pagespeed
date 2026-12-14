<?php

namespace Swissup\Orderattachment\Controller\Attachment;

use Magento\Framework\Exception\LocalizedException;

class Delete extends AbstractAction
{
    public function execute(): \Magento\Framework\Controller\Result\Json
    {
        $orderId = (int) $this->getRequest()->getParam('order_id');

        try {
            $this->validate();

            $attachment = $this->loadAttachment();

            if ($orderId) {
                if (!$this->configHelper->isAllowCustomerDeleteFile() ||
                    !$this->canEditOrderAttachment($orderId, $attachment)
                ) {
                    throw new LocalizedException(__('You are not allowed to edit this order'));
                }
            } elseif (!$this->canEditQuoteAttachment($attachment)) {
                throw new LocalizedException(__('You are not allowed to edit this order'));
            }

            $result = $this->attachmentHelper->deleteAttachment($attachment);
        } catch (LocalizedException $e) {
            $result = [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        } catch (\Exception $e) {
            $result = [
                'success' => false,
                'error' => __("We can't delete attachment right now."),
            ];
        }

        return $this->resultFactory->create('json')->setData($result);
    }
}
