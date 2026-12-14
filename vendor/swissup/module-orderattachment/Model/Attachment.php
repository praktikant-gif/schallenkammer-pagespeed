<?php

namespace Swissup\Orderattachment\Model;

use Swissup\Orderattachment\Api\Data\AttachmentInterface as AttachmentInt;
use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\Model\AbstractModel;

class Attachment extends AbstractModel implements AttachmentInt, IdentityInterface
{
    const NOTIFY_NONE = 0;
    const NOTIFY_ADMIN = 1;
    const NOTIFY_CUSTOMER = 2;

    const CACHE_TAG = 'orderattachment_attachment';

    protected $_cacheTag = 'orderattachment_attachment';

    protected $_eventPrefix = 'orderattachment_attachment';

    protected function _construct()
    {
        $this->_init('Swissup\Orderattachment\Model\ResourceModel\Attachment');
    }

    public function getOrderAttachments($orderId)
    {
        return $this->_getResource()->getOrderAttachments($orderId);
    }

    public function getAttachmentsByQuote($quoteId)
    {
        return $this->_getResource()->getAttachmentsByQuote($quoteId);
    }

    public function getAttachmentsByOrderAndQuote($order)
    {
        return $this->_getResource()->getAttachmentsByOrderAndQuote($order);
    }

    /**
     * Return unique ID(s) for each object in system
     *
     * @return array
     */
    public function getIdentities()
    {
        return [self::CACHE_TAG . '_' . $this->getId()];
    }

    /**
     * Get attachment_id
     *
     * return int
     */
    public function getAttachmentId()
    {
        return $this->getData(self::ATTACHMENT_ID);
    }

    /**
     * Get quote_id
     *
     * return string
     */
    public function getQuoteId()
    {
        return $this->getData(self::QUOTE_ID);
    }

    /**
     * Get order_id
     *
     * return string
     */
    public function getOrderId()
    {
        return $this->getData(self::ORDER_ID);
    }

    /**
     * Get path
     *
     * return int
     */
    public function getPath()
    {
        return $this->getData(self::PATH);
    }

    /**
     * Get Comment
     *
     * return int
     */
    public function getComment()
    {
        return $this->getData(self::COMMENT);
    }

    /**
     * Get HASH
     *
     * return string
     */
    public function getHash()
    {
        return $this->getData(self::HASH);
    }

    /**
     * Get TYPE
     *
     * return string
     */
    public function getType()
    {
        return $this->getData(self::TYPE);
    }

    /**
     * Get Uploaded
     *
     * return string
     */
    public function getUploadedAt()
    {
        return $this->getData(self::UPLOADED_AT);
    }

    /**
     * Get Modified
     *
     * return string
     */
    public function getModifiedAt()
    {
        return $this->getData(self::MODIFIED_AT);
    }

    public function setAttachmentId($AttachmentId)
    {
        return $this->setData(self::ATTACHMENT_ID, $AttachmentId);
    }

    public function setQuoteId($QuoteId)
    {
        return $this->setData(self::QUOTE_ID, $QuoteId);
    }

    public function setOrderId($OrderId)
    {
        return $this->setData(self::ORDER_ID, $OrderId);
    }

    public function setPath($Path)
    {
        return $this->setData(self::PATH, $Path);
    }

    public function setComment($Comment)
    {
        return $this->setData(self::COMMENT, $Comment);
    }

    public function setHash($Hash)
    {
        return $this->setData(self::HASH, $Hash);
    }

    public function setType($Type)
    {
        return $this->setData(self::TYPE, $Type);
    }

    public function setUploadedAt($UploadedAt)
    {
        return $this->setData(self::UPLOADED_AT, $UploadedAt);
    }

    public function setModifiedAt($ModifiedAt)
    {
        return $this->setData(self::MODIFIED_AT, $ModifiedAt);
    }
}
