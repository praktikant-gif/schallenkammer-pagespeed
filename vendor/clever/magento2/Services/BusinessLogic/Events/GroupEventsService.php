<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\Events;

use CleverReach\CleverReachIntegration\Helper\Url;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Group\GroupEventsService as BaseGroupEventsService;

/**
 * Class GroupEventsService
 *
 * @package CleverReach\CleverReachIntegration\Services\BusinessLogic\Events
 */
class GroupEventsService extends BaseGroupEventsService
{
    /**
     * @var Url
     */
    private $url;

    /**
     * GroupEventsService constructor.
     *
     * @param Url $url
     */
    public function __construct(Url $url)
    {
        $this->url = $url;
    }

    /**
     * Retrieves url that will listen to group event.
     *
     * @return string
     */
    public function getEventUrl(): string
    {
        return $this->url->getFrontUrl('cleverreach/webhook/groupeventwebhook');
    }
}
