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
        $product = $this->productRepository->getById($productID);
        $this->renderDeepestCategory($product->getCategoryIds());
    }

    public function renderDeepestCategory(array $categoryIDs): void
    {
        $currentLevel = -1;
        $cat = null;

        foreach($categoryIDs as $id)
        {
            $category = $this->categoryRepository->get($id);
            if ($category->getName() == 'Alle Produkte') {
                continue;
            }
            if($currentLevel < $category->getLevel())
            {
                $cat = $category;
                $currentLevel = $category->getLevel();
            }



        }
        if($cat !== null)
        {
            echo $cat->getName();
        }
        else{
            echo '';
        }
    }
    public function getCurrentCategory()
    {
        return $this->_registry->registry('current_category');
    }
}
