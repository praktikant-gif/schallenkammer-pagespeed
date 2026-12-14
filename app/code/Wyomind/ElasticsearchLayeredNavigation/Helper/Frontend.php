<?php

/**
 * Copyright © 2019 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
/**
 * Created by PhpStorm.
 * User: Paul
 * Date: 20/11/2019
 * Time: 11:02
 */
namespace Wyomind\ElasticsearchLayeredNavigation\Helper;

use Magento\Customer\Model\Session;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\Response\Http;
use Magento\Store\Model\StoreManager;
use Wyomind\ElasticsearchCore\Helper\Currency;
use Wyomind\ElasticsearchCore\Helper\Data;
use Wyomind\ElasticsearchCore\Helper\Tax;
use Wyomind\Framework\Helper\Module;
class Frontend extends \Magento\Framework\App\Helper\AbstractHelper
{
    /**
     * @var array
     */
    private $result = null;
    private $seoCategoryUrlSuffix = ".html";
    private $alreadyProcessed = false;
	public $dataHelper;
	public $categoryHelper;
	public $toolbarHelper;
	public $configHelper;
	public $taxHelper;
	public $request;
	public $response;
	public $storeManager;
	public $customerSession;
	public $framework;
	public $currencyHelper;
	
    public function __construct(\Wyomind\ElasticsearchLayeredNavigation\Helper\Delegate $wyomind)
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
        $this->seoCategoryUrlSuffix = $this->configHelper->getSEOCategoryUrlSuffix($this->storeManager->getStore()->getId());
    }
    public function setResult($result)
    {
        $this->result = $result;
    }
    public function isAmastyLandingPage()
    {
        return $this->request->getParam('page_id') && $this->framework->moduleIsEnabled('Amasty_Xlanding');
    }
    public function isWyomindShopByBrand()
    {
        return $this->request->getParam('brand_id') && $this->framework->moduleIsEnabled('Wyomind_ShopByBrand');
    }
    public function setAlreadyProcessed($processed)
    {
        $this->alreadyProcessed = $processed;
    }
    public function isAlreadyProcessed()
    {
        return $this->alreadyProcessed;
    }
    /**
     * @param $blockType
     * @return array
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function getResult($blockType)
    {
        if ($this->result == null) {
            $storeId = $this->dataHelper->getCurrentStoreId();
            $storeCode = $this->dataHelper->getCurrentStoreCode();
            $searchTerm = "";
            $params = $this->request->getParams();
            //filter_input_array(INPUT_GET);
            foreach ($params as $key => $value) {
                $params[$key] = str_replace($this->configHelper->getSEOCategoryUrlSuffix($storeId), '', $params[$key]);
            }
            if (isset($params['q']) && $params['q'] !== null) {
                $searchTerm = $params['q'];
            }
            $currentCategory = $this->categoryHelper->getCurrentCategoryId();
            $currentOrder = $this->toolbarHelper->getCurrentOrder($blockType);
            $currentDirection = $this->toolbarHelper->getCurrentDirection($blockType);
            $isInfiniteScrollEnabled = $this->configHelper->isInfiniteScrollEnabled($blockType, $storeId);
            $infiniteScrollStep = $this->configHelper->getInfiniteScrollStep($blockType, $storeId);
            $isHighlightEnabled = $this->configHelper->isHighlightEnabled($storeId);
            $currentPerPage = $this->toolbarHelper->getCurrentPerPage();
            $layerUpdateSorting = $this->configHelper->getLayerUpdateSorting($blockType, $storeId);
            $size = $isInfiniteScrollEnabled ? $infiniteScrollStep : $currentPerPage;
            $from = 0;
            if (!$isInfiniteScrollEnabled && isset($params['page']) && $params['page'] !== null) {
                $from = ($params['page'] - 1) * $size;
            }
            try {
                $config = new \Wyomind\ElasticsearchCore\Helper\Autocomplete\Config($storeCode);
                $configData = $config->getData();
                $client = new \Wyomind\ElasticsearchCore\Model\Client($config);
                $client->init($storeCode);
                $cache = new \Wyomind\ElasticsearchCore\Helper\Cache\FileSystem();
                $synonymsHelper = new \Wyomind\ElasticsearchCore\Helper\Synonyms();
                $searchTerm = trim($searchTerm);
                $requester = new \Wyomind\ElasticsearchCore\Helper\Requester($client, $config, $cache, $synonymsHelper);
                if (isset($configData['display_outofstock_products'])) {
                    $requester->setDisplayOutofstockProducts($configData['display_outofstock_products']);
                }
                if (isset($configData['use_category_url'])) {
                    $requester->setUseCategoryUrl($configData['use_category_url']);
                }
                if (isset($params['searchField']) && $params['searchField'] != "") {
                    $requester->setProductSearchField($params['searchField']);
                }
                if (!isset($customerGroupId)) {
                    if ($this->customerSession->isLoggedIn()) {
                        $customerGroupId = $this->customerSession->getCustomer()->getGroupId();
                    } else {
                        $customerGroupId = 0;
                    }
                }
                $filterableAttributes = json_decode($this->configHelper->getFilterableAttributesJson($blockType, $storeId, $this->categoryHelper->getCurrentCategory()), true);
                $aggs = [];
                foreach ($filterableAttributes['left'] as $att) {
                    $aggs[] = $att[0];
                }
                foreach ($filterableAttributes['right'] as $att) {
                    $aggs[] = $att[0];
                }
                foreach ($filterableAttributes['top'] as $att) {
                    $aggs[] = $att[0];
                }
                foreach ($filterableAttributes['mobile'] as $att) {
                    $aggs[] = $att[0];
                }
                $requester->setBucketsToBuild(array_unique($aggs));
                $filters = $this->getFilters();
                $requester->setDebug($this->configHelper->isDebugEnabled($storeId));
                if ($this->isWyomindShopByBrand()) {
                    $brandId = $this->request->getParam('brand_id');
                    $objectManager = ObjectManager::getInstance();
                    $brandsHelper = $objectManager->get('Wyomind\\ShopByBrand\\Helper\\Brands');
                    $ids = $brandsHelper->getProductsIds($brandId);
                    if (!count($ids)) {
                        $ids = [-1];
                    }
                    $this->result = $requester->getProducts($storeCode, $customerGroupId, -1, '', $from, $size, $currentOrder, $currentDirection, $filters, true, true, $isHighlightEnabled, $layerUpdateSorting, false, $ids);
                } elseif ($this->isAmastyLandingPage()) {
                    $pageId = $this->request->getParam('page_id');
                    $objectManager = ObjectManager::getInstance();
                    $pageModel = $objectManager->get('Amasty\\Xlanding\\Model\\Page');
                    $indexPositionData = $objectManager->get('Amasty\\Xlanding\\Model\\Page\\Product\\IndexDataProvider');
                    $ids = $indexPositionData->getProductPositionData($pageModel->load($pageId), $this->storeManager->getStore()->getId());
                    $ids = array_flip($ids);
                    if (!count($ids)) {
                        $ids = [0];
                    }
                    $this->result = $requester->getProducts($storeCode, $customerGroupId, -1, '', $from, $size, $currentOrder, $currentDirection, $filters, true, true, $isHighlightEnabled, $layerUpdateSorting, false, $ids);
                } else {
                   
                    $this->result = $requester->getProducts($storeCode, $customerGroupId, $currentCategory, $searchTerm, $from, $size, $currentOrder, $currentDirection, $filters, true, true, $isHighlightEnabled, $layerUpdateSorting, false);
                }
                if ($searchTerm != "") {
                    $eaHighlightEnabled = true;
                    //@todo $eaConfig['highlight_enabled'];
                    $this->result['suggest'] = $requester->getSuggestions($storeCode, $searchTerm, 1);
                    foreach (array_keys($configData['types']) as $type) {
                        if ($configData['types'][$type]['enable']) {
                            $limit = $type . "Limit";
                            if (!isset(${$limit})) {
                                ${$limit} = 5;
                            }
                            $result[$type] = $requester->searchByType($storeCode, $type, $searchTerm, ${$limit}, $eaHighlightEnabled);
                        }
                    }
                } else {
                    $this->result['suggest'] = [];
                    $this->result['category'] = [];
                    $this->result['cms'] = [];
                }
                $this->result['customerGroupId'] = $customerGroupId;
            } catch (\Exception $e) {
                //$this->response->setRedirect('/');
                throw $e;
            }
        }
        return $this->result;
    }
    public function getFilters()
    {
        $args = $this->request->getParam('filters');
        //        if (is_array($args)) {
        //            return $args;
        //        }
        $json = [];
        if ($args != null) {
            foreach ($args as $key => $data) {
                if ($key == "q" || $key == "id") {
                    continue;
                }
                if (substr($data, 0, 1) == "[") {
                    $tmpjson = [];
                    $tmpdata = explode(',', str_replace(['[', ']'], '', $data));
                    foreach ($tmpdata as $prop) {
                        $prop = explode(':', $prop);
                        $tmpjson[$prop[0]] = $prop[1];
                    }
                    $data = $tmpjson;
                } else {
                    $data = explode('-', $data);
                    /*if ($this->configHelper->getUrlEnableAttributeCodes()) {
                          $c = count($data);
                          for ($i = 0; $i < $c; $i++) {
                              $data[$i] = urldecode(str_replace('_', '-', $data[$i]));
                          }
                      }*/
                }
                $json[$key] = $data;
            }
        }
        return $json;
    }
    public function getPrice($price, $productTaxClassId = null)
    {
        return $this->calculateTax($this->convertPrice($price), $productTaxClassId);
    }
    public function calculateTax($price, $productTaxClassId)
    {
        //return $price;
        $needPriceConversion = $this->taxHelper->needPriceConversion();
        $taxRates = $this->taxHelper->getRates();
        if (!$productTaxClassId || !$needPriceConversion || !$taxRates[$productTaxClassId]) {
            return $price;
        }
        $rate = $taxRates[$productTaxClassId] / 100;
        $priceIncludesTax = $this->taxHelper->priceIncludesTax();
        if ($priceIncludesTax) {
            return $price / (1 + $rate);
        }
        return $price + $price * $rate;
    }
    public function convertPrice($price)
    {
        //$rate = $this->currencyHelper->getCurrentCurrencyRate();
        return $price;
        // * $rate;
    }
    public function getParams()
    {
        return $this->request->getParams();
    }
    //    public function urldecode($toDecode) {
    //        return urldecode(str_replace(['®','™'],['r','tm'],$toDecode));
    //    }
    public function createFilterUrl($generateUrl, $attributeCode, $label)
    {
        if (!$generateUrl) {
            return "#";
        }
        $requestParams = $this->request->getParam('filters');
        $codeLabelMapping = [];
        if ($this->configHelper->getUrlEnableAttributeCodes($this->dataHelper->getCurrentStoreCode()) && $this->configHelper->getAttributeIdentifier($this->dataHelper->getCurrentStoreCode()) == Config::LABEL) {
            try {
                $config = new \Wyomind\ElasticsearchCore\Helper\Autocomplete\Config($this->dataHelper->getCurrentStoreCode());
                $configData = $config->getData();
                foreach ($configData['swatches'] as $code => $swatche) {
                    $codeLabelMapping[$code] = $this->formatFilter($swatche['label']);
                }
                $newRequestParams = [];
                foreach ($requestParams as $code => $values) {
                    if (isset($codeLabelMapping[$code])) {
                        $newRequestParams[$codeLabelMapping[$code]] = $values;
                    } else {
                        $newRequestParams[$code] = $values;
                    }
                }
            } catch (\Exception $e) {
            }
        }
        if (strpos($attributeCode, '_ids') !== false) {
            $attributeCode = substr($attributeCode, 0, -4);
            if (isset($codeLabelMapping[$attributeCode])) {
                $attributeCode = $codeLabelMapping[$attributeCode];
            }
        }
        $label = $this->formatFilter($label);
        if (isset($requestParams[$attributeCode]) && is_string($requestParams[$attributeCode])) {
            $requestParams[$attributeCode] = explode('-', $requestParams[$attributeCode]);
        }
        $requestParams[$attributeCode][] = str_replace('-', '_', $label);
        $params = [];
        foreach ($requestParams as $attribute => $param) {
            if (!is_array($param)) {
                $param = explode('-', $param);
            }
            asort($param);
            if (!$this->configHelper->getUrlEnableAttributeCodes()) {
                $params[] = implode('-', array_unique(array_filter($param)));
            } else {
                $param = implode('-', array_unique(array_filter($param)));
                if (strpos($attribute, '_ids') !== false) {
                    $attribute = substr($attribute, 0, -4);
                    if (isset($codeLabelMapping[$attribute])) {
                        $attribute = $codeLabelMapping[$attribute];
                    }
                }
                if ($this->configHelper->useMageworxUrlsStyle()) {
                    $params[] = $attribute . ":" . $param;
                } else {
                    $params[] = $attribute . "/" . $param;
                }
            }
        }
        $params = implode("/", $params);
        if ($this->configHelper->useMageworxUrlsStyle() && $params != "") {
            $params = $this->configHelper->getMageworxUrlParam() . "/" . $params;
        }
        if ($this->request->getParam('q') != null) {
            $params = "catalogsearch/result/" . $this->request->getParam('q') . "/" . $params;
            return "/" . strtolower($params);
        } else {
            if ($this->seoCategoryUrlSuffix != '/') {
                return str_replace($this->seoCategoryUrlSuffix, '', $this->categoryHelper->getCurrentCategoryUrl()) . '/' . strtolower($params) . $this->seoCategoryUrlSuffix;
            } else {
                return $this->categoryHelper->getCurrentCategoryUrl() . strtolower($params) . $this->seoCategoryUrlSuffix;
            }
        }
    }
    public function createFilterUrlMinus($generateUrl, $attributeCode, $label)
    {
        if (!$generateUrl) {
            return "#";
        }
        $codeLabelMapping = [];
        if ($this->configHelper->getUrlEnableAttributeCodes($this->dataHelper->getCurrentStoreCode()) && $this->configHelper->getAttributeIdentifier($this->dataHelper->getCurrentStoreCode()) == Config::LABEL) {
            try {
                $config = new \Wyomind\ElasticsearchCore\Helper\Autocomplete\Config($this->dataHelper->getCurrentStoreCode());
                $configData = $config->getData();
                foreach ($configData['swatches'] as $code => $swatche) {
                    $codeLabelMapping[$code] = $this->formatFilter($swatche['label']);
                }
            } catch (\Exception $e) {
            }
        }
        if (strpos($attributeCode, '_ids') !== false) {
            $attributeCode = substr($attributeCode, 0, -4);
            if (isset($codeLabelMapping[$attributeCode])) {
                $attributeCode = $codeLabelMapping[$attributeCode];
            }
        }
        $label = $this->formatFilter($label);
        $requestParams = $this->request->getParam('filters');
        if (isset($requestParams[$attributeCode]) && is_string($requestParams[$attributeCode])) {
            $requestParams[$attributeCode] = explode('-', $requestParams[$attributeCode]);
        }
        $requestParams[$attributeCode][] = $label;
        $values = array_unique(array_filter($requestParams[$attributeCode]));
        $values = array_filter($values, function ($value) use($label) {
            return $value != $label;
        });
        $requestParams[$attributeCode] = implode('-', $values);
        $params = [];
        foreach ($requestParams as $attribute => $param) {
            if ($attribute != "q" && $param != "") {
                if (!is_array($param)) {
                    $param = explode('-', $param);
                }
                if (!$this->configHelper->getUrlEnableAttributeCodes()) {
                    $params[] = implode('-', array_unique(array_filter($param)));
                } else {
                    $param = implode('-', array_unique(array_filter($param)));
                    if (strpos($attribute, '_ids') !== false) {
                        $attribute = substr($attribute, 0, -4);
                        if (isset($codeLabelMapping[$attributeCode])) {
                            $attribute = $codeLabelMapping[$attribute];
                        }
                    }
                    if ($this->configHelper->useMageworxUrlsStyle()) {
                        $params[] = $attribute . ":" . $param;
                    } else {
                        $params[] = $attribute . "/" . $param;
                    }
                }
            }
        }
        $params = implode("/", $params);
        if ($this->configHelper->useMageworxUrlsStyle() && $params != "") {
            $params = $this->configHelper->getMageworxUrlParam() . "/" . $params;
        }
        if (isset($requestParams['q'])) {
            $params = "catalogsearch/result/" . $requestParams['q'] . "/" . $params;
        }
        if (isset($requestParams['q']) && $params != "") {
            return "/" . strtolower($params);
        } else {
            if ($this->seoCategoryUrlSuffix != '/') {
                if ($params == "") {
                    return str_replace($this->seoCategoryUrlSuffix, '', $this->categoryHelper->getCurrentCategoryUrl()) . $this->seoCategoryUrlSuffix;
                } else {
                    return str_replace($this->seoCategoryUrlSuffix, '', $this->categoryHelper->getCurrentCategoryUrl()) . '/' . strtolower($params) . $this->seoCategoryUrlSuffix;
                }
            } else {
                if ($params == "") {
                    return $this->categoryHelper->getCurrentCategoryUrl() . $this->seoCategoryUrlSuffix;
                } else {
                    return $this->categoryHelper->getCurrentCategoryUrl() . strtolower($params) . $this->seoCategoryUrlSuffix;
                }
            }
        }
    }
    public function getBaseMediaUrl()
    {
        return $this->storeManager->getStore()->getBaseUrl(\Magento\Framework\UrlInterface::URL_TYPE_MEDIA) . \Magento\Swatches\Helper\Media::SWATCH_MEDIA_PATH;
    }
    /**
     * @param $label
     * @return mixed|string
     */
    public function formatFilter($label)
    {
        $label = strtolower($label);
        $label = str_replace('/', '', $label);
        $label = str_replace('&', '', $label);
        $label = str_replace('"', '_', $label);
        $label = str_replace('#', '_', $label);
        $label = str_replace('%', '', $label);
        $label = str_replace('-', '_', $label);
        $label = str_replace('  ', ' ', $label);
        $label = str_replace(' ', '_', $label);
        return $label;
    }
}
