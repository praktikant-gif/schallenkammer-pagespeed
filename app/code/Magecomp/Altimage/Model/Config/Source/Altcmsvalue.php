<?php

namespace Magecomp\Altimage\Model\Config\Source;

class Altcmsvalue implements \Magento\Framework\Option\ArrayInterface
{
    public function toOptionArray()
    {
        return [
            ['value' => 'page_title', 'label' => __('Page Title')],
            ['value' => 'content_heading', 'label' => __('Content heading')]
        ];
    }
}