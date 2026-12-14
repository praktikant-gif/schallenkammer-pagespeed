<?php

namespace Swissup\Orderattachment\Observer;

use Magento\Framework\Event\Observer as EventObserver;
use Magento\Framework\Event\ObserverInterface;

class AttachmentOrderAfterPlaceObserver implements ObserverInterface
{
    private \Swissup\Orderattachment\Model\ResourceModel\Attachment\Collection $attachmentCollection;

    private \Swissup\Orderattachment\Helper\Config $helper;

    public function __construct(
        \Swissup\Orderattachment\Model\ResourceModel\Attachment\Collection $attachmentCollection,
        \Swissup\Orderattachment\Helper\Config $helper
    ) {
        $this->attachmentCollection = $attachmentCollection;
        $this->helper = $helper;
    }

    public function execute(EventObserver $observer)
    {
        $order = $observer->getEvent()->getOrder();
        if (!$order || !$this->helper->isEnabled()) {
            return $this;
        }

        $attachments = $this->attachmentCollection
            ->addFieldToFilter('main_table.quote_id', $order->getQuoteId())
            ->addFieldToFilter('main_table.order_id', ['null' => true]);

        foreach ($attachments as $attachment) {
            try {
                $attachment->setOrderId($order->getId())->save();
            } catch (\Exception $e) {
                continue;
            }
        }

        return $this;
    }
}
