<?php

namespace Magecomp\Altimage\Model\Config\Source;

class Altproductvalue implements \Magento\Framework\Option\ArrayInterface
{
    public function toOptionArray()
    {
        return [
            ['value' => 'product_name', 'label' => __('Product Name')],
            ['value' => 'product_sku', 'label' => __('Product Sku')],
            ['value' => 'category_name', 'label' => __('Category Name')],
            ['value' => 'color', 'label' => __('Color')],
            ['value' => 'manufacturer', 'label' => __('Manufacturer')],
            ['value' => 'parent_category_name', 'label' => __('Parent Category Name')]
        ];
    }
}