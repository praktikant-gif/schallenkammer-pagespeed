<?php

namespace CleverReach\CleverReachIntegration\Block\Adminhtml\Content;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Dashboard\Contracts\DeepLinks;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Template;

/**
 * Class AbandonedCart
 *
 * @package CleverReach\CleverReachIntegration\Block\Adminhtml\Content
 */
class AbandonedCart extends Template
{
    /**
     * @var UrlInterface
     */
    private $backendUrl;

    /**
     * AbandonedCart constructor.
     *
     * @param Template\Context $context
     * @param UrlInterface $backendUrl
     * @param mixed[] $data
     */
    public function __construct(
        Template\Context $context,
        UrlInterface $backendUrl,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->backendUrl = $backendUrl;
    }

    /**
     * Sets up values for Abandoned Cart screen.
     *
     * @return array<string, mixed>
     */
    public function getAbandonedCartConfig(): array
    {
        return [
            'createUrl' => $this->backendUrl->getUrl('cleverreach/abandonedcart/create'),
            'deleteUrl' => $this->backendUrl->getUrl('cleverreach/abandonedcart/delete'),
            'updateUrl' => $this->backendUrl->getUrl('cleverreach/abandonedcart/update'),
            'acPageUrl' => $this->backendUrl->getUrl('cleverreach/content/abandonedcart'),
            'fetchSettingsUrl' => $this->backendUrl->getUrl('cleverreach/settings/getsyncsettings'),
            'editEmailUrl' => DeepLinks::CLEVERREACH_EDIT_AUTOMATION_URL,
            'editInSettingsUrl' => $this->backendUrl->getUrl('cleverreach/content/settings'),
            'redirectUrl' => $this->backendUrl->getUrl('cleverreach/dashboard/redirect'),
            'theaStatusCheckUrl' => $this->backendUrl->getUrl('cleverreach/abandonedcart/theacheckstatus'),
            'automationStatusCheckUrl' => $this->backendUrl->getUrl('cleverreach/abandonedcart/automationcheckstatus'),
            'abandonedCartOverviewUrl' => $this->backendUrl->getUrl('cleverreach/content/abandonedcartrecords'),
        ];
    }
}
