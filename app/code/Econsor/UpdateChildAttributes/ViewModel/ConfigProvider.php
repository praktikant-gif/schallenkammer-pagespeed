<?php

namespace Econsor\UpdateChildAttributes\ViewModel;

use Econsor\UpdateChildAttributes\Helper\Config;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * Class AttributeProvider
 * @package Econsor\UpdateChildAttributes\ViewModel
 */
class ConfigProvider implements ArgumentInterface
{
    /**
     * @var Config
     */
    protected $config;

    /**
     * AttributeProvider constructor.
     * @param Config $config
     */
    public function __construct(
        Config $config
    )
    {
        $this->config = $config;
    }

    /**
     * @return array
     */
    public function getAttributes()
    {
        return $this->config->getAttributes();
    }

    /**
     * @return bool
     */
    public function getIsEnabled()
    {
        return $this->config->isEnabled();
    }
}
