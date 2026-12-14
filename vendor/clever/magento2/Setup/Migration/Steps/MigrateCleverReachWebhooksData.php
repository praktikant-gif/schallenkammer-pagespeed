<?php

namespace CleverReach\CleverReachIntegration\Setup\Migration\Steps;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\ReceiverEventsService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Setup\DatabaseHandler;

/**
 * Class MigrateCleverReachWebhooksData
 *
 * @package CleverReach\CleverReachIntegration\Setup\Migration\Steps
 */
class MigrateCleverReachWebhooksData extends Step
{
    /**
     * Migrate CleverReach webhooks data.
     *
     * @param DatabaseHandler $db
     */
    public function execute(DatabaseHandler $db): void
    {
        $callToken = $db->getConfigValue('CLEVERREACH_EVENT_CALL_TOKEN');
        $verificationToken = $db->getConfigValue('CLEVERREACH_EVENT_VERIFICATION_TOKEN');

        $this->getReceiverEventsService()->setCallToken($callToken);
        $this->getReceiverEventsService()->setVerificationToken($verificationToken);
    }

    /**
     * @return ReceiverEventsService
     */
    private function getReceiverEventsService(): ReceiverEventsService
    {
        /** @var ReceiverEventsService $receiverEventsService */
        $receiverEventsService = ServiceRegister::getService(ReceiverEventsService::class);

        return $receiverEventsService;
    }
}
