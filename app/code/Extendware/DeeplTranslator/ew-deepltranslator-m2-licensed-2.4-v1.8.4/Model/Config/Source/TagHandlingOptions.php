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

class TagHandlingOptions implements OptionSourceInterface
{
    public function toOptionArray()
    {
        return [
            ['value' => 'html', 'label' => __('HTML')],
            ['value' => 'xml', 'label' => __('XML')]
        ];
    }
}
