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

namespace MageMe\WebForms\Config\Options\Statistics;

use MageMe\WebForms\Helper\Statistics\FormStat;
use Magento\Framework\Data\OptionSourceInterface;

class Statistics implements OptionSourceInterface
{
    /**
     * @inheritDoc
     */
    public function toOptionArray(): array
    {
        return [
            [
                'label' => __('All'),
                'value' => FormStat::RESULT_ALL,
            ],
            [
                'label' => __('Unread'),
                'value' => FormStat::RESULT_UNREAD,
            ],
            [
                'label' => __('Replied'),
                'value' => FormStat::RESULT_REPLIED,
            ],
            [
                'label' => __('Follow Up'),
                'value' => FormStat::RESULT_FOLLOW_UP,
            ],
            [
                'label' => __('Not Approved'),
                'value' => FormStat::RESULT_STATUS_NOT_APPROVED,
            ],
            [
                'label' => __('Pending'),
                'value' => FormStat::RESULT_STATUS_PENDING,
            ],
            [
                'label' => __('Approved'),
                'value' => FormStat::RESULT_STATUS_APPROVED,
            ],
            [
                'label' => __('Completed'),
                'value' => FormStat::RESULT_STATUS_COMPLETED,
            ],
        ];
    }

}