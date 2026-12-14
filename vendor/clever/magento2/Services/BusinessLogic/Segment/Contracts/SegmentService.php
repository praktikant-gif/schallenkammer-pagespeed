<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\Segment\Contracts;

interface SegmentService
{
    /**
     * Retrieves list of segments names.
     *
     * @return string[]
     */
    public function getSegmentsNames(): array;
}
