<?php

namespace Econsor\UpdateChildAttributes\Api\Data;

use Magento\Catalog\Model\Product;

/**
 * Interface CustomValueGeneratorInterface
 * @package Econsor\UpdateChildAttributes\Api\Data
 */
interface CustomValueGeneratorInterface
{
    /**
     * @param string $valueCode
     * @param Product $product
     * @return mixed
     */
    public function generate(string $valueCode, Product $product);
}
