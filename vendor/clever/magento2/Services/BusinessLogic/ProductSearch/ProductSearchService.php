<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\ProductSearch;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\DynamicContent\DTO\Response\SearchResult\Item;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\DynamicContent\DTO\Response\SearchResult\SearchResult;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\DynamicContent\DTO\Response\SearchResult\Settings;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\ProductSearch\Contracts\ProductSearchService as ProductSearchServiceInterface;
use Magento\Catalog\Helper\ImageFactory;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\ResourceModel\Product\Collection as ProductCollection;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory as ProductFactory;
use Magento\Framework\Pricing\Helper\Data as PriceHelper;

/**
 * Class ProductSearchService
 *
 * @package CleverReach\CleverReachIntegration\Services\BusinessLogic\ProductSearch
 */
class ProductSearchService implements ProductSearchServiceInterface
{
    public const CLASS_NAME = __CLASS__;

    /**
     * @var  ProductFactory
     */
    private $productFactory;

    /**
     * @var PriceHelper
     */
    private $priceHelper;

    /**
     * @var ImageFactory $imageFactory
     */
    private $imageFactory;

    /**
     * ProductSearch constructor.
     *
     * @param ProductFactory $productFactory
     * @param PriceHelper $priceHelper
     * @param ImageFactory $imageFactory
     */
    public function __construct(
        ProductFactory $productFactory,
        PriceHelper $priceHelper,
        ImageFactory $imageFactory
    ) {
        $this->productFactory = $productFactory;
        $this->priceHelper = $priceHelper;
        $this->imageFactory = $imageFactory;
    }

    /**
     * Searches products.
     *
     * @param string $storeId
     * @param string $skuOrTitle
     *
     * @return SearchResult
     */
    public function searchProducts(string $storeId, string $skuOrTitle): SearchResult
    {
        $result = new SearchResult();
        $settings = new Settings();
        $settings->setType(Settings::PRODUCT);
        $result->setSettings($settings);

        $products = $this->getProductCollection($storeId, $skuOrTitle);

        /** @var Product $product */
        foreach ($products as $product) {
            $out = $this->formatProductOutput($product);
            $result->addItem($out);
        }

        return $result;
    }

    /**
     * Returns productCollection based on sku/id and storeId
     *
     * @param string $storeId
     * @param string $storeOrTitle
     *
     * @return ProductCollection
     */
    private function getProductCollection(string $storeId, string $storeOrTitle): ProductCollection
    {
        return $this->productFactory->create()
            ->addAttributeToSelect('*')
            ->addStoreFilter($storeId)
            ->addAttributeToFilter([
                [
                    'attribute' => 'sku',
                    'eq' => $storeOrTitle
                ],
                [
                    'attribute' => 'name',
                    'like' => "%$storeOrTitle%"
                ]
            ])
            ->setPageSize(100)
            ->setCurPage(1);
    }

    /**
     * Formats product.
     *
     * @param Product $product
     *
     * @return Item
     */
    private function formatProductOutput(Product $product): Item
    {
        $item = new Item((string)$product->getId());
        $imageUrl = $this->getResizedImageUrl($product);

        $item->setUrl($product->getUrlInStore());
        // @phpstan-ignore-next-line
        $item->setDescription($product->getDescription());
        $item->setPrice((string)$this->priceHelper->currency($product->getFinalPrice(), true, false));
        $item->setTitle($product->getName());
        $item->setImage($imageUrl);

        return $item;
    }

    /**
     * Returns resized image url
     *
     * @param Product $product
     * @return string
     */
    private function getResizedImageUrl(Product $product): string
    {
        $imgFactory = $this->imageFactory->create();
        $img = $imgFactory->init($product, 'product_page_image_large');

        return $img->constrainOnly(true)->keepAspectRatio(true)->resize(600)->getUrl();
    }
}
