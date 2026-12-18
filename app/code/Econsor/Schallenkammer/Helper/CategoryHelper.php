<?php
namespace Econsor\Schallenkammer\Helper;



class CategoryHelper extends \Magento\Framework\App\Helper\AbstractHelper
{
    protected $productRepository;
    protected $categoryRepository; 
	protected $_registry;

    public function __construct(
        \Magento\Catalog\Api\ProductRepositoryInterface $productRepository,
        \Magento\Catalog\Api\CategoryRepositoryInterface $categoryRepository,
        \Magento\Framework\Registry $registry
    )
    {
        $this->productRepository = $productRepository;
        $this->categoryRepository = $categoryRepository;
        $this->_registry = $registry;
    }

    /**
     * Allowed Countries Getter.
     */
    public function getProductLastCategory($productID)
    {
        echo $this->getLastCategoryName($this->productRepository->getById($productID));
    }

    /**
     * Resolve the label from a product already loaded by the listing.
     */
    public function getLastCategoryName(\Magento\Catalog\Api\Data\ProductInterface $product): string
    {
        $currentLevel = -1;
        $name = '';
        foreach ($product->getCategoryIds() as $id) {
            $category = $this->categoryRepository->get($id);
            $categoryName = $category->getName();
            if ($categoryName == 'Alle Produkte') {
                continue;
            }

            $level = $category->getLevel();
            if ($currentLevel < $level) {
                $name = $categoryName;
                $currentLevel = $level;
            }
        }

        return (string) $name;
    }

    public function getCurrentCategory()
    {
        return $this->_registry->registry('current_category');
    }
}
