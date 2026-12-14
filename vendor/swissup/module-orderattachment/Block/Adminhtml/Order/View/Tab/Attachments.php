<?php

namespace Swissup\Orderattachment\Block\Adminhtml\Order\View\Tab;

use Magento\Sales\Block\Adminhtml\Order\AbstractOrder;
use Magento\Backend\Block\Widget\Tab\TabInterface;

class Attachments extends AbstractOrder implements TabInterface
{
    private \Swissup\Orderattachment\Helper\Config $configHelper;

    private \Swissup\Orderattachment\Helper\Attachment $attachmentHelper;

    public function __construct(
        \Magento\Backend\Block\Template\Context $context,
        \Magento\Framework\Registry $registry,
        \Magento\Sales\Helper\Admin $adminHelper,
        \Swissup\Orderattachment\Helper\Config $configHelper,
        \Swissup\Orderattachment\Helper\Attachment $attachmentHelper,
        array $data = []
    ) {
        parent::__construct($context, $registry, $adminHelper, $data);
        $this->configHelper = $configHelper;
        $this->attachmentHelper = $attachmentHelper;
    }

    public function getOrder()
    {
        return $this->_coreRegistry->registry('current_order');
    }

    public function getAttachmentConfig()
    {
        $orderId = $this->getOrder()->getId();

        return json_encode(array_merge(
            $this->configHelper->getWidgetConfig($orderId),
            [
                'attachments' => $this->attachmentHelper->getOrderAttachments($orderId),
                'letCustomerEditNote' => true,
                'letCustomerRemoveFile' => true,
                'uploadUrl' => $this->getUrl('orderattachment/attachment/upload', ['order_id' => $orderId]),
                'updateUrl' => $this->getUrl('orderattachment/attachment/update', ['order_id' => $orderId]),
                'removeUrl' => $this->getUrl('orderattachment/attachment/delete', ['order_id' => $orderId]),
            ]
        ));
    }

    public function getTabLabel()
    {
        return __('Order Attachments');
    }

    public function getTabTitle()
    {
        return __('Order Attachments');
    }

    public function canShowTab()
    {
        return $this->configHelper->isEnabled();
    }

    public function isHidden()
    {
        return false;
    }
}
