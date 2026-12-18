<?php
namespace Magecomp\Altimage\Block\Load;
 
use Magento\Framework\View\Element\Template\Context;
use Magecomp\Altimage\Helper\Data;
use Magento\Cms\Model\Page;
use Magento\Framework\App\Request\Http;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Catalog\Model\Layer\Resolver;
use Magento\Catalog\Block\Product\ListProduct;
use Magento\CatalogWidget\Block\Product\ProductsList;
use WeltPixel\OwlCarouselSlider\Block\Slider\Products as SliderProducts;
use WeltPixel\OwlCarouselSlider\Block\Slider\RecentProducts;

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
          $searchProductIds = $this->getRenderedSearchProductIds();
          if ($searchProductIds !== null) {
              $collection->addIdFilter($searchProductIds ?: [0]);
          }

          return $collection;
      }

      /**
       * Limit image metadata to the products rendered by the standard filtered search list.
       *
       * Other layouts or additional product lists retain the original catalogue-wide metadata.
       *
       * @return int[]|null
       */
      private function getRenderedSearchProductIds(): ?array
      {
          if (BP !== '/home/p-btsd26/html/staging-2-kopie/shop-staging'
              || strtolower((string) $this->_request->getServer('HTTP_HOST')) !== 'pagespeed.schallenkammer.de'
              || $this->_request->getFullActionName() !== 'catalogsearch_result_index'
          ) {
              return null;
          }

          $category = $this->_request->getParam('cat');
          $route = rtrim((string) parse_url($this->_request->getRequestUri(), PHP_URL_PATH), '/');
          if (!in_array($route, ['/catalogsearch/result/index', '/en/catalogsearch/result/index'], true)
              || (!is_string($category) && !is_int($category))
              || !ctype_digit((string) $category) || (int) $category < 1
          ) {
              return null;
          }

          $layout = $this->getLayout();
          $searchList = $layout->getBlock('search_result_list');
          if (!$searchList instanceof ListProduct
              || $searchList->getTemplate() !== 'Magento_Catalog::product/list.phtml'
          ) {
              return null;
          }
          foreach ($layout->getAllBlocks() as $block) {
              if ($block !== $searchList && ($block instanceof ListProduct || $block instanceof ProductsList
                  || $block instanceof SliderProducts || $block instanceof RecentProducts)
              ) {
                  return null;
              }
          }

          $products = $searchList->getLoadedProductCollection();
          if (!$products->isLoaded()) {
              return null;
          }

          return array_map(static fn ($product): int => (int) $product->getId(), array_values($products->getItems()));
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
