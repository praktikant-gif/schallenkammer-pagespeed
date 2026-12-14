<?php
namespace Magecomp\Altimage\Block\Product\View\Gallery;

use Magecomp\Altimage\Helper\Data;
use Magento\Catalog\Model\Layer\Resolver;
class Plugin
{       
    protected $helperData;
    protected $layerResolver;
    public function __construct(Data $helperData,Resolver $resolver)
    {
       $this->helperData = $helperData;
       $this->layerResolver = $resolver;
    }
    public function afterGetGalleryImages($block, $images)
    {
        if($this->helperData->isEnabled()){
            if ($images instanceof \Magento\Framework\Data\Collection) {
                try{
                    $product = $block->getProduct();
                    $name=$product->getName();
                    $sku = $product->getSku();
                    $productColor=$product->getResource()->getAttribute('color')->getFrontend()->getValue($product);
                    if(!$productColor)
                       $productColor="";
                    $color=$productColor;
                    $productManufacturer =$product->getResource()->getAttribute('manufacturer')->getFrontend()->getValue($product);
                    if(!$productManufacturer){
                        $productManufacturer="";
                     }
                    $manufacturer=$productManufacturer;

                        $parent_category_name=$this->layerResolver->get()->getCurrentCategory()->getParentCategory()->getName();   
                        $category_name=$this->layerResolver->get()->getCurrentCategory()->getName();
                       
                    $codes = ['{product_name}','{product_sku}','{color}','{manufacturer}','{category_name}','{parent_category_name}'];
                    $product_detail=[$name,$sku,$color,$manufacturer,$category_name,$parent_category_name];
                    $altText=str_replace($codes, $product_detail, $this->helperData->productTextValue());
                    
                    foreach ($images as $image) {
                            $image->setLabel($altText);
                    }
                }
                catch (Exception $e) {
                    \Magento\Framework\App\ObjectManager::getInstance()->get('Psr\Log\LoggerInterface')->info($e->getMessage());
                }              
            }
        }
        return $images;
    }
}
