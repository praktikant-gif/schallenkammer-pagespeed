<?php

namespace Econsor\Schallenkammer\Block\Category;

class Subcategories extends \Magento\Catalog\Block\Category\View
{
	public function __construct
	(
		\Magento\Framework\View\Element\Template\Context $context,
		\Magento\Catalog\Model\Layer\Resolver $layerResolver,
		\Magento\Framework\Registry $registry,
		\Magento\Catalog\Helper\Category $categoryHelper,
		\Magento\Catalog\Model\ResourceModel\Category\CollectionFactory $catCollectionFactory,
		array $data = []
	)
    {
        parent::__construct($context, $layerResolver, $registry, $categoryHelper, $data);
        $this->catCollectionFactory = $catCollectionFactory;
    }

    public function ecGetCurrentCategoryId(){
    	return $this->getCurrentCategory()->getId();
    }

    public function getCurrentSubcategories(){
    	$category = $this->getCurrentCategory();

    	$currCatIds = array();
    	if($category->getLevel() == 2){
    		$currCatIds[] = $category->getId();
    	}else{
    		$currCatIds[] = $category->getParentId();
    	}

    	if($category->getName()=='Alle Produkte')
        {
            $currCatIds[0] = $category->getParentId();

            $catCollection = $this->catCollectionFactory->create();
            $collection = $catCollection->addAttributeToSelect('entity_id')->addAttributeToFilter('parent_id', array('in' => $currCatIds));
            $currCatIds = array();
            foreach ($collection as $singleCat) {
                $currCatIds[]=$singleCat->getId();

            }


        }



    	//echo $this->catCollection->getSelect().PHP_EOL;


        //$this->catCollection->clear();
        $catCollection = $this->catCollectionFactory->create();

        $collection = $catCollection->addAttributeToSelect(array('entity_id', 'name','url_path'))->addAttributeToFilter('parent_id', array('in' => $currCatIds))->addAttributeToFilter('include_in_menu', 1)->addIsActiveFilter();

    	$subcategoryData = array();
    	$i = 0;
    	foreach ($collection as $singleCat) {

    	    //if($singleCat->getProductCollection()->count()==0)continue;
            $subcategoryData[$i]['id'] = $singleCat->getId();
    		$subcategoryData[$i]['name'] = $singleCat->getName();
    		$subcategoryData[$i]['url'] = $singleCat->getUrl()??$singleCat->getUrlPath();
    		$i++;
    	}

        usort($subcategoryData, function($a, $b){
            //<=> - Spaceship Operator
            //gibt -1, 0 oder 1 zurück, wenn $a kleiner, gleich oder größer ist als $b
            return $a['name'] <=> $b['name'];
        });
    	return $subcategoryData;
    }
}
