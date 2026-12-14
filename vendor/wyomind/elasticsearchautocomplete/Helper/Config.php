<?php

/**
 * Copyright © 2018 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
namespace Wyomind\ElasticsearchAutocomplete\Helper;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;
use Magento\Store\Model\ScopeInterface;
/**
 * Class Config
 * @package \Wyomind\ElasticsearchAutocomplete\Helper
 */
class Config extends AbstractHelper
{
    /**
     * Did you mean enabled?
     */
    const XML_PATH_DIDYOUMEAN_ENABLE_SEARCH = "wyomind_elasticsearchautocomplete/settings/didyoumean/enable_search";
    /**
     * CMS pages search limit
     */
    const XML_PATH_CMS_SEARCH_LIMIT = "wyomind_elasticsearchautocomplete/settings/cms/search_limit";
    /**
     * Categories search limit
     */
    const XML_PATH_CATEGORY_SEARCH_LIMIT = "wyomind_elasticsearchautocomplete/settings/category/search_limit";
    /**
     * Highlight enabled?
     */
    const XML_PATH_ENABLE_HIGHLIGHT = "wyomind_elasticsearchautocomplete/settings/general/enable_highlight";
    const XML_PATH_LABELS = "wyomind_elasticsearchautocomplete/settings/general/labels";
    const XML_PATH_DEBUG_ENABLED = "wyomind_elasticsearchautocomplete/settings/enable_debug_mode";
    /**
     * @var ScopeConfigInterface
     */
    protected $_scopeConfig = null;
    /**
     * Config constructor.
     * @param Context $context
     */
    public function __construct(Context $context)
    {
        parent::__construct($context);
        $this->_scopeConfig = $context->getScopeConfig();
    }
    public function getLabels($store = null)
    {
        return $this->_scopeConfig->getValue(self::XML_PATH_LABELS, ScopeInterface::SCOPE_STORE, $store);
    }
    /**
     * Is the did you mean feature enabled?
     * @param int|null $store the store id
     * @return int 0 is not enabled, 1 if enabled
     */
    public function isDidYouMeanEnableSearch($store = null)
    {
        return $this->_scopeConfig->getValue(self::XML_PATH_DIDYOUMEAN_ENABLE_SEARCH, ScopeInterface::SCOPE_STORE, $store);
    }
    public function isDebugEnabled($store = null)
    {
        return $this->_scopeConfig->getValue(self::XML_PATH_DEBUG_ENABLED, ScopeInterface::SCOPE_STORE, $store);
    }
    /**
     * Get the configuration for ElasticsearchAutocomplete
     * @param int|null $store the store id
     * @return mixed the elasticsearchautocomplete config
     */
    public function getConfig($store = null)
    {
        return $this->_scopeConfig->getValue("wyomind_elasticsearchautocomplete/settings", ScopeInterface::SCOPE_STORE, $store);
    }
    /**
     * Get the number of pages to display in the search results page
     * @param int|null $store the store id
     * @return int the number of pages to display
     */
    public function getCmsPageSearchLimit($store = null)
    {
        return $this->_scopeConfig->getValue(self::XML_PATH_CMS_SEARCH_LIMIT, ScopeInterface::SCOPE_STORE, $store);
    }
    /**
     * Get the number of categories to display in the search results page
     * @param int|null $store the store id
     * @return int the number of categories to display
     */
    public function getCategoryPageSearchLimit($store = null)
    {
        return $this->_scopeConfig->getValue(self::XML_PATH_CATEGORY_SEARCH_LIMIT, ScopeInterface::SCOPE_STORE, $store);
    }
    /**
     * Is highlighting the search terms in results enabled?
     * @param int|null $store the store id
     * @return int 0 is not enabled, 1 if enabled
     */
    public function isHighlightEnabled($store = null)
    {
        return $this->_scopeConfig->getValue(self::XML_PATH_ENABLE_HIGHLIGHT, ScopeInterface::SCOPE_STORE, $store);
    }
}