<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\Product;

use CleverReach\CleverReachIntegration\Services\BusinessLogic\Product\Contracts\ProductService as ProductServiceInterface;
use Magento\Catalog\Helper\ImageFactory;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory as ProductFactory;
use Magento\Framework\DataObject;

class ProductService implements ProductServiceInterface
{
    public const CLASS_NAME = __CLASS__;

    /**
     * @var  ProductFactory
     */
    private $productFactory;

    /**
     * @var ImageFactory $imageFactory
     */
    private $imageFactory;

    /**
     * ProductSearch constructor.
     *
     * @param ProductFactory $productFactory
     * @param ImageFactory $imageFactory
     */
    public function __construct(
        ProductFactory $productFactory,
        ImageFactory $imageFactory
    ) {
        $this->productFactory = $productFactory;
        $this->imageFactory = $imageFactory;
    }

    /**
     * @inheridoc
     *
     * @param Product $product
     * @param int $width
     * @param string $imageId
     *
     * @return string
     */
    public function getResizedImageUrl(
        Product $product,
        int $width = 190,
        string $imageId = 'product_page_image_large'
    ): string {
        $imgFactory = $this->imageFactory->create();
        $img = $imgFactory->init($product, $imageId);

        return $img->constrainOnly(true)->keepAspectRatio(true)->resize($width)->getUrl();
    }

    /**
     * @inheridoc
     *
     * @param mixed $storeId
     * @param mixed $sku
     *
     * @return DataObject
     */
    public function getProduct($storeId, $sku): DataObject
    {
        return $this->productFactory->create()
            ->addAttributeToSelect('*')
            ->addStoreFilter($storeId)
            ->addAttributeToFilter([
                [
                    'attribute' => 'sku',
                    'eq' => $sku
                ]
            ])
            ->getFirstItem();
    }
}
