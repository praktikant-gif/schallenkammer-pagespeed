<?php

namespace Swissup\Orderattachment\Helper;

use Magento\Framework\App\Helper\Context;
use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Store\Model\ScopeInterface;

class Config extends AbstractHelper
{
    private \Magento\Customer\Model\Session $customerSession;

    public function __construct(
        Context $context,
        \Magento\Customer\Model\Session $customerSession
    ) {
        parent::__construct($context);
        $this->customerSession = $customerSession;
    }

    public function isEnabled(): bool
    {
        return (bool) $this->getConfigValue('orderattachments/general/enabled');
    }

    public function isEnabledAtCheckout(): bool
    {
        return $this->isEnabled() && $this->getConfigValue('orderattachments/general/checkout_upload');
    }

    public function isEnabledForCustomerGroup($id = null): bool
    {
        if (!$this->isEnabled()) {
            return false;
        }

        $groupIds = (string) $this->getConfigValue('orderattachments/general/customer_group');

        $groupIds = array_filter(explode(',', $groupIds));
        if (!$groupIds) {
            return true;
        }

        if (!$id) {
            $id = $this->customerSession->getCustomer()->getGroupId();
        }

        return in_array($id, $groupIds);
    }

    public function getAllowedFileExtensions(): string
    {
        return (string) $this->getConfigValue('orderattachments/restrictions/extension');
    }

    public function getMaxFileSize(): int
    {
        return (int) $this->getConfigValue('orderattachments/restrictions/size');
    }

    public function getMaxFilesCount(): int
    {
        return (int) $this->getConfigValue('orderattachments/restrictions/count');
    }

    public function isAllowedFileUpload(): bool
    {
        return (bool) $this->getConfigValue('orderattachments/general/orderview_upload');
    }

    public function isAllowCustomerEditNotes(): bool
    {
        return (bool) $this->getConfigValue('orderattachments/general/allow_customer_edit_notes');
    }

    public function isAllowCustomerDeleteFile(): bool
    {
        return (bool) $this->getConfigValue('orderattachments/general/allow_customer_remove_file');
    }

    public function isNotificationEnabled(): bool
    {
        return (bool) $this->getConfigValue('orderattachments/notifications/enabled');
    }

    public function getNotificationTemplateId($storeId = null): string
    {
        return (string) $this->getConfigValue(
            'orderattachments/notifications/template',
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function getWidgetConfig($orderId = null): array
    {
        return [
            'limit' => $this->getMaxFilesCount(),
            'size' => $this->getMaxFileSize(),
            'ext' => $this->getAllowedFileExtensions(),
            'letCustomerEditNote' => $this->isAllowCustomerEditNotes(),
            'letCustomerRemoveFile' => $this->isAllowCustomerDeleteFile(),
            'uploadUrl' => $this->_getUrl('orderattachment/attachment/upload', ['order_id' => $orderId]),
            'updateUrl' => $this->_getUrl('orderattachment/attachment/update', ['order_id' => $orderId]),
            'removeUrl' => $this->_getUrl('orderattachment/attachment/delete', ['order_id' => $orderId]),
        ];
    }

    public function getConfigValue($path, $scope = ScopeInterface::SCOPE_STORE, $storeId = null)
    {
        return $this->scopeConfig->getValue($path, $scope, $storeId);
    }
}
