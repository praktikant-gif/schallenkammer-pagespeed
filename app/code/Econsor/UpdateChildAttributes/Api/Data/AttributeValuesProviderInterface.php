<?php

namespace Econsor\UpdateChildAttributes\Api\Data;

use Magento\Catalog\Model\Product;

/**
 * Interface AttributeValuesProviderInterface
 * @package Econsor\UpdateChildAttributes\Api\Data
 */
interface AttributeValuesProviderInterface
{
    /**
     * @param Product $product
     * @return AttributeValuesProviderInterface
     */
    public function setProduct(Product $product): AttributeValuesProviderInterface;

    /**
     * @param string $attributeCode
     * @param mixed $value
     * @return mixed
     */
    public function processValue(string $attributeCode, $value);

    /**
     * @param array $productRow
     * @param Product $product
     * @return void
     */
    public function generateValues(array &$productRow, Product $product);

    /**
     * @return array
     */
    public function getAttributeValues(): array;
}
