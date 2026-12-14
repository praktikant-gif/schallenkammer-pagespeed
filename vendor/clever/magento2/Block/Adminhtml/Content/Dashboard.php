<?php

namespace CleverReach\CleverReachIntegration\Block\Adminhtml\Content;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Dashboard\Contracts\DeepLinks;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Template;

/**
 * Class Dashboard
 *
 * @package CleverReach\CleverReachIntegration\Block\Adminhtml\Content
 */
class Dashboard extends Template
{
    /**
     * @var UrlInterface
     */
    private $backendUrl;

    /**
     * Dashboard constructor.
     *
     * @param Template\Context $context
     * @param UrlInterface $backendUrl
     * @param mixed[] $data
     */
    public function __construct(
        Template\Context $context,
        UrlInterface $backendUrl,
        array $data
    ) {
        $this->backendUrl = $backendUrl;
        parent::__construct($context, $data);
    }

    /**
     * Sets up values for Dashboard tab.
     *
     * @return array<string, mixed>
     */
    public function getDashboardConfig(): array
    {
        return [
            'helpUrl' => __('https://support.cleverreach.de/hc/en-us'),
            'uninstallUrl' => $this->backendUrl->getUrl('cleverreach/auth/uninstall'),
            'retrySyncUrl' => $this->backendUrl->getUrl('cleverreach/dashboard/retry'),
            'redirectUrl' => $this->backendUrl->getUrl('cleverreach/dashboard/redirect'),
            'displaySupportParamsUrl' => $this->backendUrl->getUrl('cleverreach/support/display'),
            'updateSupportParamsUrl' => $this->backendUrl->getUrl('cleverreach/support/modify'),
            'statusCheckUrl' => $this->backendUrl->getUrl('cleverreach/import/checkstatus'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getDeepLinks(): array
    {
        return [
            'createNewsletterUrl' => DeepLinks::CLEVERREACH_NEW_MAILING_URL,
            'reportsUrl' => DeepLinks::CLEVERREACH_REPORTS_URL,
            'formsUrl' => DeepLinks::CLEVERREACH_EDIT_FORM_URL,
            'theaUrl' => DeepLinks::CLEVERREACH_AUTOMATION_URL,
            'emailsUrl' => DeepLinks::CLEVERREACH_MAILINGS_URL,
            'pushUrl' => 'https://www.cleverreach.com/en-de/push-magazin/?s=e-commerce'
        ];
    }
}
