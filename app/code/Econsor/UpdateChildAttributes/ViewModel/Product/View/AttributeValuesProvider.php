<?php

namespace Econsor\UpdateChildAttributes\ViewModel\Product\View;

use Econsor\UpdateChildAttributes\Model\AttributeValuesProviderPool;
use Magento\Catalog\Model\Product;
use Magento\Framework\Registry;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * Class AttributeValuesProvider
 * @package Econsor\UpdateChildAttributes\ViewModel\Product\View
 */
class AttributeValuesProvider implements ArgumentInterface
{
    /**
     * @var AttributeValuesProviderPool
     */
    protected $attributeValuesProviderPool;
    /**
     * @var Registry
     */
    protected $registry;

    /**
     * AttributeValuesProvider constructor.
     * @param AttributeValuesProviderPool $attributeValuesProviderPool
     * @param Registry $registry
     */
    public function __construct(
        AttributeValuesProviderPool $attributeValuesProviderPool,
        Registry $registry
    )
    {
        $this->attributeValuesProviderPool = $attributeValuesProviderPool;
        $this->registry = $registry;
    }

    /**
     * @return Product
     */
    public function getProduct()
    {
        return $this->registry->registry('current_product');
    }

    /**
     * @return array
     */
    public function getAttributeValues(): array
    {
        if ($product = $this->getProduct()) {
            if ($attributeValuesProvider = $this->attributeValuesProviderPool->createAttributeValueProvider($product)) {
                return $attributeValuesProvider->getAttributeValues();
            }
        }
        return [];
    }
}
