<?php

namespace Swissup\Orderattachment\Helper;

use Magento\Framework\App\Helper\Context;
use Magento\Framework\App\Helper\AbstractHelper;

class Checkout extends AbstractHelper
{
    private \Magento\Checkout\Model\Session $checkoutSession;

    private \Magento\Customer\Model\Session $customerSession;

    private Config $configHelper;

    private Attachment $attachmentHelper;

    public function __construct(
        Context $context,
        \Magento\Checkout\Model\Session $checkoutSession,
        \Magento\Customer\Model\Session $customerSession,
        Config $configHelper,
        Attachment $attachmentHelper
    ) {
        parent::__construct($context);
        $this->checkoutSession = $checkoutSession;
        $this->customerSession = $customerSession;
        $this->configHelper = $configHelper;
        $this->attachmentHelper = $attachmentHelper;
    }

    public function getComponentConfig()
    {
        if (!$this->isEnabled()) {
            return [
                'componentDisabled' => true,
            ];
        }

        $quoteId = $this->checkoutSession->getQuote()->getId();

        return [
            'settings' => array_merge(
                $this->configHelper->getWidgetConfig(),
                [
                    'attachments' => $this->attachmentHelper->getOrderAttachments($quoteId, false),
                    'letCustomerEditNote' => true,
                    'letCustomerRemoveFile' => true,
                ]
            ),
        ];
    }

    private function isEnabled(): bool
    {
        if (!$this->configHelper->isEnabledAtCheckout()) {
            return false;
        }

        $customerGroupId = $this->customerSession->getCustomer()->getGroupId();

        if (!$this->configHelper->isEnabledForCustomerGroup($customerGroupId)) {
            return false;
        }

        return true;
    }
}
