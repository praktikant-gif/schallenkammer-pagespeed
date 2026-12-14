<?php

namespace Econsor\UpdateChildAttributes\Model;

use Econsor\UpdateChildAttributes\Api\Data\AttributeValuesProviderInterface;
use Magento\Catalog\Model\Product;

/**
 * Class AttributeValuesProviderPool
 * @package Econsor\UpdateChildAttributes\Model
 */
class AttributeValuesProviderPool
{
    /**
     * @var array
     */
    protected $providerPool;

    /**
     * AttributeValuesProviderPool constructor.
     * @param array $providerPool
     */
    public function __construct(
        $providerPool = []
    )
    {
        $this->providerPool = $providerPool;
    }

    /**
     * @param Product $product
     * @return AttributeValuesProviderInterface|null
     */
    public function createAttributeValueProvider($product)
    {
        $type = $product->getTypeId();
        if (isset($this->providerPool[$type]) && $this->providerPool[$type] instanceof AttributeValuesProviderInterface) {
            return $this->providerPool[$type]->setProduct($product);
        }
        return null;
    }
}
