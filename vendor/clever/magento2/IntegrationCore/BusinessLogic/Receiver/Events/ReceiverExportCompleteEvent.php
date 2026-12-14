<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Events;

use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Utility\Events\Event;

class ReceiverExportCompleteEvent extends Event
{
    const CLASS_NAME = __CLASS__;

    /** @var int */
    protected $synchronizedReceiversCount;

    /**
     * ReceiverExportCompleteEvent constructor.
     *
     * @param int $synchronizedReceiversCount
     */
    public function __construct($synchronizedReceiversCount)
    {
        $this->synchronizedReceiversCount = $synchronizedReceiversCount;
    }

    /**
     * @return int
     */
    public function getSynchronizedReceiversCount()
    {
        return $this->synchronizedReceiversCount;
    }
}
