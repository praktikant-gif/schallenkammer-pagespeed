<?php

namespace Swissup\Orderattachment\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class Attachment extends AbstractDb
{
    /**
     * Initialize resource model
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init('swissup_orderattachment', 'attachment_id');
    }

    public function getOrderAttachments($orderId)
    {
        $connection = $this->getConnection();
        $select = $connection->select()->from($this->getMainTable())
            ->where('order_id = ?', $orderId);

        return $connection->fetchAll($select);
    }

    public function getAttachmentsByQuote($quoteId)
    {
        $connection = $this->getConnection();
        $select = $connection->select()->from($this->getMainTable())
            ->where('quote_id = ?', $quoteId)
            ->where('order_id IS NULL');

        return $connection->fetchAll($select);
    }

    public function getAttachmentsByOrderAndQuote($order)
    {
        $connection = $this->getConnection();
        $select = $connection->select()->from($this->getMainTable())
            ->where('quote_id = ?', $order->getQuoteId())
            ->orWhere('order_id = ?', $order->getId());

        return $connection->fetchAll($select);
    }
}
