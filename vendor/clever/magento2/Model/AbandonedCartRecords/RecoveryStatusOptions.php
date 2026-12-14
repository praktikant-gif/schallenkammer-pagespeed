<?php

namespace CleverReach\CleverReachIntegration\Model\AbandonedCartRecords;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * Class RecoveryStatusOptions
 *
 * @package CleverReach\CleverReachIntegration\Model\AbandonedCartRecords
 */
class RecoveryStatusOptions implements OptionSourceInterface
{
    /**
     * @inheritDoc
     *
     * @return mixed[]
     */
    public function toOptionArray(): array
    {
        return [
            [
                'value' => 1,
                'label' => __('Recovered'),
            ],
            [
                'value' => 0,
                'label' => __('Not recovered'),
            ],
        ];
    }
}
