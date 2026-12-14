<?php
namespace Magecomp\Altimage\Block\Load;
 
use Magento\Framework\View\Element\Template\Context;
use Magecomp\Altimage\Helper\Data;
use Magento\Cms\Model\Page;
use Magento\Framework\App\Request\Http;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Catalog\Model\Layer\Resolver;

class Js extends \Magento\Framework\View\Element\Template
{
      public function __construct(
        Context $context,
        Data $helperData, 
        Page $page,
        Http $request,
        CollectionFactory $productCollectionFactory,
        Resolver $resolver)
      {
          parent::__construct($context);
          $this->helperData = $helperData;
          $this->page=$page;
          $this->_request = $request;
          $this->_productCollectionFactory = $productCollectionFactory;
          $this->layerResolver = $resolver;
      }
 
      
      public function getCmsPage(){
        if($this->page->getId()){
          return true;
        }
        return false;
      }
      public function getCmsPageTitle(){
          $result=$this->helperData->cmsPageTitle();
          if($result){
            return $this->page->getTitle();
          }
          else{
            return "";
          }
      }
      public function getCmsContentHeading(){
          $result=$this->helperData->cmsContentHeading();
          if($result){
            return $this->page->getContentHeading();
          }
          else{
            return "";
          }
      }
      public function getProductPage(){
          $pageName=$this->_request->getFullActionName();
          if($pageName=="catalog_category_view" || $pageName=="catalog_product_view"){
                return true;
            }
          return false;
      }
      public function getProductCollection()
      {
          $collection = $this->_productCollectionFactory->create();
          $collection->addAttributeToSelect('name');
          return $collection;
      }

      public function getCurrentCategory()
      {
        try{
          return $this->layerResolver->get()->getCurrentCategory();
        }
        catch (Exception $e) {
                    \Magento\Framework\App\ObjectManager::getInstance()->get('Psr\Log\LoggerInterface')->info($e->getMessage());
                }  
      }         
}
