<?php

namespace Econsor\Schallenkammer\Plugin;

use \Magento\Catalog\Api\Data\ProductInterface;
use \Magento\ConfigurableProduct\Block\Product\View\Type\Configurable as EcConfigurable;
use \Magento\Framework\Locale\Format;
use \Magento\Framework\App\ObjectManager;
use \Magento\Framework\Pricing\PriceCurrencyInterface;
use \Magento\Catalog\Model\Product\Attribute\Source\Status;

class Configurable {

	protected $ecConfigurable;
	protected $priceCurrency;
	protected $localeFormat;
	
	public function __construct
	(
		EcConfigurable $ecConfigurable,
        PriceCurrencyInterface $priceCurrency,
        Format $localeFormat = null
	)
	{
		$this->ecConfigurable = $ecConfigurable;
		$this->priceCurrency = $priceCurrency;
        $this->localeFormat = $localeFormat ?: ObjectManager::getInstance()->get(Format::class);
	}


	public function afterGetJsonConfig(\Magento\ConfigurableProduct\Block\Product\View\Type\Configurable $subject, $result)
	{
		$decodedResult = json_decode($result, true);
		$decodedResult['optionPrices'] = $this->ecGetOptionPrices();

    	return json_encode($decodedResult);
        
	}

    public function getAllowProducts()
    {
        if (!$this->ecConfigurable->hasAllowProducts()) {
            $products = [];
            if($this->ecConfigurable->getProduct()){
                $allProducts = $this->ecConfigurable->getProduct()->getTypeInstance()->getUsedProducts($this->ecConfigurable->getProduct(), null);
                /** @var $product \Magento\Catalog\Model\Product */
                foreach ($allProducts as $product) {
                    if ((int) $product->getStatus() === Status::STATUS_ENABLED) {
                        $products[] = $product;
                    }
                }
               $this->ecConfigurable->setAllowProducts($products);
            }
        }
        return $this->ecConfigurable->getData('allow_products');
    }

	public function ecGetOptionPrices()
    {
        $prices = [];

        if(!is_null($this->getAllowProducts())){
            foreach ($this->getAllowProducts() as $product) {
                $priceInfo = $product->getPriceInfo();

                $prices[$product->getId()] = [
                    'baseOldPrice' => [
                        'amount' => $this->localeFormat->getNumber(
                            $priceInfo->getPrice('regular_price')->getAmount()->getBaseAmount()
                        ),
                    ],
                    'oldPrice' => [
                        'amount' => $this->localeFormat->getNumber(
                            $priceInfo->getPrice('regular_price')->getAmount()->getValue()
                        ),
                    ],
                    'basePrice' => [
                        'amount' => $this->localeFormat->getNumber(
                            $priceInfo->getPrice('final_price')->getAmount()->getBaseAmount()
                        ),
                    ],
                    'finalPrice' => [
                        'amount' => $this->localeFormat->getNumber(
                            $priceInfo->getPrice('final_price')->getAmount()->getValue()
                        ),
                    ],
                    'tierPrices' => $this->ecGetTierPricesByProduct($product),
                    'msrpPrice' => [
                        'amount' => $this->localeFormat->getNumber(
                            $this->priceCurrency->convertAndRound($product->getMsrp())
                        ),
                    ],
                ];
            }
        }

        return $prices;
    }

    public function ecGetTierPricesByProduct(ProductInterface $product): array
    {
        $tierPrices = [];
        $tierPriceModel = $product->getPriceInfo()->getPrice('tier_price');

        $customTierPrice = [
            'qty' => 1,
            'price' => $product->getPrice()*1.19,
            'percentage' => 0,
            'excl_tax_price' => $product->getPriceInfo()->getPrice('final_price')->getAmount()->getBaseAmount()
        ];


        $tierPrices[] = $customTierPrice;

        foreach ($tierPriceModel->getTierPriceList() as $tierPrice) {
            $tierPriceData = [
                'qty' => $this->localeFormat->getNumber($tierPrice['price_qty']),
                'price' => $this->localeFormat->getNumber($tierPrice['price']->getValue()),
                'percentage' => $this->localeFormat->getNumber(
                    $tierPriceModel->getSavePercent($tierPrice['price'])
                ),
            ];

            if (isset($tierPrice['excl_tax_price'])) {
                $excludingTax = $tierPrice['excl_tax_price'];
                $tierPriceData['excl_tax_price'] = $this->localeFormat->getNumber($excludingTax->getBaseAmount());
            }
            $tierPrices[] = $tierPriceData;
        }

        return $tierPrices;
    }
}