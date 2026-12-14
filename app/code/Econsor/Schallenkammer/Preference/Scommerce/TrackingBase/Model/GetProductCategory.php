<?php

namespace Econsor\Schallenkammer\Preference\Scommerce\TrackingBase\Model;

use Scommerce\TrackingBase\Helper\Data;
use Scommerce\TrackingBase\Model\GetCategoryPath;
use Scommerce\TrackingBase\Model\GetParentProduct;
use Magento\Catalog\Model\Product\Type;

class GetProductCategory extends \Scommerce\TrackingBase\Model\GetProductCategory
{
	protected $_helper;
	protected $_getCategoryPath;
	protected $_getParentProduct;
	
    public function __construct(
        GetCategoryPath $getCategoryPath,
        GetParentProduct $getParentProduct,
        Data $helper
    )
    {
        parent::__construct($getCategoryPath, $getParentProduct, $helper);
    }

    public function execute($product)
    {
        file_put_contents(BP . '/var/log/scommerce.log', __METHOD__ . PHP_EOL,8);
        $storeId = $product->getStoreId();
        $categoryAttribute = $this->_helper->getCategoryAttribute($storeId);
        $primaryCategory = $product->getResource()->getAttributeRawValue(
            $product->getId(),
            $categoryAttribute,
            $product->getStore()
        );
        if (!$this->_helper->getIsCategoryId($storeId)) {
            return is_string($primaryCategory) ? $primaryCategory : '';
        }
        if (is_array($primaryCategory) && count($primaryCategory)) {
            return $primaryCategory[$categoryAttribute] ?? "";
        }
        if ($primaryCategory) {
            return $this->_getCategoryPath->execute($primaryCategory);
        }
        $_cats = $product->getCategoryIds();
        if (!count($_cats)) {
            return '';
        }
        $_categoryId = array_pop($_cats);
        if (!isset($_categoryId) && $product->getTypeId() == Type::TYPE_SIMPLE) {
            $_parentProduct = $this->_getParentProduct->execute($product->getId());
            if ($_parentProduct) {
                $_cats = $_parentProduct->getCategoryIds();
                $_categoryId = array_pop($_cats);
            }
        }

        return $this->_getCategoryPath->execute($_categoryId);
    }
}
