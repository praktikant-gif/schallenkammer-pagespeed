<?php

namespace CleverReach\CleverReachIntegration\Model\AbandonedCartRecords;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Contracts\RecoveryEmailStatus;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * Class RecoveryEmailOptions
 *
 * @package CleverReach\CleverReachIntegration\Model\AbandonedCartRecords
 */
class RecoveryEmailOptions implements OptionSourceInterface
{
    /**
     * @inheirtDoc
     *
     * @return mixed[]
     */
    public function toOptionArray(): array
    {
        return [
            [
                'value' => RecoveryEmailStatus::SENT,
                'label' => __('Sent'),
            ],
            [
                'value' => RecoveryEmailStatus::NOT_SENT,
                'label' => __('Not sent'),
            ],
            [
                'value' => RecoveryEmailStatus::SENDING,
                'label' => __('Sending'),
            ],
            [
                'value' => RecoveryEmailStatus::PENDING,
                'label' => __('Pending'),
            ],
        ];
    }
}
