<?php

/**
 *
 */

namespace Econsor\Schallenkammer\Block\Product\View;

class AlternativeProducts extends \Magento\Framework\View\Element\Template
{

	protected $_productCollectionFactory;
	protected $_categoryFactory;
	protected $_productFactory;

	public function __construct(
		\Magento\ConfigurableProduct\Model\Product\Type\Configurable $configurable,
	    \Magento\Catalog\Model\ResourceModel\Product\CollectionFactory $productCollectionFactory,
	    \Magento\Catalog\Model\CategoryFactory $categoryFactory,
	    \Magento\Framework\View\Element\Template\Context $context,
        \Magento\Framework\Registry $registry,
        \Magento\Catalog\Helper\Image $image,
        \Magento\Catalog\Model\ProductFactory $productFactory,
        array $data = []
	) {
		$this->_configurable = $configurable;
	    $this->_productCollectionFactory = $productCollectionFactory;
	    $this->_productFactory = $productFactory;
	    $this->_categoryFactory = $categoryFactory;
	    $this->_coreRegistry = $registry;
	    $this->_image = $image;
        parent::__construct($context, $data);
	}


	public function isRelevantProduct(){


		$productSkus = array('110GP2','121GP2','1108501WBGP');

		$currentSku = $this->getCurrentProduct()->getSku();

		$relevant = true;

		if (in_array($currentSku, $productSkus)) {
			$relevant = false;
		}

		if($relevant){
			return true;
		}else{
			return false;
		}

	}

	Public function getProductData($productId)
	{
	     $product = $this->_productFactory->create()->load($productId);
	     return $product;
	}

	public function getProductCategories(){
		$product = $this->getCurrentProduct();
		$categoryIds = $product->getCategoryIds();
		return $categoryIds;
	}


	public function getCurrentProduct(){
		return $this->_coreRegistry->registry('current_product');
	}

	public function getConfigurableAttributes(){
		$productAttributeOptions = $this->_configurable->getConfigurableAttributesAsArray($this->getCurrentProduct());
		$attributeCodes = array();
        foreach ($productAttributeOptions as $key => $value) {
        	$attributeCodes[] = $value['attribute_code'];
		}
		return $attributeCodes;
	}

	public function getAssociatedProducts(?array $attributeCodes = null){

		$current_product = $this->getCurrentProduct();
        $sortAttribute = $current_product->getAttributeText('sort_attribute');
        $sortOrder = $current_product->getAttributeText('sort_order');
		$child = $current_product->getTypeInstance()->getUsedProducts($current_product);
        $childIds = [];
		foreach ($child as $childProduct) {
			$childIds[] = $childProduct->getId();
		}

		$collection = $this->_productCollectionFactory->create();
        // Magento marks an empty ID filter as loaded, preventing a full catalog scan.
        $collection->addIdFilter($childIds);
        $collection->addAttributeToSelect(array_merge(
            ['name', 'small_image', 'delivery_time', 'durchmesser_d1_in_'],
            $attributeCodes ?? $this->getConfigurableAttributes()
        ));
        if ($sortOrder != NULL && $sortAttribute != NULL){
        	$sortedAssociatedProducts = $collection->addAttributeToSort( $sortAttribute, $sortOrder);
    	}else{
    		$sortedAssociatedProducts = $collection;
    	}
		return $sortedAssociatedProducts;
    }


	public function getProductThumbnail($product){
		$image_url = $this->_image->init($product, 'product_small_image')->setImageFile($product->getFile())->resize(150, 113)->getUrl();
		return $image_url;
	}
}



