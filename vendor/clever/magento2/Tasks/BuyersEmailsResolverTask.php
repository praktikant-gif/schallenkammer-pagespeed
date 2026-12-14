<?php

namespace CleverReach\CleverReachIntegration\Tasks;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Contracts\ExecutionContextAware;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Tasks\Composite\Configuration\SyncConfiguration;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\Task;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Customers\BuyerService;

/**
 * Class BuyersEmailsResolverTask
 *
 * @package CleverReach\CleverReachIntegration\Tasks
 */
class BuyersEmailsResolverTask extends Task implements ExecutionContextAware
{
    /**
     * @var callable
     */
    private $executionContextProvider;

    /**
     * @return void
     */
    public function execute(): void
    {
        $configuration = new SyncConfiguration($this->getBuyerService()->getReceiverEmails(), [], true);
        $this->getExecutionContext()->syncConfiguration = $configuration;
        $this->reportProgress(100);
    }

    /**
     * @return BuyerService
     */
    public function getBuyerService(): BuyerService
    {
        /** @var BuyerService $buyerService */
        $buyerService = ServiceRegister::getService(BuyerService::class);

        return $buyerService;
    }

    /**
     * @inheritDoc
     */
    public function setExecutionContextProvider($provider)
    {
        $this->executionContextProvider = $provider;
    }

    /**
     * Returns task identifying attributes.
     *
     * @return mixed[]
     */
    public function getEqualityComponents(): array
    {
        return $this->toArray();
    }

    /**
     * Return true if task is archivable.
     *
     * @return bool
     */
    public function isArchivable(): bool
    {
        return true;
    }

    /**
     * @return mixed
     */
    protected function getExecutionContext()
    {
        return call_user_func($this->executionContextProvider);
    }
}
