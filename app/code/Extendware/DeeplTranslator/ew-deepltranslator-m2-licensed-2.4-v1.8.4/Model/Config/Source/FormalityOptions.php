<?php
/*
 * web-vision GmbH
 * Do not edit or add to this file if you wish to upgrade Magento to newer
 * versions in the future. If you wish to customize Magento for your
 * needs please refer to https://www.web-vision.de for more information.
 * @category    Extendware
 * @copyright   Copyright (c) 2001-2022 web-vision GmbH (https://www.web-vision.de)
 * @author      Bushra Asif <bushra@web-vision.de>
 */

namespace Extendware\DeeplTranslator\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class FormalityOptions implements OptionSourceInterface
{
    public function toOptionArray()
    {
        return [
            ['value' => 'default', 'label' => __('Default')],
            ['value' => 'more', 'label' => __('More Formal')],
            ['value' => 'less', 'label' => __('Less Formal')],
            ['value' => 'prefer_more', 'label' => __('Prefer More Formal')],
            ['value' => 'prefer_less', 'label' => __('Prefer Less Formal')],
        ];
    }
}
