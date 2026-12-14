<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Segment\Contracts;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Segment\DTO\Segment;

/**
 * Interface SegmentService
 *
 * @package CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Segment\Contracts
 */
interface SegmentService
{
    const CLASS_NAME = __CLASS__;

    /**
     * Retrieves list of available segments.
     *
     * @return Segment[] The list of available segments.
     */
    public function getSegments();

    /**
     * Returns segment filtered by condition
     *
     * @param string $filter
     *
     * @return Segment|null
     */
    public function getSegment($filter);
}
