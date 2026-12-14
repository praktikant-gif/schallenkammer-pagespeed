<?php

namespace CleverReach\CleverReachIntegration\Block\Adminhtml\Content;

use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Template;

/**
 * Class Refresh
 *
 * @package CleverReach\CleverReachIntegration\Block\Adminhtml\Content
 */
class Refresh extends Template
{
    /**
     * @var UrlInterface
     */
    private $backendUrl;

    /**
     * Refresh constructor.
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
     * @return string
     */
    public function getCheckStatusUrl(): string
    {
        return $this->backendUrl->getUrl('cleverreach/refresh/checkstatus');
    }
}
