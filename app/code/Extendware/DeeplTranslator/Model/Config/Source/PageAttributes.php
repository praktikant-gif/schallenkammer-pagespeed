<?php
/*
 * web-vision GmbH
 * Do not edit or add to this file if you wish to upgrade Magento to newer
 * versions in the future. If you wish to customize Magento for your
 * needs please refer to https://www.web-vision.de for more information.
 * @category    Extendware
 * @copyright   Copyright (c) 2001-2022 web-vision GmbH (https://www.web-vision.de)
 * @author      Parth Trivedi <parth@web-vision.de>
 */
namespace Extendware\DeeplTranslator\Model\Config\Source;

use Magento\Framework\Option\ArrayInterface;

class PageAttributes implements ArrayInterface
{
    /**
     * @return array
     */
    public function toOptionArray()
    {
        $options = [
            ['value' => 'title', 'label' => __('Page Title')],
            ['value' => 'content', 'label' => __('Page Content')],
            ['value' => 'content_heading', 'label' => __('Content Heading')],
            ['value' => 'meta_title', 'label' => __('Meta Title')],
            ['value' => 'meta_description', 'label' => __('Meta Description')],
            ['value' => 'meta_keywords', 'label' => __('Meta Keywords')],
        ];

        return $options;
    }
}
