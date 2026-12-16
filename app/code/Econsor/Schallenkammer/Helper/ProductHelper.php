<?php
namespace Econsor\Schallenkammer\Helper;



class ProductHelper extends \Magento\Framework\App\Helper\AbstractHelper
{
    protected $productRepository;
    protected $categoryRepository;
    protected $_productCollectionFactory;
	protected $_registry;
    private $configurable;


    public function __construct(
        \Magento\Catalog\Api\ProductRepositoryInterface $productRepository,
        \Magento\Framework\Registry $registry,
        \Magento\Catalog\Model\ResourceModel\Product\CollectionFactory $productCollectionFactory,
        \Magento\ConfigurableProduct\Model\Product\Type\Configurable $configurable

    )
    {
        $this->productRepository = $productRepository;
        $this->_registry = $registry;
        $this->_productCollectionFactory = $productCollectionFactory;
        $this->configurable = $configurable;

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

        $jsArray = '{';
        foreach($collection->getItems() as $product)
        {
            $jsArray .= '"'.$product->getEntityId().'":"'.$product->getProductUrl().'",';

        }
        return rtrim($jsArray, ',').'}';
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
