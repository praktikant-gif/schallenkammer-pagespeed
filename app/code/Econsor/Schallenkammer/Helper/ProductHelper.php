<?php
namespace Econsor\Schallenkammer\Helper;

use Magento\CatalogUrlRewrite\Model\Storage\DbStorage;
use Magento\Framework\App\ObjectManager;

class ProductHelper extends \Magento\Framework\App\Helper\AbstractHelper
{
    protected $productRepository;
    protected $categoryRepository;
    protected $_productCollectionFactory;
	protected $_registry;
    private $configurable;
    private ?DbStorage $urlRewriteStorage;


    public function __construct(
        \Magento\Catalog\Api\ProductRepositoryInterface $productRepository,
        \Magento\Framework\Registry $registry,
        \Magento\Catalog\Model\ResourceModel\Product\CollectionFactory $productCollectionFactory,
        \Magento\ConfigurableProduct\Model\Product\Type\Configurable $configurable,
        ?DbStorage $urlRewriteStorage = null

    )
    {
        $this->productRepository = $productRepository;
        $this->_registry = $registry;
        $this->_productCollectionFactory = $productCollectionFactory;
        $this->configurable = $configurable;
        $this->urlRewriteStorage = $urlRewriteStorage;

    }

    /**
     * Allowed Countries Getter.
     */
    public function getProductSkuById($productID)
    {
        $product = $this->productRepository->getById($productID);
        return $product->getSku();
    }

    public function getAllParentProducts()
    {
        $collection = $this->_productCollectionFactory->create();
        $collection->addAttributeToFilter('type_id', 'configurable');

        $products = $collection->getItems();
        $this->preloadCanonicalParentPaths($products);

        $jsArray = '{';
        foreach($products as $product)
        {
            $jsArray .= '"'.$product->getEntityId().'":"'.$product->getProductUrl().'",';

        }
        return rtrim($jsArray, ',').'}';
    }

    private function preloadCanonicalParentPaths(array $products): void
    {
        $byStore = [];
        foreach ($products as $product) {
            $requestPath = $product->getRequestPath();
            if (!$product->hasUrlDataObject() && !$product->getCategoryId()
                && ($requestPath === null || $requestPath === '') && (int) $product->getId() > 0
            ) {
                $byStore[$product->getStoreId()][(int) $product->getId()] = $product;
            }
        }

        if (!$byStore) {
            return;
        }

        // Keep compatibility with existing compiled constructor metadata.
        $storage = $this->urlRewriteStorage ??= ObjectManager::getInstance()->get(DbStorage::class);
        foreach ($byStore as $storeId => $items) {
            foreach (array_chunk($items, 500, true) as $batch) {
                $rewrites = $storage->findAllByData([
                    'entity_type' => 'product',
                    'entity_id' => array_keys($batch),
                    'store_id' => $storeId,
                    'redirect_type' => 0,
                    'metadata' => ['category_id' => ''],
                ]);

                $paths = [];
                foreach ($rewrites as $rewrite) {
                    $id = (int) $rewrite->getEntityId();
                    $path = $rewrite->getRequestPath();
                    $paths[$id] = !array_key_exists($id, $paths) && is_string($path) && $path !== ''
                        ? $path : null;
                }
                foreach ($batch as $id => $product) {
                    if (isset($paths[$id])) {
                        $product->setRequestPath($paths[$id]);
                    }
                }
            }
        }
    }

    public function getParentProductUrls(array $parentIds): array
    {
        if (!$parentIds) {
            return [];
        }

        $collection = $this->_productCollectionFactory->create();
        $collection->addAttributeToFilter('type_id', 'configurable');
        $collection->addIdFilter(array_unique($parentIds));

        $urls = [];
        foreach ($collection->getItems() as $product) {
            $urls[$product->getId()] = $product->getProductUrl();
        }

        return $urls;
    }

    public function getParentIdsByProductId($productId)
    {
        $product = $this->configurable->getParentIdsByChild($productId);
        if(isset($product[0])){
            return $product[0];
        }
    }



}
