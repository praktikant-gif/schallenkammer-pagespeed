<?php

namespace Swissup\Taxvat\Model\Config\Source;

class DiscountTax extends \Magento\Tax\Model\System\Config\Source\PriceType
{
    const OPTION_MAGENTO_CONFIG = 'default';

    public function toOptionArray()
    {
        $result = parent::toOptionArray();

        array_unshift($result, [
            'label' => __('Use Magento Config (Sales > Checkout > Tax > Calculation Settings > Apply Discount On Prices)'),
            'value' => self::OPTION_MAGENTO_CONFIG
        ]);

        return $result;
    }
}
