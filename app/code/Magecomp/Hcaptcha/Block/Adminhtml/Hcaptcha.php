<?php

namespace Magecomp\Hcaptcha\Block\Adminhtml;

use Magento\Framework\View\Element\Template;
use Magecomp\Hcaptcha\Model\Config;

class Hcaptcha extends Template
{
    /**
     * @var array
     */
    private $data;

    /**
     * @var Config
     */
    private $config;

    /**

     * @param Template\Context $context
     * @param Config $config
     * @param array $data
     */
    public function __construct(
        Template\Context $context,
        Config $config,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->data = $data;
        $this->config = $config;
    }

    /**

     * @return string
     */
    public function getPublicKey()
    {
        return $this->config->getPublicKey();
    }

    /**
     * Get backend theme
     * @return string
     */
    public function getTheme()
    {
        return $this->config->getBackendTheme();
    }

    /**
     * Get backend size
     * @return string
     */
    public function getSize()
    {
        return $this->config->getBackendSize();
    }

    /**

     * @return bool
     */
    public function canDisplayCaptcha()
    {
        return $this->config->isEnabledBackend();
    }
}
