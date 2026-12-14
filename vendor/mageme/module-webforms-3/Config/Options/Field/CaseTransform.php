<?php
/**
 * MageMe
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the MageMe.com license that is
 * available through the world-wide-web at this URL:
 * https://mageme.com/license
 *
 * DISCLAIMER
 *
 * Do not edit or add to this file if you wish to upgrade this extension to a newer
 * version in the future.
 *
 * Copyright (c) MageMe (https://mageme.com)
 **/

namespace MageMe\WebForms\Config\Options\Field;

use Magento\Framework\Data\OptionSourceInterface;

class CaseTransform implements OptionSourceInterface
{
    const NO = 'no';
    const UPPER = 'upper';
    const LOWER = 'lower';

    /**
     * @inheritDoc
     */
    public function toOptionArray(): array
    {
        return [
            [
                'label' => __('No'),
                'value' => self::NO,
            ],
            [
                'label' => __('Uppercase'),
                'value' => self::UPPER,
            ],
            [
                'label' => __('Lowercase'),
                'value' => self::LOWER,
            ],
        ];
    }
}