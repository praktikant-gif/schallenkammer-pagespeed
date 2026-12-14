<?php

/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
namespace Wyomind\ElasticsearchCore\Block\Product\Renderer;

use Magento\Catalog\Block\Product\Context;
use Magento\Catalog\Helper\Image;
use Magento\Catalog\Helper\Product;
use Magento\ConfigurableProduct\Block\Product\View\Type\Configurable as TypeConfigurable;
use Magento\ConfigurableProduct\Helper\Data;
use Magento\ConfigurableProduct\Model\ConfigurableAttributeData;
use Magento\Customer\Helper\Session\CurrentCustomer;
use Magento\Customer\Model\Session;
use Magento\Framework\Json\EncoderInterface;
use Magento\Framework\Locale\Format;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\Stdlib\ArrayUtils;
use Wyomind\ElasticsearchCore\Helper\Config;
/**
 * Class Configurable for Magento 2.2
 */
class Configurable extends TypeConfigurable
{
    /**
     * @var Image|null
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
        array $data = [],
        ?Format $localeFormat = null,
        ?Session $customerSession = null
    )
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
        parent::__construct($context, $arrayUtils, $jsonEncoder, $helper, $catalogProduct, $currentCustomer, $priceCurrency, $configurableAttributeData, $data, $localeFormat, $customerSession);
        $this->_imageHelper = $context->getImageHelper();
    }
    /**
     * @return array
     */
    public function getConfig()
    {
        $currentProduct = $this->getProduct();
        $options = $this->helper->getOptions($currentProduct, $this->getAllowProducts());
        $config = ['images' => $this->getOptionImages(), 'index' => isset($options['index']) ? $options['index'] : []];
        return $config;
    }
    /**
     * @return array
     */
    protected function getOptionImages()
    {
        $images = [];
        $secure = $this->getCurrentStore()->isFrontUrlSecure();
        $enablePubFolder = $this->_config->getEnablePubFolder();
        foreach ($this->getAllowProducts() as $product) {
            //            $productImages = $this->helper->getGalleryImages($product) ?: [];
            //            foreach ($productImages as $image) {
            if (null !== $product->getImage()) {
                $imageObj = $this->_imageHelper->init(null, 'base', ['type' => 'base', 'width' => 240, 'height' => 300]);
                $imageObj->setImageFile($product->getImage());
                $value = $imageObj->getUrl();
                if ($secure) {
                    $value = str_replace("http://", "https://", $value);
                }
                if (!$enablePubFolder) {
                    $value = str_replace("pub/", "", $value);
                }
                $images[$product->getId()] = ['img' => $value];
            }
            //            }
        }
        return $images;
    }
}