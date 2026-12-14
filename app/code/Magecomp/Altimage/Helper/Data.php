<?php

namespace Magecomp\Altimage\Helper;

use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;
use Magento\Store\Model\ScopeInterface;

class Data extends AbstractHelper implements \Magento\Framework\View\Element\Block\ArgumentInterface
{
    /**
     * Custom Alt config path
     */
    const CONFIG_IS_ENABLED='altimage/general/enable';
    const CONFIG_ALT_TEXT='altimage/general/altimage_text';
    const CONFIG_CMS_PAGE_MULTISELECT = 'altimage/cms_page_alt_text/cms_page_altimage_multiselect';
    const CONFIG_PRODUCT_MULTISELECT = 'altimage/product_alt_text/product_altimage_multiselect';
    const CONFIG_PRODUCT_TEXT = 'altimage/product_alt_text/product_altimage_text';
    const CONFIG_CMS_TEXT = 'altimage/cms_page_alt_text/cms_page_altimage_text';
   
    public function isEnabled($storeId = null)
    {
        return $this->scopeConfig->getValue(self::CONFIG_IS_ENABLED, ScopeInterface::SCOPE_STORE, $storeId);   
    }
    public function getAltText($storeId = null)
    {
        return $this->scopeConfig->getValue(self::CONFIG_ALT_TEXT,ScopeInterface::SCOPE_STORE, $storeId);
    }
    public function cmsPageValue($storeId = null)
    {
        return $this->scopeConfig->getValue(self::CONFIG_CMS_PAGE_MULTISELECT, ScopeInterface::SCOPE_STORE, $storeId);   
    }
    public function productTextValue($storeId = null)
    {
        return $this->scopeConfig->getValue(self::CONFIG_PRODUCT_TEXT, ScopeInterface::SCOPE_STORE, $storeId);   
    }
    public function cmsTextValue($storeId = null)
    {
        return $this->scopeConfig->getValue(self::CONFIG_CMS_TEXT, ScopeInterface::SCOPE_STORE, $storeId);   
    }
    public function cmsPageTitle()
    {
        if(str_contains($this->cmsTextValue(), "{page_title}"))
            return true;
        return false;
    }
    public function cmsContentHeading()
    {
        if(str_contains($this->cmsTextValue(), "{content_heading}"))
                return true;
        return false;
    }
    public function productPageValue($storeId = null)
    {
           return $this->scopeConfig->getValue(self::CONFIG_PRODUCT_MULTISELECT, ScopeInterface::SCOPE_STORE, $storeId);
    }
    public function productName(){
        if(str_contains($this->productTextValue(), "{product_name}"))
                return true;
        return false;
    }
    public function productSku(){
        if(str_contains($this->productTextValue(), "{product_sku}"))
                return true;
        return false;
    }
    public function productColor(){
        if(str_contains($this->productTextValue(), "{color}"))
                return true;
        return false;
    }
     public function productManufacturer(){
        if(str_contains($this->productTextValue(), "{manufacturer}"))
                return true;
        return false;
    }
    public function productCategoryName(){
        if(str_contains($this->productTextValue(), "{parent_category_name}"))
                return true;
        return false;
    }
    public function productSubCategoryName(){
        if(str_contains($this->productTextValue(), "{category_name}"))
                return true;
        return false;
    }

}
