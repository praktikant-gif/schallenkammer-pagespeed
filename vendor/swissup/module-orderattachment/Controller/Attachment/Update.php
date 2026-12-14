<?php

namespace Swissup\Orderattachment\Controller\Attachment;

use Magento\Framework\Exception\LocalizedException;

class Update extends AbstractAction
{
    public function execute(): \Magento\Framework\Controller\Result\Json
    {
        $orderId = (int) $this->getRequest()->getParam('order_id');

        try {
            $this->validate();

            $attachment = $this->loadAttachment();

            if ($orderId) {
                $attachment->setNotify(\Swissup\Orderattachment\Model\Attachment::NOTIFY_ADMIN);

                if (!$this->configHelper->isAllowCustomerEditNotes() ||
                    !$this->canEditOrderAttachment($orderId, $attachment)
                ) {
                    throw new LocalizedException(__('You are not allowed to edit this order'));
                }
            } elseif (!$this->canEditQuoteAttachment($attachment)) {
                throw new LocalizedException(__('You are not allowed to edit this order'));
            }

            $attachment->setComment((string) $this->getRequest()->getParam('comment'));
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
