<?php

/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */

namespace Wyomind\ElasticsearchCore\Block\Adminhtml\System\Config\Form\Field;

use Magento\Framework\Option\ArrayInterface;

/**
 * Class LayerUpdateMethod
 * @package Wyomind\ElasticsearchCore\Block\Adminhtml\System\Config\Form\Field
 */
class LayerUpdateMethod implements ArrayInterface
{
    /**
     * @return array
     */
    public function toOptionArray()
    {
        return [['value' => 1, 'label' => __('Disabled')], ['value' => 0, 'label' => __('Hidden')]];
    }

    /**
     * @return array
     */
    public function toArray()
    {
        return [0 => __('Disabled'), 1 => __('Hidden')];
    }
}
