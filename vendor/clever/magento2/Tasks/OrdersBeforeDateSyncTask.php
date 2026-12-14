<?php

namespace CleverReach\CleverReachIntegration\Tasks;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Tasks\Composite\Context\ExecutionContext;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Tasks\Composite\ReceiverSyncTask;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Serializer\Serializer;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\CompositeTask;

/**
 * Class OrdersBeforeDateSyncTask
 *
 * @package CleverReach\CleverReachIntegration\Tasks
 */
class OrdersBeforeDateSyncTask extends CompositeTask
{
    /**
     * @var ExecutionContext
     */
    private $executionContext;

    /**
     * OrdersBeforeDateSyncTask constructor.
     */
    public function __construct()
    {
        parent::__construct($this->getSubTasks());

        $this->executionContext = new ExecutionContext();
    }

    /**
     * Gets execution context.
     *
     * @return ExecutionContext
     */
    public function getExecutionContext(): ExecutionContext
    {
        return $this->executionContext;
    }

    /**
     * @inheritDoc
     */
    public function serialize(): string
    {
        return Serializer::serialize(
            [
                'parent' => parent::serialize(),
                'executionContext' => Serializer::serialize($this->executionContext),
            ]
        );
    }

    /**
     * @param mixed $serialized
     *
     * @return void
     */
    public function unserialize($serialized): void
    {
        $unserialized = Serializer::unserialize($serialized);
        parent::unserialize($unserialized['parent']);
        $this->executionContext = Serializer::unserialize($unserialized['executionContext']);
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
        return false;
    }

    /**
     * Gets subtasks.
     *
     * @return int[]
     */
    private function getSubTasks()
    {
        return [
            BuyersEmailsResolverTask::class => 20,
            ReceiverSyncTask::class => 80
        ];
    }

    /**
     * @inheritDoc
     */
    protected function createSubTask($taskKey)
    {
        if ($taskKey === BuyersEmailsResolverTask::class) {
            $task = new BuyersEmailsResolverTask();
            $task->setExecutionContextProvider([$this, 'getExecutionContext']);
            return $task;
        }

        return new ReceiverSyncTask($this->executionContext->syncConfiguration);
    }
}
