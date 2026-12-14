<?php

/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
namespace Wyomind\ElasticsearchCore\Block\Adminhtml\System\Config\Form\Field;

use Magento\Backend\Block\Template\Context;
use Magento\Catalog\Model\Layer\Category\FilterableAttributeListFactory;
use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\Registry;
use Magento\Swatches\Helper\Data;
use Wyomind\ElasticsearchCore\Helper\Attribute as HelperAttribute;
use Wyomind\ElasticsearchLayeredNavigation\Helper\Config;
use Wyomind\Framework\Helper\Module;
/**
 * Config field for the selection of the product attributes filterable in the layered navigation
 */
class LayerAttributes extends Field
{
    public $element;
    /**
     * Columns of the grid
     * @var array
     */
    protected $_columns = [];
    /**
     * @var string
     */
    protected $_addButtonLabel = '';
    /**
     * @var bool
     */
    protected $closed = true;
    /**
     * @var bool
     */
    protected $noFollow = true;
    /**
     * @var bool
     */
    protected $generateUrl = true;
    /**
     * @var bool|mixed
     */
    protected $inCategory = false;
    /**
     * @var FilterableAttributeListFactory
     */
    protected $filterableAttributeListFactory;
    public $swatchesHelper;
    public $framework;
    public $registry;
    /**
     * @var mixed|null
     */
    protected $layerId = null;
    /**
     * @var null
     */
    private $attributesValues = null;
    /**
     * @var mixed|null
     */
    private $elementId = null;
    /**
     * @var mixed|null
     */
    private $currentCategory = null;
    public function __construct(
        \Wyomind\ElasticsearchCore\Helper\Delegate $wyomind,
        Context $context,
        FilterableAttributeListFactory $filterableAttributeListFactory,
        /** @delegation off */
        $closed = true,
        $generateUrl = true,
        $noFollow = true,
        array $data = []
    )
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
        parent::__construct($context, $data);
        $this->closed = $closed;
        $this->noFollow = $noFollow;
        $this->generateUrl = $generateUrl;
        $this->filterableAttributeListFactory = $filterableAttributeListFactory;
        if (isset($data['elementId'])) {
            $this->elementId = $data['elementId'];
        }
        if (isset($data['closed'])) {
            $this->closed = $data['closed'];
        }
        if (isset($data['inCategory'])) {
            $this->inCategory = $data['inCategory'];
            $this->currentCategory = $this->registry->registry('current_category');
        }
        if (isset($data['layerId'])) {
            $this->layerId = $data['layerId'];
        }
    }
    /**
     * @return bool|mixed
     */
    public function isInCategory()
    {
        return $this->inCategory;
    }
    /**
     * @return bool
     */
    public function getDisplayCss()
    {
        return !$this->currentCategory || $this->currentCategory && $this->currentCategory->getData($this->layerId . '_layer_use_store_config') === "0";
    }
    /**
     * @return mixed|null|string
     */
    public function getElementId()
    {
        return $this->elementId ?? "unset";
    }
    /**
     * @return bool
     */
    public function getInherit()
    {
        return isset($this->element) && $this->element->getInherit() == 1;
    }
    /**
     * @return bool|mixed
     */
    public function getClosed()
    {
        return $this->closed;
    }
    /**
     * @return bool
     */
    public function getNoFollow()
    {
        return $this->noFollow;
    }
    /**
     * @return bool
     */
    public function getGenerateUrl()
    {
        return $this->generateUrl;
    }
    /**
     * @return array
     */
    public function getAttributes()
    {
        $options = [];
        $filterableAttributes = $this->getFilterableAttributes();
        foreach ($filterableAttributes as $option) {
            $options[] = ['value' => $option['value'], 'type' => $option['type'], 'label' => $option['label'], 'type_label' => $option['type_label']];
        }
        return $options;
    }
    /**
     * @return null
     */
    private function getFilterableAttributes()
    {
        if ($this->attributesValues == null) {
            $list = $this->filterableAttributeListFactory->create()->getList();
            foreach ($list as $attribute) {
                if ($attribute->getAttributeCode() == 'price') {
                    $this->attributesValues[] = ['value' => 'final_price', 'label' => $attribute->getFrontendLabel(), 'type' => 'price', 'type_label' => HelperAttribute::typeTranslationFilter['price']];
                } else {
                    $type = $attribute->getFrontendInput();
                    if ($this->swatchesHelper->isVisualSwatch($attribute)) {
                        $type = 'visual_swatch';
                    }
                    if ($this->swatchesHelper->isTextSwatch($attribute)) {
                        $type = 'text_swatch';
                    }
                    $this->attributesValues[] = ['value' => $attribute->getAttributeCode(), 'label' => $attribute->getFrontendLabel(), 'type' => $type, 'type_label' => HelperAttribute::typeTranslationFilter[$type]];
                }
            }
            $this->attributesValues[] = ['value' => 'rating', 'label' => __('Ratings'), 'type' => 'rating', 'type_label' => HelperAttribute::typeTranslationFilter['rating']];
            $this->attributesValues[] = ['value' => 'categories', 'label' => __('Categories'), 'type' => 'category', 'type_label' => HelperAttribute::typeTranslationFilter['category']];
            $this->attributesValues[] = ['value' => 'quantity_and_stock_status_ids', 'label' => __('Stock Status'), 'type' => 'boolean', 'type_label' => HelperAttribute::typeTranslationFilter['boolean']];
            usort($this->attributesValues, function ($a, $b) {
                if (mb_strtolower($a['type_label']) == mb_strtolower($b['type_label'])) {
                    return mb_strtolower($a['label']) > mb_strtolower($b['label']) ? 1 : -1;
                } else {
                    return mb_strtolower($a['type_label']) > mb_strtolower($b['type_label']) ? 1 : -1;
                }
            });
        }
        return $this->attributesValues;
    }
    /**
     * @return array|mixed|null
     */
    public function getJsonData()
    {
        if ($this->inCategory) {
            if ($this->currentCategory->getData($this->layerId . '_layer_use_store_config') === "0") {
                try {
                    $value = $this->currentCategory->getData($this->layerId . '_layer');
                    $data = json_decode($value, true);
                    if ($data === null) {
                        $data = [];
                    }
                } catch (\Exception $e) {
                    $data = [];
                }
                uasort($data, function ($rowA, $rowB) {
                    return $rowA['position'] >= $rowB['position'] ? 1 : -1;
                });
                return $data;
            }
            return $this->getStoreJsonData();
            // fallback to store config
        }
        return $this->_data ?? [];
    }
    /**
     * @return array|mixed|null
     */
    public function getStoreJsonData()
    {
        try {
            $value = $this->framework->getStoreConfig(Config::XML_PATH_WELN_SETTINGS_DISPLAY . "category/layer/" . $this->layerId . "/attributes");
            $data = json_decode($value, true);
            if ($data === null) {
                $data = [];
            }
        } catch (\Exception $e) {
            $data = [];
        }
        uasort($data, function ($rowA, $rowB) {
            return $rowA['position'] >= $rowB['position'] ? 1 : -1;
        });
        return $data;
    }
    /**
     * @param AbstractElement $element
     * @return string
     */
    protected function _getElementHtml(AbstractElement $element)
    {
        $value = $element->getData('value');
        $this->element = $element;
        try {
            $this->_data = json_decode($value, true);
            if ($this->_data === null) {
                $this->_data = [];
            }
        } catch (\Exception $e) {
            $this->_data = [];
        }
        uasort($this->_data, function ($rowA, $rowB) {
            return $rowA['position'] >= $rowB['position'] ? 1 : -1;
        });
        $element->setData('value', json_encode($this->_data));
        $html = $element->getElementHtml();
        $eltId = $element->getId();
        $this->elementId = $eltId;
        $html .= $this->toHtml();
        return $html;
    }
    /**
     * @return string
     */
    public function toHtml()
    {
        $this->setTemplate("Wyomind_ElasticsearchCore::config/layer-attributes.phtml");
        return parent::toHtml();
    }
}