<?php

namespace Econsor\EProcurement\Model;


use Magento\Backend\Block\Template\Context;
use Magento\Customer\Model\Session as CustomerSession;
use Econsor\EProcurement\Model\ResourceModel\EProcurement\CollectionFactory as EProcurementCollectionFactory;
use Econsor\EProcurement\Model\ResourceModel\EProcurement\Collection as EProcurementCollection;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Checkout\Model\Session;
use Magento\Store\Model\StoreManagerInterface;
use Magento\ConfigurableProduct\Model\Product\Type\Configurable;
use Magento\Catalog\Model\ProductFactory;
use Magento\Catalog\Model\ProductRepository;


class EProc  {

	private const UNITMAPPING_CONFIG_PATH = 'unitmapping/general/units';
	private const VENDOR = 101517;
	private const ECLASS = 'ECLASS-10.1';

	protected $eProcurementCollectionFactory;
	protected $customerSession;
	protected $scopeConfig;
	protected $session;
	protected $storeManager;
	protected $configurable;
	protected $product;
	protected $productRepository;

	public function __construct(
		Context 						$context,
        EProcurementCollectionFactory 	$eProcurementCollectionFactory,
		CustomerSession 				$customerSession,
    	ScopeConfigInterface 			$scopeConfig,
    	Session 						$session,
    	StoreManagerInterface			$storeManager,
        Configurable 					$configurable,
        ProductFactory 					$product,
        ProductRepository				$productRepository
	)
	{
        $this->eProcurementCollectionFactory 	= $eProcurementCollectionFactory;
    	$this->customerSession 					= $customerSession;
    	$this->scopeConfig 						= $scopeConfig;
    	$this->session 							= $session;
    	$this->storeManager 					= $storeManager;
    	$this->configurable 					= $configurable;
    	$this->product 							= $product;
    	$this->productRepository 				= $productRepository;
	}

	public function getProductbySku($sku){
        return $this->productRepository->get($sku);
    }

	private function searchData($array,$element,$referencePoint,$data){
		foreach($array as $key => $subArray){
			if($subArray[$element] == $referencePoint){
				return $subArray[$data];
			}
		}
	}

	public function getEProcSession() {
		$sessionData = $this->customerSession->getEProcData();
//        var_dump( $sessionData);
//        die();
		return $sessionData;
	}

	public function getIsoCode($unit) {
		$configPath = self::UNITMAPPING_CONFIG_PATH;
		$unitTableValue = $this->scopeConfig->getValue($configPath, \Magento\Store\Model\ScopeInterface::SCOPE_STORE);
		$unitTableObjects = json_decode($unitTableValue);
		$unitTableArray = [];
        $isoCode = null;
		foreach ($unitTableObjects as $key => $singleObject) {
			$singleArray = (array) $singleObject;
			array_push($unitTableArray, $singleArray);
		}
		foreach($unitTableArray as $key => $unitTableLine){
			if($unitTableLine['description'] == $unit || $unitTableLine['measurement_unit'] == $unit){
                $isoCode = $unitTableLine['iso_code'];
			}
		}
		return $isoCode;
	}

	public function getEProcCollection(){
		$collection = $this->eProcurementCollectionFactory->create();
		$collectionData = $collection->getData();
		return $collectionData;
	}

	public function getEClassArray($array,$sku){
		foreach($array as $key => $subArray){
			if($subArray['supplier_aid'] == $sku){
				return $subArray;
			}
		}
	}

	public function getEProcData($sku, $dbField){
		$collectionData = $this->getEProcCollection();
		$eClassData = $this->searchData($collectionData,'supplier_aid',$sku,$dbField);
		return $eClassData;
	}

	public function getCartData(){
		$items = $this->session->getQuote()->getAllVisibleItems();
		$itemData = [];
		$quote = $this->session->getQuote();

		foreach ($items as $key => $quoteItem) {
			$sku = $quoteItem->getSku();
			$item = $this->getProductbySku($sku);

			if($item->getTypeId() == 'simple'){
		        $sku = $item->getSku();
		        $extCatSchema = self::ECLASS;
		        $extCatId = $this->getEClassArray($this->getEProcCollection(), $sku);
		        $qty = $quoteItem->getQty();
		        $unit = $this->getIsoCode($item->getAttributeText('mengeneinheit'));

		        $tierPrice = $item->getTierPrice();
                foreach ($tierPrice as $k => $singleTierPrice){
                    if($qty >= $singleTierPrice['price_qty']){
                        $priceUnit = $singleTierPrice['price_qty'];
                        $price = $singleTierPrice['price'];
                    }else{
                        $priceUnit = $tierPrice[$k - 1]['price_qty'];
                        $price = $tierPrice[$k - 1]['price'];
                    }
                }
                $priceUnit = 1;
		        $currency = $this->storeManager->getStore()->getCurrentCurrency()->getCode();
                $leadTime = intval($item->getData('delivery_time'));
		        $vendor = self::VENDOR;
		        $descLong = $item->getName();
		        $ean = $item->getData('ean');
		        $descr = $item->getName();
		        if($item->getAttributeText('tax_class_id') == 'Vollbesteuerte Artikel'){
		        	$tax = 0.19;
		        }else{
		        	$tax = 0.07;
		        }

				$singleItemArray = [
					'NEW_ITEM-DESCRIPTION' 		=> $descr,
					'NEW_ITEM-EXT_SCHEMA_TYPE'	=> $extCatSchema,
					'NEW_ITEM-EXT_CATEGORY_ID'	=> $extCatId['e_class_nr'],
					'NEW_ITEM-QUANTITY'			=> $qty,
					'NEW_ITEM-UNIT'				=> $unit,
					'NEW_ITEM-PRICE'			=> $price,
					'NEW_ITEM-PRICEUNIT'		=> $priceUnit,
					'NEW_ITEM-CURRENCY'			=> $currency,
					'NEW_ITEM-LEADTIME'			=> $leadTime,
					'NEW_ITEM-VENDOR'			=> $vendor,
					'NEW_ITEM-VENDORMAT'		=> $sku,
					'NEW_ITEM-LONGTEXT'	        => $descLong,
					'NEW_ITEM-CUST_FIELD1'		=> $tax,
					'NEW_ITEM-CUST_FIELD4'		=> $ean
				];
				array_push($itemData, $singleItemArray);
			}
    	}
    	return $itemData;
	}
}
