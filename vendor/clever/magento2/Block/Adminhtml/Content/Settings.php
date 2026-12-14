<?php

namespace CleverReach\CleverReachIntegration\Block\Adminhtml\Content;

use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Template;

/**
 * Class Settings
 *
 * @package CleverReach\CleverReachIntegration\Block\Adminhtml\Content
 */
class Settings extends Template
{
    /**
     * @var UrlInterface
     */
    private $backendUrl;

    /**
     * Setting constructor.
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
        $this->backendUrl = $backendUrl;

        parent::__construct($context, $data);
    }

    /**
     * Sets up values for sync settings tab.
     *
     * @return array<string, mixed>
     */
    public function getConfig(): array
    {
        return [
            'saveSettingsUrl' => $this->backendUrl->getUrl('cleverreach/settings/savesyncsettings'),
            'fetchSettingsUrl' => $this->backendUrl->getUrl('cleverreach/settings/getsyncsettings'),
            'retrySecondarySyncUrl' => $this->backendUrl->getUrl('cleverreach/settings/reforcesync'),
            'checkSecondarySyncUrl' => $this->backendUrl->getUrl('cleverreach/settings/checksecondarysyncstatus'),
            'importOlderUrl' => $this->backendUrl->getUrl('cleverreach/settings/includeolder'),
            'checkImportOlderUrl' => $this->backendUrl->getUrl('cleverreach/settings/checkordersbeforedatesyncstatus'),
            'getIntervalSettingsUrl' => $this->backendUrl->getUrl('cleverreach/settings/getintervalsettings'),
        ];
    }
}
