<?php

namespace Econsor\UpdateChildAttributes\ViewModel\Product\View;

use Magento\Catalog\Model\Product;
use Magento\Framework\Registry;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * Class MainProductIdProvider
 * @package Econsor\UpdateChildAttributes\ViewModel\Product\View
 */
class MainProductIdProvider implements ArgumentInterface
{
    /**
     * @var Registry
     */
    protected $registry;

    /**
     * MainProductIdProvider constructor.
     * @param Registry $registry
     */
    public function __construct(
        Registry  $registry
    )
    {
        $this->registry = $registry;
    }

    /**
     * @return Product
     */
    public function getProduct()
    {
        return $this->registry->registry('current_product');
    }

    /**
     * @return int
     */
    public function getMainProductId()
    {
        return $this->getProduct()->getId();
    }
}
