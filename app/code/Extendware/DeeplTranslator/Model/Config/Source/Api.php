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
declare(strict_types=1);
namespace Extendware\DeeplTranslator\Model\Config\Source;

class Api implements \Magento\Framework\Option\ArrayInterface
{
    /**
     * @return array[]
     */
    public function toOptionArray()
    {
        return [['value' => 'paid', 'label' => __('paid')], ['value' => 'free', 'label' => __('free')]];
    }

    /**
     * @return array
     */
    public function toArray()
    {
        return ['paid' => __('paid'), 'free' => __('free')];
    }
}
