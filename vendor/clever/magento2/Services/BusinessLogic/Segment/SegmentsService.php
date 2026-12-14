<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\Segment;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Tag\Tag;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Segment\DTO\Segment;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Segment\SegmentService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Segment\Contracts\SegmentService as SegmentServiceInterface;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Tag\TagService;

/**
 * Class SegmentsService
 *
 * @package CleverReach\CleverReachIntegration\Services\BusinessLogic
 */
class SegmentsService extends SegmentService implements SegmentServiceInterface
{
    /**
     * @var TagService
     */
    private $tagService;

    /**
     * SegmentsService constructor.
     *
     * @param $tagService TagService
     */
    public function __construct(TagService $tagService)
    {
        $this->tagService = $tagService;
    }

    /**
     * Retrieves list of available segments.
     *
     * @return Segment[] The list of available segments.
     */
    public function getSegments(): array
    {
        $tags = $this->tagService->getTags();

        return $this->transformToSegments($tags);
    }

    /**
     * @return string[]
     */
    public function getSegmentsNames(): array
    {
        $segmentsNames = [];
        $segments = $this->getSegments();

        foreach ($segments as $segment) {
            $segmentsNames[] = $segment->getName();
        }

        return $segmentsNames;
    }

    /**
     * @param Tag[] $tags
     *
     * @return Segment[]
     */
    private function transformToSegments(array $tags): array
    {
        $segments = [];

        foreach ($tags as $tag) {
            $segments[] = $tag->toSegment();
        }

        return $segments;
    }
}
