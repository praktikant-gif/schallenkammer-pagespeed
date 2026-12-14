<?php

/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
namespace Wyomind\ElasticsearchCore\Helper;

use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;
use Magento\Framework\UrlInterface;
use Magento\Theme\Model\View\Design;
/**
 * Theme utilities
 */
class Theme extends AbstractHelper
{
    /**
     * Code of the theme used on the frontend
     * @var string
     */
    private $_themeModel = '';
    public $design;
    public function __construct(\Wyomind\ElasticsearchCore\Helper\Delegate $wyomind, Context $context)
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
        $this->_themeModel = $this->design->getDesignParams()['themeModel']->getCode();
        parent::__construct($context);
    }
    /**
     * Get the code of the theme used on the frontend
     * @return string
     */
    public function getThemeModel()
    {
        return $this->_themeModel;
    }
    /**
     * @param $storeId
     * @return string
     */
    public function getMediaBaseUrl($storeId)
    {
        return $this->_urlBuilder->getBaseUrl(['_scope' => $storeId, '_type' => UrlInterface::URL_TYPE_MEDIA]);
    }
}