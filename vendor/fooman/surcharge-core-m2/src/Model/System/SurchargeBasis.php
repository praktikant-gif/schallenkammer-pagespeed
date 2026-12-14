<?php
/**
 * @copyright Copyright (c) 2016 Fooman Limited (http://www.fooman.co.nz)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Fooman\Surcharge\Model\System;

class SurchargeBasis
{
    public const BASED_ON_SUBTOTAL = 'subtotal';
    public const BASED_ON_SHIPPING = 'shipping';
    public const BASED_ON_SURCHARGES = 'surcharge';

    public function toOptionArray()
    {
        return [
            ['value' => self::BASED_ON_SUBTOTAL, 'label' => __('Subtotal (Excluding Tax)')],
            ['value' => self::BASED_ON_SHIPPING, 'label' => __('Shipping (Excluding Tax)')],
            ['value' => self::BASED_ON_SURCHARGES, 'label' => __('Other Surcharges')]
        ];
    }
}
