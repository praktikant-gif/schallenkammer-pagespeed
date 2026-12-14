<?php

/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
namespace Wyomind\ElasticsearchCore\Helper;

use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory as CategoryCollectionFactory;
use Magento\Config\Model\ResourceModel\Config;
use Magento\Eav\Model\AttributeRepository;
use Magento\Eav\Model\ResourceModel\Entity\Attribute\Option\Collection;
use Magento\Eav\Model\ResourceModel\Entity\Attribute\Option\CollectionFactory;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;
use Magento\Framework\Exception\InputException;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Swatches\Helper\Data;
use Wyomind\ElasticsearchCore\Model\Index\MappingBuilder;
use Wyomind\Framework\Helper\Module as FrameworkHelper;
/**
 * Class JsonConfig
 * @package Wyomind\ElasticsearchCore\Helper
 */
class JsonConfig extends AbstractHelper
{
    /**
     *
     */
    const XML_PATH_WYOMIND_CONFIG = 'wyomind_elasticsearchcore/configuration';
    /**
     *
     */
    const XML_PATH_WYOMIND_INDEX_SETTINGS = 'wyomind_elasticsearchcore/index_settings';
    /**
     *
     */
    const XML_PATH_WYOMIND_SEARCH_SETTINGS = 'wyomind_elasticsearchcore/search_settings';
    public $_config = null;
    /**
     * @var ScopeConfigInterface
     */
    protected $_scopeConfig = null;
    public $_mappingBuilder = null;
    public $_attributeRepository = null;
    public $_searchCriteria = null;
    public $_swatchesHelper = null;
    /**
     * @var CategoryCollectionFactory|null
     */
    protected $_categoryFactory = null;
    /**
     * @var IndexerFactory|null
     */
    protected $_indexerHelperFactory = null;
    public $_storeManager = null;
    /**
     * @var CollectionFactory
     */
    protected $attrOptionCollectionFactory;
    public $framework;
    protected $cacheAlreadyCleaned = false;
    public function __construct(
        \Wyomind\ElasticsearchCore\Helper\Delegate $wyomind,
        CategoryCollectionFactory $categoryFactory,
        /** @delegation off */
        Context $context,
        /** @delegation off */
        IndexerFactory $indexerHelperFactory,
        /** @delegation off */
        CollectionFactory $attrOptionCollectionFactory
    )
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
        parent::__construct($context);
        $this->_scopeConfig = $context->getScopeConfig();
        $this->_categoryFactory = $categoryFactory;
        $this->_indexerHelperFactory = $indexerHelperFactory;
        $this->attrOptionCollectionFactory = $attrOptionCollectionFactory;
    }
    /**
     * @param string $storeCode
     * @param array $parameters
     * @throws InputException
     */
    public function saveConfig($storeCode, $parameters = [])
    {
        $config = $this->getConfig($storeCode, $parameters);
        (new Autocomplete\Config($storeCode))->setData($config);
    }
    /**
     * @param string $storeId
     * @param array $parameters
     * @return array
     * @throws InputException
     */
    public function getConfig($storeId, $parameters = [])
    {
        $config = $this->getClientConfig($storeId);
        if ($config === null) {
            $storeId = 0;
            $config = $this->getClientConfig($storeId);
        }
        $config['display_outofstock_products'] = $this->getValue('cataloginventory/options/show_out_of_stock', $storeId);
        $config['use_category_url'] = $this->getValue('catalog/seo/product_use_categories', $storeId);
        $config['min_query_length'] = $this->getValue('catalog/search/min_query_length', $storeId);
        $stores = $this->_storeManager->getStores(true, false);
        foreach ($stores as $store) {
            if ($store->getCode() === $storeId) {
                $storeId = $store->getId();
                break;
            }
        }
        foreach ($parameters as $name => $value) {
            if (array_key_exists($name, $config)) {
                $config[$name] = $value;
            }
        }
        $config['types'] = [];
        $types =& $config['types'];
        $indexers = $this->_indexerHelperFactory->create()->getAllIndexers();
        foreach ($indexers as $code => $type) {
            $types[$code] = $this->getValue('wyomind_elasticsearchcore/types/' . $code, $storeId);
            $types[$code]['index_properties'] = $type->getProperties($storeId, true, false);
            $types[$code]['search_fields'] = $type->getSearchFields($storeId, true, $config['compatibility']);
        }
        // categories tree
        $collection = $this->_categoryFactory->create();
        $collection->addNameToResult()->addIsActiveFilter()->setLoadProductCount(false)->addOrderField('level')->setStore($storeId);
        $tree = [];
        foreach ($collection as $cat) {
            if ($cat->getId() > 2) {
                if ($cat->getParentId() != $store->getRootCategoryId() && isset($tree[$cat->getParentId()])) {
                    $tree[$cat->getId()] = ['label' => $cat->getName(), 'level' => $cat->getLevel(), 'path' => $cat->getPath() . '/', 'position' => $cat->getPosition()];
                    $tree[$cat->getId()]['parent'] = $cat->getParentId();
                } elseif ($cat->getParentId() == $store->getRootCategoryId()) {
                    $tree[$cat->getId()] = ['label' => $cat->getName(), 'level' => $cat->getLevel(), 'path' => $cat->getPath() . '/', 'position' => $cat->getPosition()];
                }
            }
        }
        $config['categories'] = $tree;
        // filterable attributes information
        $attributes = $this->_attributeRepository->getList(\Magento\Catalog\Api\Data\ProductAttributeInterface::ENTITY_TYPE_CODE, $this->_searchCriteria);
        $optionData = [];
        $ignoreBackendModel = ["MageWorx\\ShippingRules\\Model\\Attribute\\Backend\\AvailableShippingMethods"];
        $ignoreAttributes = ['merchant_center_category'];
        foreach ($attributes->getItems() as $attribute) {
            if (in_array($attribute->getBackendModel(), $ignoreBackendModel) || in_array($attribute->getAttributeCode(), $ignoreAttributes)) {
                continue;
            }
            $attribute->setStoreId($storeId);
            //$options = $attribute->getSource()->getAllOptions();
            /** @var Collection $optionsCollection */
            $optionsCollection = $this->attrOptionCollectionFactory->create()->setAttributeFilter($attribute->getAttributeId())->setStoreFilter($attribute->getStoreId());
            if ($this->framework->moduleIsEnabled('Wyomind_AttributeOptionPro')) {
                $table = $optionsCollection->getResource()->getTable("eav_attribute_option_image");
                $optionsCollection->getSelect()->joinLeft($table, $table . ".option_id = main_table.option_id", ["image"]);
            }
            $options = $optionsCollection->load();
            $label = "";
            $labels = $attribute->getFrontendLabels();
            if ($labels !== null) {
                foreach ($labels as $l) {
                    if (is_array($l)) {
                        foreach ($l as $ll) {
                            if ($ll->getStoreId() == $storeId) {
                                $label = $ll->getLabel();
                                break 2;
                            }
                        }
                    } else {
                        if ($l->getStoreId() == $storeId) {
                            $label = $l->getLabel();
                            break;
                        }
                    }
                }
            }
            if (empty($label)) {
                $label = $attribute->getFrontendLabel();
            }
            if (!empty($options) && $label !== null) {
                $optionData[$attribute->getAttributeCode()]['id'] = $attribute->getAttributeId();
                $optionData[$attribute->getAttributeCode()]['label'] = $label;
                $optionData[$attribute->getAttributeCode()]['visualSwatch'] = $this->_swatchesHelper->isVisualSwatch($attribute);
                $optionData[$attribute->getAttributeCode()]['textSwatch'] = $this->_swatchesHelper->isTextSwatch($attribute);
                if ($this->_swatchesHelper->isVisualSwatch($attribute) || $this->_swatchesHelper->isTextSwatch($attribute)) {
                    $valueIds = [];
                    foreach ($options as $option) {
                        if (!empty(trim($option->getOptionId()))) {
                            $valueIds[] = $option->getOptionId();
                            $optionData[$attribute->getAttributeCode()][$option->getOptionId()] = ['label' => $option->getValue(), 'position' => $option->getSortOrder(), 'image' => ''];
                        }
                    }
                    $images = $this->_swatchesHelper->getSwatchesByOptionsId($valueIds);
                    foreach ($images as $image) {
                        $optionData[$attribute->getAttributeCode()][$image['option_id']]['options'] = ['type' => $image['type'], 'swatch' => $image['value']];
                    }
                } else {
                    foreach ($options as $option) {
                        if (trim($option['value']) != '') {
                            $optionData[$attribute->getAttributeCode()][$option->getOptionId()] = ['label' => $option->getValue(), 'position' => $option->getSortOrder(), 'image' => $option->getImage()];
                            $optionData[$attribute->getAttributeCode()][$option->getOptionId()]['options'] = ['type' => -1, 'swatch' => ''];
                        }
                    }
                }
                if ($attribute->getAttributeCode() == "quantity_and_stock_status") {
                    $optionData[$attribute->getAttributeCode()]['label'] = __("In Stock");
                    $optionData[$attribute->getAttributeCode()][0] = ['label' => __('No'), 'position' => 1, 'image' => ""];
                    $optionData[$attribute->getAttributeCode()][1] = ['label' => __('Yes'), 'position' => 1, 'image' => ""];
                }
            }
        }
        $config['swatches'] = $optionData;
        $config = array_merge($config, $this->getValue('wyomind_elasticsearchcore/debug'));
        return $config;
    }
    /**
     * @param null $store
     * @return array
     */
    public function getClientConfig($store = null)
    {
        $tmp = array_merge($this->getValue(self::XML_PATH_WYOMIND_CONFIG, $store), $this->getValue(self::XML_PATH_WYOMIND_INDEX_SETTINGS, $store));
        return array_merge($tmp, $this->getValue(self::XML_PATH_WYOMIND_SEARCH_SETTINGS, $store));
    }
    /**
     * @param string $path
     * @param null $store
     * @return mixed
     */
    public function getValue($path, $store = null)
    {
        if (!$this->cacheAlreadyCleaned) {
            $this->_scopeConfig->clean();
            $this->cacheAlreadyCleaned = true;
        }
        return $this->_scopeConfig->getValue($path, ScopeInterface::SCOPE_STORES, $store);
    }
}