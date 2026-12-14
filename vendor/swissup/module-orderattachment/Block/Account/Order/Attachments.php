<?php

namespace Swissup\Orderattachment\Block\Account\Order;

class Attachments extends \Magento\Framework\View\Element\Template
{
    protected $_template = 'account/order/attachments.phtml';

    private \Magento\Framework\Registry $coreRegistry;

    private \Swissup\Orderattachment\Helper\Config $configHelper;

    private \Swissup\Orderattachment\Helper\Attachment $attachmentHelper;

    public function __construct(
        \Magento\Framework\View\Element\Template\Context $context,
        \Magento\Framework\Registry $registry,
        \Swissup\Orderattachment\Helper\Config $configHelper,
        \Swissup\Orderattachment\Helper\Attachment $attachmentHelper,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->coreRegistry = $registry;
        $this->configHelper = $configHelper;
        $this->attachmentHelper = $attachmentHelper;
    }

    public function getOrder()
    {
        return $this->coreRegistry->registry('current_order');
    }

    public function isOrderAttachmentEnabled()
    {
        return $this->configHelper->isEnabledForCustomerGroup();
    }

    public function isAllowedFileUpload()
    {
        return $this->configHelper->isAllowedFileUpload();
    }

    public function getAttachmentConfig()
    {
        $orderId = $this->getOrder()->getId();

        return json_encode(array_merge(
            $this->configHelper->getWidgetConfig($orderId),
            [
                'attachments' => $this->attachmentHelper->getOrderAttachments($orderId),
            ]
        ));
    }
}
