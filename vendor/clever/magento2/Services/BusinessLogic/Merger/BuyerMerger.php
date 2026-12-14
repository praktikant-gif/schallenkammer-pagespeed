<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\Merger;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Receiver;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Merger\Merger;

/**
 * Class BuyerMerger
 *
 * @package CleverReach\CleverReachIntegration\Services\BusinessLogic\Merger
 */
class BuyerMerger extends Merger
{
    public const CLASS_NAME = __CLASS__;

    protected static $instance;

    /**
     * @param Receiver $from
     * @param Receiver $to
     */
    public function merge(Receiver $from, Receiver $to): void
    {
        parent::merge($from, $to);

        $to->setOrderItems($from->getOrderItems());
    }
}
