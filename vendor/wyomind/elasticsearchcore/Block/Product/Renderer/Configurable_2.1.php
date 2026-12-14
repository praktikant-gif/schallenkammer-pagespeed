<?php

/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
namespace Wyomind\ElasticsearchCore\Block\Product\Renderer;

use Magento\Catalog\Block\Product\Context;
use Magento\Catalog\Helper\Product;
use Magento\ConfigurableProduct\Block\Product\View\Type\Configurable as TypeConfigurable;
use Magento\ConfigurableProduct\Helper\Data;
use Magento\ConfigurableProduct\Model\ConfigurableAttributeData;
use Magento\Customer\Helper\Session\CurrentCustomer;
use Magento\Framework\Json\EncoderInterface;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\Stdlib\ArrayUtils;
use Wyomind\ElasticsearchCore\Helper\Config;
/**
 * Class Configurable for Magento 2.1
 */
class Configurable_2_1 extends TypeConfigurable
{
    /**
     * @var \Magento\Catalog\Helper\Image|null
     */
    protected $_imageHelper = null;
    public $_config = null;
    public function __construct(
        \Wyomind\ElasticsearchCore\Helper\Delegate $wyomind,
        Context $context,
        ArrayUtils $arrayUtils,
        EncoderInterface $jsonEncoder,
        Data $helper,
        Product $catalogProduct,
        CurrentCustomer $currentCustomer,
        PriceCurrencyInterface $priceCurrency,
        ConfigurableAttributeData $configurableAttributeData,
        /** @delegation off */
        array $data = []
    )
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
        parent::__construct($context, $arrayUtils, $jsonEncoder, $helper, $catalogProduct, $currentCustomer, $priceCurrency, $configurableAttributeData, $data);
        $this->_imageHelper = $context->getImageHelper();
    }
    /**
     * @return array
     */
    protected function getOptionImages()
    {
        $images = [];
        foreach ($this->getAllowProducts() as $product) {
            //            $productImages = $this->helper->getGalleryImages($product) ?: [];
            //            foreach ($productImages as $image) {
            if (null !== $product->getImage()) {
                $imageObj = $this->_imageHelper->init(null, 'base', ['type' => 'base', 'width' => 240, 'height' => 300]);
                $imageObj->setImageFile($product->getImage());
                $value = $imageObj->getUrl();
                if ($this->getCurrentStore()->isFrontUrlSecure()) {
                    $value = str_replace("http://", "https://", $value);
                }
                if (!$this->_config->getEnablePubFolder()) {
                    $value = str_replace("pub/", "", $value);
                }
                $images[$product->getId()] = ['img' => $value];
            }
            //            }
        }
        return $images;
    }
}