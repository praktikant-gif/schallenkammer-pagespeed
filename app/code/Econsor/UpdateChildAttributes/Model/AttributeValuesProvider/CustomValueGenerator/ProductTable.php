<?php

namespace Econsor\UpdateChildAttributes\Model\AttributeValuesProvider\CustomValueGenerator;

use Econsor\UpdateChildAttributes\Api\Data\CustomValueGeneratorInterface;
use Magento\Catalog\Block\Product\View\Attributes;
use Magento\Catalog\Model\Product;
use Magento\Framework\Registry;
use Magento\Framework\View\Layout;

class ProductTable implements CustomValueGeneratorInterface
{
    /**
     * @var Layout
     */
    protected $layout;
    /**
     * @var Registry
     */
    protected $registry;

    /**
     * ProductTable constructor.
     * @param Layout $layout
     * @param Registry $registry
     */
    public function __construct(
        Layout $layout,
        Registry $registry
    )
    {
        $this->layout = $layout;
        $this->registry = $registry;
    }

    /**
     * @inheritDoc
     */
    public function generate(string $valueCode, Product $product)
    {
        /** @var \Magento\Catalog\Block\Product\View\Attributes $block */
        $block = $this->layout->createBlock(Attributes::class, 'product.attributes.generated.id.'.$product->getId());
        $currentValue = $this->registry->registry('product');
        $base = clone $currentValue;
        $this->registry->unregister('product');
        foreach ($product->getData() as $key => $value) {
            $base->setData($key, $value);
        }
        $this->registry->register('product', $base);
        $productTableHtml = $block->setTemplate('Magento_Catalog::product/view/attributes.phtml')->toHtml();
        $resultHtmlStart = strpos($productTableHtml, '<tbody>')+strlen('<tbody>');
        $resultHtmlEnd = strpos($productTableHtml, '</tbody>');
        $resultHtml = substr($productTableHtml, $resultHtmlStart, ($resultHtmlEnd-$resultHtmlStart));
        $this->registry->unregister('product');
        $this->registry->register('product', $currentValue);
        return $resultHtml;
    }
}
