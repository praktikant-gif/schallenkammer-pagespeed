<?php

/**
 * Copyright © 2019 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
namespace Wyomind\ElasticsearchLayeredNavigation\Helper;

use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory;
use Magento\Framework\App\Helper\Context;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\Store\Model\ScopeInterface;
/**
 * Config helper : retrieve all config information
 * @package Wyomind\ElasticsearchLayeredNavigation\Helper
 */
class Config extends \Magento\Framework\App\Helper\AbstractHelper
{
    const XML_PATH_CATALOG_FRONTEND_GRID_PER_PAGE = "catalog/frontend/grid_per_page";
    const XML_PATH_CATALOG_FRONTEND_LIST_PER_PAGE = "catalog/frontend/list_per_page";
    const XML_PATH_WELN_SETTINGS_URLS = "wyomind_elasticsearchlayerednavigation/settings/urls";
    const XML_PATH_WELN_SETTINGS_DISPLAY = "wyomind_elasticsearchlayerednavigation/settings/display/";
    const XML_PATH_LABELS = "wyomind_elasticsearchlayerednavigation/settings/display/labels";
    const XML_PATH_SETTINGS = "wyomind_elasticsearchlayerednavigation/settings";
    /* DEBUG */
    const DEBUG_ENABLED = "/enable_debug_mode";
    /* DISPLAY */
    const USE_MODULE_RENDERING = "/use_module_rendering";
    /* URLS */
    const ENABLE_ATTRIBUTE_CODE = "/enable_attribute_code";
    const URLS_STYLE = "/style";
    const URLS_MAGEWORX_PARAM = "/mageworx_param";
    const URLS_ATTRIBUTE_IDENTIFIER = "/attribute_identifier";
    const MAGEWORX = "MAGEWORX";
    const NATIVE = "NATIVE";
    const CODE = "CODE";
    const LABEL = "LABEL";
    /* PRODUCTS LISTING */
    const SEARCH_AUTO_REFRESH = "/listing/enable_auto_refresh";
    const UPDATE_SEARCH_TERM = "/listing/update_search_term";
    const ADD_TO_COMPARE_ENABLE = "/listing/enable_addtocompare";
    const AJAX_CART_ENABLE = "/listing/enable_ajaxcart";
    const RATING_SORT_ENABLE = "/listing/enable_rating_sort";
    /* HIGHLIGHT */
    const DISPLAY_HIGHLIGHT_ENABLE = "/highlight/enable";
    /* LAYER UPDATE */
    const LAYER_UPDATE_HIDE_ONE_VALUE = "/layer/update/hide_one_value";
    const LAYER_UPDATE_ENABLED = "/layer/update/enable";
    const LAYER_UPDATE_METHOD = "/layer/update/method";
    const LAYER_UPDATE_SORTING = "/layer/update/sorting";
    /* LAYER */
    const STICKY_LAYER_ENABLED = "/layer/sticky";
    const DISPLAY_INPUT_BOXES_PRICE_FILTER = "/layer/sliders/display_input_boxes_price_filter";
    const ENABLE_BREADCRUMB = "/layer/breadcrumb/enable";
    const ENABLE_MERGE_VALUES = "/layer/breadcrumb/merge_values";
    const ATTRIBUTES_TOP_LAYER = "/layer/top/attributes";
    const ATTRIBUTES_LEFT_LAYER = "/layer/left/attributes";
    const ATTRIBUTES_RIGHT_LAYER = "/layer/right/attributes";
    const ATTRIBUTES_MOBILE_LAYER = "/layer/mobile/attributes";
    /* SCROLLING */
    const INFINITE_SCROLL_ENABLE = "/scrolling/enable";
    const INFINITE_SCROLL_STEP = "/scrolling/step";
    const INFINITE_SCROLL_AUTOMATIC = "/scrolling/automatic";
    const INFINITE_SCROLL_OFFSET = "/scrolling/offset";
    const INFINITE_SCROLL_END_OF_LIST = "/scrolling/end_of_list";
    const SEO_CATEGORY_URL_SUFFIX = "catalog/seo/category_url_suffix";
    const CATALOG_FRONTEND_DEFAULT_SORT_BY = "catalog/frontend/default_sort_by";
    /**
     * @var CollectionFactory
     */
    protected $categoryCollectionFactory;
    /**
     * @var \Magento\Framework\App\Config\ScopeConfigInterface|null
     */
    private $_scopeConfig = null; 
	public $_serializer;
	
    protected $getFilterableAttributesCache = [];
    public function __construct(\Wyomind\ElasticsearchLayeredNavigation\Helper\Delegate $wyomind, Context $context, CollectionFactory $categoryCollectionFactory)
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
        parent::__construct($context);
        $this->_scopeConfig = $context->getScopeConfig();
        $this->categoryCollectionFactory = $categoryCollectionFactory;
    }
    /**
     * @param null $store
     * @return mixed
     */
    public function getEaConfig($store = null)
    {
        return $this->_scopeConfig->getValue("wyomind_elasticsearchautocomplete/settings", ScopeInterface::SCOPE_STORE, $store);
    }
    public function getRenderingMode($store = null)
    {
        return $this->_scopeConfig->getValue(self::XML_PATH_WELN_SETTINGS_DISPLAY . self::USE_MODULE_RENDERING, ScopeInterface::SCOPE_STORE, $store) ? 'module' : 'magento';
    }
    public function getUrlEnableAttributeCodes($store = null)
    {
        return $this->_scopeConfig->getValue(self::XML_PATH_WELN_SETTINGS_URLS . self::ENABLE_ATTRIBUTE_CODE, ScopeInterface::SCOPE_STORE, $store);
    }
    public function useMageworxUrlsStyle($store = null)
    {
        return self::MAGEWORX == $this->_scopeConfig->getValue(self::XML_PATH_WELN_SETTINGS_URLS . self::URLS_STYLE, ScopeInterface::SCOPE_STORE, $store);
    }
    public function getMageworxUrlParam($store = null)
    {
        return $this->_scopeConfig->getValue(self::XML_PATH_WELN_SETTINGS_URLS . self::URLS_MAGEWORX_PARAM, ScopeInterface::SCOPE_STORE, $store);
    }
    public function getAttributeIdentifier($store = null)
    {
        return $this->_scopeConfig->getValue(self::XML_PATH_WELN_SETTINGS_URLS . self::URLS_ATTRIBUTE_IDENTIFIER, ScopeInterface::SCOPE_STORE, $store);
    }
    /**
     * @param $type
     * @param null $store
     * @return mixed
     */
    public function getSEOCategoryUrlSuffix($store = null)
    {
        return $this->_scopeConfig->getValue(self::SEO_CATEGORY_URL_SUFFIX, ScopeInterface::SCOPE_STORE, $store);
    }
    public function getCatalogDefaultSortBy($store = null)
    {
        return $this->_scopeConfig->getValue(self::CATALOG_FRONTEND_DEFAULT_SORT_BY, ScopeInterface::SCOPE_STORE, $store);
    }
    /**
     * @param $type
     * @param null $store
     * @return mixed
     */
    public function isLayerHideOneValue($type, $store = null)
    {
        return $this->_scopeConfig->getValue(self::XML_PATH_WELN_SETTINGS_DISPLAY . $type . self::LAYER_UPDATE_HIDE_ONE_VALUE, ScopeInterface::SCOPE_STORE, $store);
    }
    /**
     * @param $type
     * @param null $store
     * @return mixed
     */
    public function isLayerUpdateEnabled($type, $store = null)
    {
        return $this->_scopeConfig->getValue(self::XML_PATH_WELN_SETTINGS_DISPLAY . $type . self::LAYER_UPDATE_ENABLED, ScopeInterface::SCOPE_STORE, $store);
    }
    /**
     * @param $type
     * @param null $store
     * @return mixed
     */
    public function isStickyLayerEnabled($type, $store = null)
    {
        return $this->_scopeConfig->getValue(self::XML_PATH_WELN_SETTINGS_DISPLAY . $type . self::STICKY_LAYER_ENABLED, ScopeInterface::SCOPE_STORE, $store);
    }
    /**
     * @param $type
     * @param null $store
     * @return mixed
     */
    public function getLayerUpdateMethod($type, $store = null)
    {
        return $this->_scopeConfig->getValue(self::XML_PATH_WELN_SETTINGS_DISPLAY . $type . self::LAYER_UPDATE_METHOD, ScopeInterface::SCOPE_STORE, $store);
    }
    /**
     * @param $type
     * @param null $store
     * @return mixed
     */
    public function getLayerUpdateSorting($type, $store = null)
    {
        return $this->_scopeConfig->getValue(self::XML_PATH_WELN_SETTINGS_DISPLAY . $type . self::LAYER_UPDATE_SORTING, ScopeInterface::SCOPE_STORE, $store);
    }
    /**
     * @param null $store
     * @return mixed
     */
    public function getConfig($store = null)
    {
        return $this->_scopeConfig->getValue(self::XML_PATH_SETTINGS, ScopeInterface::SCOPE_STORE, $store);
    }
    public function isDebugEnabled($store = null)
    {
        return $this->_scopeConfig->getValue(self::XML_PATH_SETTINGS . self::DEBUG_ENABLED, ScopeInterface::SCOPE_STORE, $store);
    }
    /**
     * @param null $store
     * @return mixed
     */
    public function getLabels($store = null)
    {
        return $this->_scopeConfig->getValue(self::XML_PATH_LABELS, ScopeInterface::SCOPE_STORE, $store);
    }
    /**
     * Get the number of products to display per page
     * @param null $store
     * @return array
     */
    public function getPerPageDefaultValue($store = null)
    {
        return ['grid' => $this->_scopeConfig->getValue(self::XML_PATH_CATALOG_FRONTEND_GRID_PER_PAGE, ScopeInterface::SCOPE_STORE, $store), 'list' => $this->_scopeConfig->getValue(self::XML_PATH_CATALOG_FRONTEND_LIST_PER_PAGE, ScopeInterface::SCOPE_STORE, $store)];
    }
    /**
     * Is the infinite scroll enabled
     * @param $type category/search
     * @param null $store
     * @return mixed
     */
    public function isInfiniteScrollEnabled($type, $store = null)
    {
        return $this->_scopeConfig->getValue(self::XML_PATH_WELN_SETTINGS_DISPLAY . $type . self::INFINITE_SCROLL_ENABLE, ScopeInterface::SCOPE_STORE, $store);
    }
    /**
     * @param $type
     * @param null $store
     * @return mixed
     */
    public function isBreadcrumbEnabled($type, $additionalClass = "top", $store = null)
    {
        $top = $additionalClass == "top" && $this->_scopeConfig->getValue(self::XML_PATH_WELN_SETTINGS_DISPLAY . $type . self::ENABLE_BREADCRUMB, ScopeInterface::SCOPE_STORE, $store);
        $left = $additionalClass == "left" && !$this->_scopeConfig->getValue(self::XML_PATH_WELN_SETTINGS_DISPLAY . $type . self::ENABLE_BREADCRUMB, ScopeInterface::SCOPE_STORE, $store);
        return $additionalClass == "mobile" || $top || $left;
    }
    public function isMergeValuesEnabled($type, $store = null)
    {
        return $this->_scopeConfig->getValue(self::XML_PATH_WELN_SETTINGS_DISPLAY . $type . self::ENABLE_MERGE_VALUES, ScopeInterface::SCOPE_STORE, $store);
    }
    public function isBreadcrumbEnabledTop($type, $store = null)
    {
        return $this->_scopeConfig->getValue(self::XML_PATH_WELN_SETTINGS_DISPLAY . $type . self::ENABLE_BREADCRUMB, ScopeInterface::SCOPE_STORE, $store);
    }
    /**
     * Is the ajax cart enabled
     * @param $type category/search
     * @param null $store
     * @return mixed
     */
    public function isAjaxCartEnabled($type, $store = null)
    {
        return $this->_scopeConfig->getValue(self::XML_PATH_WELN_SETTINGS_DISPLAY . $type . self::AJAX_CART_ENABLE, ScopeInterface::SCOPE_STORE, $store);
    }
    /**
     * @param null $store
     * @return mixed
     */
    public function isAutoRefreshEnabled($store = null)
    {
        return $this->_scopeConfig->getValue(self::XML_PATH_WELN_SETTINGS_DISPLAY . "search" . self::SEARCH_AUTO_REFRESH, ScopeInterface::SCOPE_STORE, $store);
    }
    /**
     * @param null $store
     * @return mixed
     */
    public function getUpdateSearchTerm($store = null)
    {
        return $this->_scopeConfig->getValue(self::XML_PATH_WELN_SETTINGS_DISPLAY . "search" . self::UPDATE_SEARCH_TERM, ScopeInterface::SCOPE_STORE, $store);
    }
    /**
     * Is the sort on ratings enabled
     * @param $type category/search
     * @param null $store
     * @return mixed
     */
    public function isRatingSortEnabled($type, $store = null)
    {
        return $this->_scopeConfig->getValue(self::XML_PATH_WELN_SETTINGS_DISPLAY . $type . self::RATING_SORT_ENABLE, ScopeInterface::SCOPE_STORE, $store);
    }
    /**
     * Infinite Scroll step (number of products to load for each scroll step)
     * @param $type
     * @param null $store
     * @return mixed
     */
    public function getInfiniteScrollStep($type, $store = null)
    {
        return $this->_scopeConfig->getValue(self::XML_PATH_WELN_SETTINGS_DISPLAY . $type . self::INFINITE_SCROLL_STEP, ScopeInterface::SCOPE_STORE, $store);
    }
    /**
     * Is Infinite Scroll Automatic?
     * @param $type
     * @param null $store
     * @return mixed
     */
    public function isInfiniteScrollAutomatic($type, $store = null)
    {
        return $this->_scopeConfig->getValue(self::XML_PATH_WELN_SETTINGS_DISPLAY . $type . self::INFINITE_SCROLL_AUTOMATIC, ScopeInterface::SCOPE_STORE, $store);
    }
    /**
     * Should we display a "Add To Compare" button?
     * @param $type
     * @param null $store
     * @return mixed
     */
    public function isAddToCompareEnabled($type, $store = null)
    {
        return $this->_scopeConfig->getValue(self::XML_PATH_WELN_SETTINGS_DISPLAY . $type . self::ADD_TO_COMPARE_ENABLE, ScopeInterface::SCOPE_STORE, $store);
    }
    /**
     * Get the infinite scroll offset (limit from which the infinite scroll is triggered when scrolling down)
     * @param $type category/search
     * @param null $store
     * @return mixed
     */
    public function getInfiniteScrollOffset($type, $store = null)
    {
        return $this->_scopeConfig->getValue(self::XML_PATH_WELN_SETTINGS_DISPLAY . $type . self::INFINITE_SCROLL_OFFSET, ScopeInterface::SCOPE_STORE, $store);
    }
    /**
     * @param string $type
     * @param null $store
     * @return mixed
     */
    public function getInfiniteScrollDisplayEndOfList($type, $store = null)
    {
        return $this->_scopeConfig->getValue(self::XML_PATH_WELN_SETTINGS_DISPLAY . $type . self::INFINITE_SCROLL_END_OF_LIST, ScopeInterface::SCOPE_STORE, $store);
    }
    /**
     * Should we display the inputs for the price filters
     * @param string $type category/search
     * @param null $store
     * @return mixed
     */
    public function displayInputBoxesForPriceFilter($type, $store = null)
    {
        return $this->_scopeConfig->getValue(self::XML_PATH_WELN_SETTINGS_DISPLAY . $type . self::DISPLAY_INPUT_BOXES_PRICE_FILTER, ScopeInterface::SCOPE_STORE, $store);
    }
    /**
     * @param null $store
     * @return mixed
     */
    public function isHighlightEnabled($store = null)
    {
        return $this->_scopeConfig->getValue(self::XML_PATH_WELN_SETTINGS_DISPLAY . "search" . self::DISPLAY_HIGHLIGHT_ENABLE, ScopeInterface::SCOPE_STORE, $store);
    }
    public function getFilterableAttributesSimple()
    {
        return array_merge($this->getFilterableAttributes("category"), $this->getFilterableAttributes("search"));
    }
    /**
     * Get the product attributes used for the display of the layers
     * @param string $type category/search
     * @param null $store
     * @return string
     */
    public function getFilterableAttributesJson($type, $store = null, $category = null)
    {
        $dataTop = $this->_scopeConfig->getValue(self::XML_PATH_WELN_SETTINGS_DISPLAY . $type . self::ATTRIBUTES_TOP_LAYER, ScopeInterface::SCOPE_STORE, $store);
        if ($category && $category->getData('top_layer_use_store_config') === "0") {
            $dataTop = $category->getData('top_layer');
        }
        if (!$dataTop) {
            $dataTop = "[]";
        }
        $top = $this->_serializer->unserialize($dataTop);
        $newTop = [];
        foreach ($top as $uid => $filter) {
            if (isset($newTop[$filter['position']])) {
                $filter['position'] += 1;
            }
            $newTop[$filter['position']] = [$filter['attribute_code'], (int) ($filter['show_results_count'] ?? 0), (int) ($filter['show_more_less'] ?? 0), (int) ($filter['show_more_less_nb_values'] ?? 5), (int) ($filter['show_layer_filter'] ?? 0), (int) ($filter['closed'] ?? 0), (int) ($filter['generate_url'] ?? 0), (int) ($filter['no_follow'] ?? 0)];
        }
        ksort($newTop);
        $dataLeft = $this->_scopeConfig->getValue(self::XML_PATH_WELN_SETTINGS_DISPLAY . $type . self::ATTRIBUTES_LEFT_LAYER, ScopeInterface::SCOPE_STORE, $store);
        if ($category && $category->getData('left_layer_use_store_config') === "0") {
            $dataLeft = $category->getData('left_layer');
        }
        if (!$dataLeft) {
            $dataLeft = "[]";
        }
        $left = $this->_serializer->unserialize($dataLeft);
        $newLeft = [];
        foreach ($left as $uid => $filter) {
            if (isset($newLeft[$filter['position']])) {
                $filter['position'] += 1;
            }
            $newLeft[$filter['position']] = [$filter['attribute_code'], (int) ($filter['show_results_count'] ?? 0), (int) ($filter['show_more_less'] ?? 0), (int) ($filter['show_more_less_nb_values'] ?? 5), (int) ($filter['show_layer_filter'] ?? 0), (int) ($filter['closed'] ?? 0), (int) ($filter['generate_url'] ?? 0), (int) ($filter['no_follow'] ?? 0)];
        }
        ksort($newLeft);
        $dataRight = $this->_scopeConfig->getValue(self::XML_PATH_WELN_SETTINGS_DISPLAY . $type . self::ATTRIBUTES_RIGHT_LAYER, ScopeInterface::SCOPE_STORE, $store);
        if ($category && $category->getData('right_layer_use_store_config') === "0") {
            $dataRight = $category->getData('right_layer');
        }
        if (!$dataRight) {
            $dataRight = "[]";
        }
        $right = $this->_serializer->unserialize($dataRight);
        $newRight = [];
        foreach ($right as $uid => $filter) {
            if (isset($newRight[$filter['position']])) {
                $filter['position'] += 1;
            }
            $newRight[$filter['position']] = [$filter['attribute_code'], (int) ($filter['show_results_count'] ?? 0), (int) ($filter['show_more_less'] ?? 0), (int) ($filter['show_more_less_nb_values'] ?? 5), (int) ($filter['show_layer_filter'] ?? 0), (int) ($filter['closed'] ?? 0), (int) ($filter['generate_url'] ?? 0), (int) ($filter['no_follow'] ?? 0)];
        }
        ksort($newRight);
        $dataMobile = $this->_scopeConfig->getValue(self::XML_PATH_WELN_SETTINGS_DISPLAY . $type . self::ATTRIBUTES_MOBILE_LAYER, ScopeInterface::SCOPE_STORE, $store);
        if ($category && $category->getData('mobile_layer_use_store_config') === "0") {
            $dataMobile = $category->getData('mobile_layer');
        }
        if (!$dataMobile) {
            $dataMobile = "[]";
        }
        $mobile = $this->_serializer->unserialize($dataMobile);
        $newMobile = [];
        foreach ($mobile as $uid => $filter) {
            if (isset($newRight[$filter['position']])) {
                $filter['position'] += 1;
            }
            $newMobile[$filter['position']] = [$filter['attribute_code'], (int) ($filter['show_results_count'] ?? 0), (int) ($filter['show_more_less'] ?? 0), (int) ($filter['show_more_less_nb_values'] ?? 5), (int) ($filter['show_layer_filter'] ?? 0), (int) ($filter['closed'] ?? 0), (int) ($filter['generate_url'] ?? 0), (int) ($filter['no_follow'] ?? 0)];
        }
        ksort($newMobile);
        return json_encode(["top" => $newTop, "left" => $newLeft, "right" => $newRight, "mobile" => $newMobile]);
    }
    public function getFilterableAttributes($type, $store = null)
    {
        $md5 = "md5";
        if (isset($this->getFilterableAttributesCache[$md5($type . $store ?? "")])) {
            return $this->getFilterableAttributesCache[$md5($type . $store ?? "")];
        }
        $filterableAttributes = [];
        $dataTop = $this->_scopeConfig->getValue(self::XML_PATH_WELN_SETTINGS_DISPLAY . $type . self::ATTRIBUTES_TOP_LAYER, ScopeInterface::SCOPE_STORE, $store);
        if (!$dataTop) {
            $dataTop = "[]";
        }
        $top = $this->_serializer->unserialize($dataTop);
        foreach ($top as $uid => $filter) {
            if (!in_array($filter['attribute_code'], $filterableAttributes)) {
                $filterableAttributes[] = $filter['attribute_code'];
            }
        }
        $dataLeft = $this->_scopeConfig->getValue(self::XML_PATH_WELN_SETTINGS_DISPLAY . $type . self::ATTRIBUTES_LEFT_LAYER, ScopeInterface::SCOPE_STORE, $store);
        if (!$dataLeft) {
            $dataLeft = "[]";
        }
        $left = $this->_serializer->unserialize($dataLeft);
        foreach ($left as $uid => $filter) {
            if (!in_array($filter['attribute_code'], $filterableAttributes)) {
                $filterableAttributes[] = $filter['attribute_code'];
            }
        }
        $dataRight = $this->_scopeConfig->getValue(self::XML_PATH_WELN_SETTINGS_DISPLAY . $type . self::ATTRIBUTES_RIGHT_LAYER, ScopeInterface::SCOPE_STORE, $store);
        if (!$dataRight) {
            $dataRight = "[]";
        }
        $right = $this->_serializer->unserialize($dataRight);
        foreach ($right as $uid => $filter) {
            if (!in_array($filter['attribute_code'], $filterableAttributes)) {
                $filterableAttributes[] = $filter['attribute_code'];
            }
        }
        $dataMobile = $this->_scopeConfig->getValue(self::XML_PATH_WELN_SETTINGS_DISPLAY . $type . self::ATTRIBUTES_MOBILE_LAYER, ScopeInterface::SCOPE_STORE, $store);
        if (!$dataMobile) {
            $dataMobile = "[]";
        }
        $mobile = $this->_serializer->unserialize($dataMobile);
        foreach ($mobile as $uid => $filter) {
            if (!in_array($filter['attribute_code'], $filterableAttributes)) {
                $filterableAttributes[] = $filter['attribute_code'];
            }
        }
        if ($type == "category") {
            $types = ['top', 'left', 'right', 'mobile'];
            /** @var \Magento\Catalog\Model\ResourceModel\Category\Collection $categoryCollection */
            $categoryCollection = $this->categoryCollectionFactory->create();
            $categoryCollection->setStoreId($store);
            $categoryCollection->addAttributeToSelect("name");
            foreach ($types as $type) {
                $categoryCollection->addAttributeToSelect($type . "_layer_use_store_config");
                $categoryCollection->addAttributeToSelect($type . "_layer_enable");
                $categoryCollection->addAttributeToSelect($type . "_layer");
            }
            foreach ($categoryCollection as $category) {
                foreach ($types as $type) {
                    if ($category->getData($type . "_layer_use_store_config") === "0") {
                        // not using config settings
                        if ($category->getData($type . "_layer_enable") === "1") {
                            // layer enabled
                            $layers = $category->getData($type . "_layer");
                            if ($layers != null) {
                                $layers = json_decode($layers, true);
                                foreach ($layers as $layer) {
                                    $filterableAttributes[] = $layer['attribute_code'];
                                }
                            }
                        }
                    }
                }
            }
        }
        $filterableAttributes = array_unique($filterableAttributes);
        $this->getFilterableAttributesCache[$md5($type . $store ?? "")] = $filterableAttributes;
        return $filterableAttributes;
    }
}