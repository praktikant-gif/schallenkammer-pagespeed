<?php 

/**
 * 
 */

namespace Econsor\Schallenkammer\Block\Product\View; 

class AlternativeProducts extends \Magento\Framework\View\Element\Template
{
	
	protected $_productCollectionFactory;
	protected $_categoryFactory;

	public function __construct(
		\Magento\ConfigurableProduct\Model\Product\Type\Configurable $configurable,
	    \Magento\Catalog\Model\ResourceModel\Product\CollectionFactory $productCollectionFactory,
	    \Magento\Catalog\Model\CategoryFactory $categoryFactory,
	    \Magento\Framework\View\Element\Template\Context $context,
        \Magento\Framework\Registry $registry,
        \Magento\Catalog\Helper\Image $image,
        array $data = []
	) {
		$this->_configurable = $configurable;
	    $this->_productCollectionFactory = $productCollectionFactory;
	    $this->_categoryFactory = $categoryFactory;
	    $this->_coreRegistry = $registry;
	    $this->_image = $image;
        parent::__construct($context, $data);
	}


	public function isRelevantProduct(){

		$staticCategoryIds = array(3,5,8,9,10,11,12,13,14,15,16,17,18,19,20,21,22,23,24,25,26,73,27,28,29,30,33,34,35,36);
		
		$productCategories = $this->getProductCategories();

		$relevant = false;
		foreach ($productCategories as $checkCategory) {
			if (in_array($checkCategory, $staticCategoryIds)) {
				$relevant = true;
				continue;
			}
			else {
				$relevant = false;
			}
		}

		if($relevant){
			return true;
		}else{
			return false;
		}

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
	
	public function getAssociatedProducts(){
		$assoProducts = $this->getCurrentProduct();
		$typeProducts = $assoProducts->getTypeInstance();
		$usedProducts = $typeProducts->getUsedProducts($assoProducts);

		return $usedProducts;

	}

	public function getProductThumbnail($product){
		$image_url = $this->_image->init($product, 'product_base_image')->setImageFile($product->getFile())->resize(150, 150)->getUrl();
		return $image_url;
	}
}



