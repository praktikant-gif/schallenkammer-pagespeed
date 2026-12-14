<?php

/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
namespace Wyomind\ElasticsearchCore\Helper;

use Magento\Eav\Model\Entity\Attribute as EntityAttribute;
use Magento\Eav\Model\Entity\Attribute\Source\Table;
use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\Validator\UniversalFactory;
use Wyomind\ElasticsearchCore\Model\Formatter\BaseImage;
use Wyomind\ElasticsearchCore\Model\Formatter\Boolean;
use Wyomind\ElasticsearchCore\Model\Formatter\Decimal;
use Wyomind\ElasticsearchCore\Model\Formatter\Image;
use Wyomind\ElasticsearchCore\Model\Formatter\Integer;
use Wyomind\ElasticsearchCore\Model\Formatter\Standard;
/**
 * Class Attribute
 * @package Wyomind\ElasticsearchCore\Helper
 */
class Attribute extends AbstractHelper
{
    /**
     *
     */
    const typeTranslation = ['boolean' => 'Yes/No attributes', 'date' => 'Date attributes', 'gallery' => 'Image attributes', 'media_image' => 'Image attributes', 'multiselect' => 'Multi-values attributes', 'price' => 'Price attributes', 'select' => 'Dropdown attributes', 'text' => 'Text attributes', 'text_swatch' => 'Text swatch attributes', 'textarea' => 'Long text attributes', 'visual_swatch' => 'Visual swatch attributes', 'weight' => 'Weight attributes'];
    /**
     *
     */
    const typeTranslationFilter = ['boolean' => 'Yes/No attributes', 'date' => 'Date attributes', 'gallery' => 'Image attributes', 'media_image' => 'Image attributes', 'multiselect' => 'Multi-values attributes', 'price' => 'Price attributes', 'select' => 'Multi-values attributes', 'text' => 'Text attributes', 'text_swatch' => 'Text swatch attributes', 'textarea' => 'Long text attributes', 'visual_swatch' => 'Visual swatch attributes', 'weight' => 'Weight attributes', 'rating' => 'Special', 'category' => 'Special'];
    /**
     * @var array
     */
    protected $_includedAttributes = ['name', 'sku', 'visibility', 'image', 'tax_class_id', 'quantity_and_stock_status'];
    public $objectManager = null;
    /**
     * @var UniversalFactory
     */
    protected $_universalFactory = null;
    public $_configHelper = null;
    public function __construct(
        \Wyomind\ElasticsearchCore\Helper\Delegate $wyomind,
        /** @delegation off */
        UniversalFactory $universalFactory
    )
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
        $this->_universalFactory = $universalFactory;
    }
    /**
     * @param EntityAttribute $attribute
     * @return bool
     */
    public function isDate(EntityAttribute $attribute)
    {
        return $attribute->getBackendType() == 'datetime';
    }
    /**
     * @param EntityAttribute $attribute
     * @return bool
     */
    public function isAttributeUsingOptions(EntityAttribute $attribute)
    {
        $model = !$attribute->getSourceModel() ?: $this->_universalFactory->create($attribute->getSourceModel());
        $backend = $attribute->getBackendType();
        return $attribute->usesSource() && ($backend == 'int' && $model instanceof Table) || ($backend == 'varchar' || $backend == 'text') && $attribute->getFrontendInput() == 'multiselect';
    }
    /**
     * @param EntityAttribute $attribute
     * @return bool
     */
    public function isAttributeIndexable(EntityAttribute $attribute)
    {
        $indexableAttributes = $this->_configHelper->getEntitySearchableAttributes("product");
        return array_key_exists($attribute->getAttributeCode(), $indexableAttributes) && isset($indexableAttributes[$attribute->getAttributeCode()]['ci']) && $indexableAttributes[$attribute->getAttributeCode()]['ci'] == "1" || in_array($attribute->getAttributeCode(), $this->_includedAttributes);
    }
    /**
     * @param EntityAttribute $attribute
     * @param $value
     * @param mixed $store
     * @return mixed
     */
    public function formatAttributeValue(EntityAttribute $attribute, $value, $store = null)
    {
        if ($attribute->getBackendType() == 'datetime' && !in_array($attribute->getAttributeCode(), ['special_from_date', 'special_to_date'])) {
            return strtotime($value);
        }
        $instanceName = Standard::class;
        if ($this->isDecimal($attribute)) {
            $instanceName = Decimal::class;
        } elseif ($this->isBool($attribute)) {
            $instanceName = Boolean::class;
        } elseif ($this->isInteger($attribute)) {
            $instanceName = Integer::class;
        } elseif ($this->isImage($attribute)) {
            $instanceName = Image::class;
        } elseif ($this->isBaseImage($attribute)) {
            $instanceName = BaseImage::class;
        }
        $formatter = $this->objectManager->create($instanceName);
        return $formatter->format($value, $store);
    }
    /**
     * @param EntityAttribute $attribute
     * @return bool
     */
    public function isDecimal(EntityAttribute $attribute)
    {
        return $attribute->getBackendType() == 'decimal' || $attribute->getFrontendClass() == 'validate-number';
    }
    /**
     * @param EntityAttribute $attribute
     * @return bool
     */
    public function isBool(EntityAttribute $attribute)
    {
        return $attribute->getSourceModel() == 'eav/entity_attribute_source_boolean' || $attribute->getFrontendInput() == 'boolean';
    }
    /**
     * @param EntityAttribute $attribute
     * @return bool
     */
    public function isInteger(EntityAttribute $attribute)
    {
        return $attribute->usesSource() && $attribute->getBackendType() == 'int' || $attribute->getFrontendClass() == 'validate-digits';
    }
    /**
     * @param EntityAttribute $attribute
     * @return bool
     */
    public function isImage(EntityAttribute $attribute)
    {
        return $attribute->getFrontendInput() == 'media_image';
    }
    /**
     * @param EntityAttribute $attribute
     * @return bool
     */
    public function isBaseImage(EntityAttribute $attribute)
    {
        return $attribute->getFrontendInput() == 'media_base_image';
    }
}