<?php

/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
namespace Wyomind\ElasticsearchCore\Helper;

use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;
/**
 * Class Design
 * @package Wyomind\ElasticsearchCore\Helper
 */
class Design extends AbstractHelper
{
    public $_configHelper = null;
    public function __construct(\Wyomind\ElasticsearchCore\Helper\Delegate $wyomind, Context $context)
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
        parent::__construct($context);
    }
    /**
     * @param null $store
     * @return mixed
     */
    public function getLoaderImage($store = null)
    {
        return $this->_configHelper->getLoaderImage($store);
    }
    /**
     * @param null $store
     * @return mixed
     */
    public function getPrimaryColor($store = null)
    {
        return $this->_configHelper->getDesignPrimaryColor($store);
    }
    /**
     * @param null $store
     * @return mixed
     */
    public function getSecondaryColor($store = null)
    {
        return $this->_configHelper->getDesignSecondaryColor($store);
    }
    /**
     * @param null $store
     * @return mixed
     */
    public function getBackgroundPrimaryColor($store = null)
    {
        return $this->_configHelper->getDesignBackgroundPrimaryColor($store);
    }
    /**
     * @param null $store
     * @return mixed
     */
    public function getBackgroundSecondaryColor($store = null)
    {
        return $this->_configHelper->getDesignBackgroundSecondaryColor($store);
    }
    /**
     * @param null $store
     * @return mixed
     */
    public function getOverlayEnabled($store = null)
    {
        return $this->_configHelper->getDesignOverlayEnable($store);
    }
    /**
     * @param null $store
     * @return mixed
     */
    public function getTransitionEnabled($store = null)
    {
        return $this->_configHelper->getDesignTransitionEnable($store);
    }
    /**
     * @param null $store
     * @return mixed
     */
    public function getTransitionDuration($store = null)
    {
        return $this->_configHelper->getDesignTransitionDuration($store);
    }
    /**
     * @param null $store
     * @return mixed
     */
    public function getBlurEnabled($store = null)
    {
        return $this->_configHelper->getDesignBlurEnable($store);
    }
    /**
     * @param $hex
     * @param $steps
     * @return string
     */
    public function adjustBrightness($hex, $steps)
    {
        $steps = max(-255, min(255, $steps));
        $hex = str_replace('#', '', $hex);
        if (strlen($hex) == 3) {
            $hex = str_repeat(substr($hex, 0, 1), 2) . str_repeat(substr($hex, 1, 1), 2) . str_repeat(substr($hex, 2, 1), 2);
        }
        $color_parts = str_split($hex, 2);
        $return = '#';
        foreach ($color_parts as $color) {
            $color = hexdec($color);
            $color = max(0, min(255, $color + $steps));
            $return .= str_pad(dechex($color), 2, '0', STR_PAD_LEFT);
        }
        return $return;
    }
}