<?php
namespace Econsor\Schallenkammer\Block\Category;
use Magento\Catalog\Model\Category;
use Magento\Framework\Registry;
use Magento\Framework\View\Element\Template;
use Magento\Catalog\Helper\Output;
use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory as CategoryCollectionFactory;
class SubcategoriesTeaser extends Template
{
    private $registry;
    private $categoryModel;
    private $helper;
    private $categoryCollectionFactory;
    public function __construct(
        Output $helper,
        Template\Context $context,
        Category $categoryModel,
        Registry $registry,
        CategoryCollectionFactory $categoryCollectionFactory,
        array $data = [])
    {
        $this->helper = $helper;
        $this->registry = $registry;
        $this->categoryModel = $categoryModel;
        $this->categoryCollectionFactory = $categoryCollectionFactory;
        parent::__construct($context, $data);
    }

    public function getCurrentSubcategories()
    {
        $category = $this->registry->registry('current_category')
            ->getChildren();
        $childCategories = $this->categoryCollectionFactory->create()
            ->addAttributeToSelect("*")
            ->addFieldToFilter("entity_id", ["in" => explode(",", $category)]);

        return $childCategories;
    }
    public function getCategory($id) {

        $category = $this->categoryCollectionFactory->create()
            ->addAttributeToSelect("*")
            ->addFieldToFilter("entity_id", $id)
            ->getFirstItem();

        return $category;
    }
}
