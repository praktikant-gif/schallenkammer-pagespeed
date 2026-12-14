<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\Automation\Multistore;

use CleverReach\CleverReachIntegration\Helper\Url;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Interfaces\Required\AutomationWebhooksService as AutomationWebhooksServiceInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Class AutomationWebhooksService
 *
 * @package CleverReach\CleverReachIntegration\Services\BusinessLogic\Multistore
 */
class WebhooksService implements AutomationWebhooksServiceInterface
{
    /**
     * @var Url
     */
    private $url;

    /**
     * ReceiverEventsService constructor.
     *
     * @param Url $url
     */
    public function __construct(Url $url)
    {
        $this->url = $url;
    }

    /**
     * @param mixed $automationId
     *
     * @return string
     *
     * @throws NoSuchEntityException
     */
    public function getWebhookUrl($automationId): string
    {
        return $this->url->getFrontUrl('cleverreach/webhook/automationeventwebhook', ['crAutomationId' => $automationId]);
    }
}
