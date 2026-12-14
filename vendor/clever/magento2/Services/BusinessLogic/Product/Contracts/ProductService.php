<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\Product\Contracts;

use Magento\Catalog\Model\Product;
use Magento\Framework\DataObject;

interface ProductService
{
    /**
     * Returns resized image url
     *
     * @param Product $product
     * @param int $width
     * @param string $imageId
     *
     * @return string
     */
    public function getResizedImageUrl(Product $product, int $width = 190, string $imageId = 'product_page_image_large'): string;

    /**
     * Returns productCollection based on sku/id and storeId
     *
     * @param mixed $storeId
     * @param mixed $sku
     *
     * @return DataObject
     */
    public function getProduct($storeId, $sku): DataObject;
}
