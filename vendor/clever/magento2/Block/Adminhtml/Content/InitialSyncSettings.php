<?php

namespace CleverReach\CleverReachIntegration\Block\Adminhtml\Content;

use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Template;

/**
 * Class InitialSyncSettings
 *
 * @package CleverReach\CleverReachIntegration\Block\Adminhtml\Content
 */
class InitialSyncSettings extends Template
{
    /**
     * @var UrlInterface
     */
    private $backendUrl;

    /**
     * InitialSyncSettings constructor.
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
     * Set up values for InitialSyncSettings screen
     *
     * @return array<string, mixed>
     */
    public function getConfig(): array
    {
        return [
            'saveSettingsUrl' => $this->backendUrl->getUrl('cleverreach/settings/savesyncsettings'),
            'cancelUrl' => $this->backendUrl->getUrl('cleverreach/auth/uninstall')
        ];
    }
}
