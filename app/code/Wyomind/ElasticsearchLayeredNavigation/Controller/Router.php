<?php
/**
 * Copyright © 2019 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */

namespace Wyomind\ElasticsearchLayeredNavigation\Controller;

use Magento\Framework\App\ActionFactory;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\ResponseInterface;
use Magento\Store\Model\StoreManager;
use Wyomind\ElasticsearchCore\Helper\Autocomplete\Config as AutocompleteConfig;
use Wyomind\ElasticsearchLayeredNavigation\Helper\Config;
use Wyomind\ElasticsearchLayeredNavigation\Helper\Frontend;
use Wyomind\ElasticsearchLayeredNavigation\Model\ResourceModel\Category;
use Wyomind\Framework\Helper\Module;

class Router implements \Magento\Framework\App\RouterInterface
{

    const MODULE_CATALOGSEARCH = "catalogsearch";
    const CONTROLLER_RESULT = "result";
    const ACTION_INDEX = "index";

    const MODULE_CATALOG = "catalog";
    const CONTROLLER_CATEGORY = "category";
    const ACTION_VIEW = "view";

    const CONTROLLER_URLS = [
        "checkout/cart/add"
    ];

    /**
     * @var ActionFactory
     */
    protected $actionFactory;

    /**
     * @var ResponseInterface
     */
    protected $_response;
    /**
     * @var Category
     */
    protected $categoryResourceModel;
    /**
     * @var Config
     */
    protected $configHelper;
    /**
     * @var StoreManager
     */
    protected $storeManager;
    /**
     * @var Frontend
     */
    protected $frontendHelper;

    protected $firstPass = true;
    /**
     * @var Module
     */
    protected $framework;

    /**
     * Router constructor.
     * @param ActionFactory $actionFactory
     * @param ResponseInterface $response
     * @param Category $categoryResourceModel
     * @param Config $configHelper
     * @param StoreManager $storeManager
     * @param Frontend $frontendHelper
     * @param Module $framework
     */
    public function __construct(
        ActionFactory $actionFactory,
        ResponseInterface $response,
        Category $categoryResourceModel,
        Config $configHelper,
        StoreManager $storeManager,
        Frontend $frontendHelper,
        Module $framework
    ) {
    
        $this->actionFactory = $actionFactory;
        $this->_response = $response;
        $this->categoryResourceModel = $categoryResourceModel;
        $this->configHelper = $configHelper;
        $this->storeManager = $storeManager;
        $this->frontendHelper = $frontendHelper;
        $this->framework = $framework;
    }

    /**
     * @param RequestInterface $request
     * @return bool|\Magento\Framework\App\ActionInterface
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function match(RequestInterface $request)
    {

        $storeId = $this->storeManager->getStore()->getId();

        $requestPath = trim($request->getPathInfo(), '/');

        // exit if the evaluated url is a direct controller URL
        foreach (self::CONTROLLER_URLS as $controllerURL) {
            if (strpos($requestPath, $controllerURL) === 0) {
                return false;
            }
        }

        $identifier = str_replace($this->configHelper->getSEOCategoryUrlSuffix($storeId), '', $requestPath);

        $params = explode("/", $identifier);


        if (count($params) > 1) {
            $useAttributeLabel = $this->configHelper->getAttributeIdentifier() == Config::LABEL;
            $codeLabelMapping = [];
            if ($useAttributeLabel) {
                try {
                    $config = new \Wyomind\ElasticsearchCore\Helper\Autocomplete\Config($this->storeManager->getStore()->getCode());
                    $configData = $config->getData();
                    foreach ($configData['swatches'] as $code => $swatche) {
                        $codeLabelMapping[$this->frontendHelper->formatFilter($swatche['label'])] = $code;
                    }
                } catch (\Exception $e) {
                }
            }

            $module = $params[0];
            $controller = $params[1];

            if (count($params) > 2 && $module == self::MODULE_CATALOGSEARCH && $controller == self::CONTROLLER_RESULT) {
                $filters = [];
                $page = 1;
                $c = count($params);
                for ($i = 3; $i < $c; $i++) {
                    if (isset($params[$i + 1])) {
                        if ($params[$i] == "page") {
                            $page = $params[++$i];
                        } elseif ($this->configHelper->useMageworxUrlsStyle() && $params[$i] == $this->configHelper->getMageworxUrlParam()) {
                            // Mageworx filters structure
                            $filters = [];
                            for ($j = $i + 1; $j < $c; $j++) {
                                $keyValues = explode(':', $params[$j]);
                                $key = $keyValues[0];
                                if (!$this->configHelper->getUrlEnableAttributeCodes()) {
                                    $filters = array_merge($filters, explode('-', $keyValues[1]));
                                } else {
                                    // $key => label > code
                                    if ($useAttributeLabel) {
                                        $key = $codeLabelMapping[$this->frontendHelper->formatFilter($key)] ?? $key;
                                    }
                                    $filters[$key] = $keyValues[1];
                                }
                            }
                            break;
                        } else {
                            if (!$this->configHelper->getUrlEnableAttributeCodes()) {
                                $filters = array_merge($filters, explode('-', $params[$i]));
                            } else {
                                // $params[$i] => label > code
                                $key = $params[$i];
                                if ($useAttributeLabel) {
                                    $key = $codeLabelMapping[$this->frontendHelper->formatFilter(urldecode($key))] ?? urldecode($key);
                                }
                                $filters[$key] = urldecode($params[++$i]);
                            }
                        }
                    } else {
                        if (!$this->configHelper->getUrlEnableAttributeCodes()) {
                            $filters = array_merge($filters, explode('-', $params[$i]));
                        }
                    }
                }

                $newFilters = [];

                if (!$this->configHelper->getUrlEnableAttributeCodes()) {
                    if (isset($filters[0]) && $filters[0] != 'media') {
                        $filterableAttributes = $this->configHelper->getFilterableAttributes('search', $storeId);

                        $storeCode = $this->storeManager->getStore()->getCode();
                        $config = new AutocompleteConfig($storeCode);
                        $attributes = $config->getValue('swatches');
                        if (is_array($attributes)) {
                            foreach ($attributes as $attributeId => $attributeOptions) {
                                if (in_array($attributeId, $filterableAttributes)) {
                                    foreach ($attributeOptions as $optionId => $option) {
                                        if (isset($option['label'])) {
                                            foreach ($filters as $i => $filter) {
                                                if ($filter == $this->frontendHelper->formatFilter($option['label'])) {
                                                    if (isset($newFilters[$attributeId])) {
                                                        $newFilters[$attributeId] .= '-' . $filter;
                                                    } else {
                                                        $newFilters[$attributeId] = $filter;
                                                    }
                                                }
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                } else {
                    $newFilters = $filters;
                }
                $newParams = ["q" => $params[2], 'filters' => $newFilters, 'page' => $page];
                if ($request->getParam('dir')) {
                    $newParams['dir'] = $request->getParam('dir');
                }
                if ($request->getParam('order')) {
                    $newParams['order'] = $request->getParam('order');
                }
                $request->setParams($newParams);

                $request->setModuleName(self::MODULE_CATALOGSEARCH)
                    ->setControllerName(self::CONTROLLER_RESULT)
                    ->setActionName(self::ACTION_INDEX);

                return $this->actionFactory->create(
                    'Magento\Framework\App\Action\Forward',
                    ['request' => $request]
                );
            } else {
                $requestPath = trim($request->getPathInfo(), '/');

                $category = $this->categoryResourceModel->searchCategoryId($requestPath, $storeId);
                $isCategory = true;
                $isBrand = false;

                if (!$category) {
                    // if Amasty Landing Page enabled
                    if ($this->framework->moduleIsEnabled('Amasty_Xlanding')) {
                        $isCategory = false;
                        $params = explode("/", $identifier);

                        $identifier = array_shift($params);
                    } elseif ($this->framework->moduleIsEnabled('Wyomind_ShopByBrand')) {
                        $isCategory = false;
                        $isBrand = true;
                        $params = explode("/", $identifier);
                        $identifier = array_shift($params);
                    } else {
                        return false;
                    }
                } else {
                    $category['request_path'] = str_replace($this->configHelper->getSEOCategoryUrlSuffix($storeId), '', $category['request_path']);
                    if ($this->configHelper->getSEOCategoryUrlSuffix($storeId) == '/') {
                        $identifier = trim(str_replace($category['request_path'], '', $requestPath), '/');
                    } else {
                        $identifier = trim(str_replace([$category['request_path'], $this->configHelper->getSEOCategoryUrlSuffix($storeId)], '', $requestPath), '/');
                    }
                    $params = explode("/", $identifier);
                }

                $filters = [];
                $page = 1;
                $c = count($params);
                for ($i = 0; $i < $c; $i++) {
                    if (isset($params[$i + 1])) {
                        if ($params[$i] == "page") {
                            $page = $params[++$i];
                        } elseif ($this->configHelper->useMageworxUrlsStyle() && $params[$i] == $this->configHelper->getMageworxUrlParam()) {
                            // Mageworx filters structure
                            $filters = [];
                            for ($j = $i + 1; $j < $c; $j++) {
                                $keyValues = explode(':', $params[$j]);
                                $key = $keyValues[0];
                                if (!$this->configHelper->getUrlEnableAttributeCodes()) {
                                    $filters = array_merge($filters, explode('-', $keyValues[1]));
                                } else {
                                    // $key => label > code
                                    if ($useAttributeLabel) {
                                        $key = $codeLabelMapping[$this->frontendHelper->formatFilter($key)] ?? $key;
                                    }
                                    $filters[$key] = $keyValues[1];
                                }
                            }
                            break;
                        } else {
                            if (!$this->configHelper->getUrlEnableAttributeCodes()) {
                                $filters = array_merge($filters, explode('-', $params[$i]));
                            } else {
                                // $params[$i] => label > code
                                $key = $params[$i];
                                if ($useAttributeLabel) {
                                    $key = $codeLabelMapping[$this->frontendHelper->formatFilter(urldecode($key))] ?? urldecode($key);
                                }
                                $filters[$key] = urldecode($params[++$i]);
                            }
                        }
                    } else {
                        if (!$this->configHelper->getUrlEnableAttributeCodes()) {
                            $filters = array_merge($filters, explode('-', $params[$i]));
                        }
                    }
                }

                $newFilters = [];
                $valuesCounter = 0;
                if (!$this->configHelper->getUrlEnableAttributeCodes()) {
                    if (isset($filters[0]) && $filters[0] != 'media') {
                        $filterableAttributes = $this->configHelper->getFilterableAttributes('category', $storeId);

                        $storeCode = $this->storeManager->getStore()->getCode();
                        $config = new AutocompleteConfig($storeCode);
                        $attributes = $config->getValue('swatches');
                        if (is_array($attributes)) {
                            foreach ($attributes as $attributeId => $attributeOptions) {
                                if (in_array($attributeId, $filterableAttributes)) {
                                    foreach ($attributeOptions as $optionId => $option) {
                                        if (isset($option['label'])) {
                                            foreach ($filters as $i => $filter) {
                                                if ($filter == $this->frontendHelper->formatFilter($option['label'])) {
                                                    if (isset($newFilters[$attributeId])) {
                                                        $newFilters[$attributeId] .= '-' . $filter;
                                                    } else {
                                                        $newFilters[$attributeId] = $filter;
                                                    }
                                                    $valuesCounter++;
                                                }
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                } else {
                    $newFilters = $filters;
                    $valuesCounter = count($newFilters);
                }

                if ((count($filters) != $valuesCounter) || ($isCategory && count($newFilters) && $category['display_mode'] === "PAGE")) {
                    return false;
                }

                if ($isCategory) {
                    $newParams = ['filters' => $newFilters, 'id' => $category['entity_id'], 'page' => $page];
                } elseif ($isBrand) {
                    $newParams = ['filters' => $newFilters, 'page' => $page];
                    $request->setParams($newParams);
                    return false; // let Shop By Brand module process it
                } elseif ($this->framework->moduleIsEnabled('Amasty_Xlanding')) {
                    $newParams = ['filters' => $newFilters, 'page' => $page];
                }

                if ($request->getParam('dir')) {
                    $newParams['dir'] = $request->getParam('dir');
                }
                if ($request->getParam('order')) {
                    $newParams['order'] = $request->getParam('order');
                }
                $request->setParams($newParams);

                if ($isCategory) {
                    $request->setModuleName(self::MODULE_CATALOG)
                        ->setControllerName(self::CONTROLLER_CATEGORY)
                        ->setActionName(self::ACTION_VIEW);
                } else {
                    $request->setPathInfo($identifier);
                }
                return $this->actionFactory->create(
                    'Magento\Framework\App\Action\Forward',
                    ['request' => $request]
                );
            }
        }


        return false;
    }
}
