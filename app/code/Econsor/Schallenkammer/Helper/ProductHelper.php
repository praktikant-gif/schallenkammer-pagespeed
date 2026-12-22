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

    /**
     * Resolve configurable parents for the simple products on one listing page.
     */
    public function getParentIdsByProductIds(array $productIds): array
    {
        if (!$productIds) {
            return [];
        }

        $collection = $this->_productCollectionFactory->create();
        $connection = $collection->getConnection();
        $entity = $collection->getEntity();
        $select = $connection->select()
            ->from(['link' => $collection->getTable('catalog_product_super_link')], ['product_id'])
            ->join(
                ['parent' => $entity->getEntityTable()],
                'parent.' . $connection->quoteIdentifier($entity->getLinkField()) . ' = link.parent_id',
                ['parent_entity_id' => 'entity_id']
            )
            ->where('link.product_id IN (?)', array_unique($productIds), \Zend_Db::INT_TYPE);

        $parents = [];
        $ambiguous = [];
        foreach ($connection->fetchAll($select) as $row) {
            $childId = (int) $row['product_id'];
            $parentId = (int) $row['parent_entity_id'];
            if (isset($parents[$childId]) && $parents[$childId] !== $parentId) {
                $ambiguous[$childId] = true;
            }
            $parents[$childId] = $parentId;
        }

        // Match Magento's existing choice for products with multiple distinct parents.
        foreach (array_keys($ambiguous) as $childId) {
            $parentId = $this->getParentIdsByProductId($childId);
            if ($parentId) {
                $parents[$childId] = (int) $parentId;
            } else {
                unset($parents[$childId]);
            }
        }

        return $parents;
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
