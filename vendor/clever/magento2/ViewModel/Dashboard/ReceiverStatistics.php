<?php

namespace CleverReach\CleverReachIntegration\ViewModel\Dashboard;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Group\Contracts\GroupService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\InitialSynchronization\Tasks\Composite\InitialSyncTask;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Tasks\Composite\ReceiverSyncTask;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Tasks\Composite\SubscribeReceiverTask;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Tasks\Composite\UnsubscribeReceiverTask;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Stats\Contracts\SnapshotService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Stats\Entity\Stats;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Stats\Http\Proxy;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Exceptions\BaseException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\LogContextData;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\Logger;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\RepositoryClassException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\RepositoryNotRegisteredException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Interfaces\QueueItemRepository;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\QueryFilter\Operators;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\QueryFilter\QueryFilter;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\RepositoryRegistry;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * Class ReceiverStatistics
 *
 * @package CleverReach\CleverReachIntegration\ViewModel\Dashboard
 */
class ReceiverStatistics implements ArgumentInterface
{
    /**
     * @var Stats[]
     */
    private $snapshots;

    /**
     * ReceiverStatistics constructor.
     */
    public function __construct()
    {
        $this->snapshots = $this->getSnapshotService()->getSnapshots();
    }

    /**
     * Gets last sync time.
     *
     * @return false|string
     */
    public function getLastSyncTime()
    {
        $filter = new QueryFilter();

        try {
            $filter->where('taskType', Operators::IN, [
                SubscribeReceiverTask::getClassName(),
                UnsubscribeReceiverTask::getClassName(),
                ReceiverSyncTask::getClassName(),
                InitialSyncTask::getClassName()
            ]);

            $filter->where('status', Operators::EQUALS, 'completed');

            $filter->orderBy('queueTime', 'DESC');

            $task = $this->getStorage()->selectOne($filter);

            return $task ? date('d-m-Y H:i', $task->getFinishTimestamp()) : '';
        } catch (QueryFilterInvalidParamException|RepositoryClassException|RepositoryNotRegisteredException $e) {
            Logger::logError(
                "Unable to return last sync time: {$e->getMessage()}",
                'Integration',
                [new LogContextData('trace', $e->getTraceAsString())]
            );
        }

        return '';
    }

    /**
     * @return int
     */
    public function getCustomers(): int
    {
        try {
            $stats = $this->getStatsProxy()->getStats($this->getGroupService()->getId());
            $customers = $stats->getTotalReceiverCount();
        } catch (BaseException $e) {
            $customers = 0;
        }

        return $customers;
    }

    /**
     * @return int
     */
    public function getSubscribed(): int
    {
        $latestSnapshot = end($this->snapshots);

        return $latestSnapshot ? $latestSnapshot->getSubscribed() : 0;
    }


    /**
     * @return int
     */
    public function getUnsubscribed(): int
    {
        $latestSnapshot = end($this->snapshots);

        return $latestSnapshot ? $latestSnapshot->getUnsubscribed() : 0;
    }

    /**
     * Returns snapshot service
     *
     * @return SnapshotService
     */
    private function getSnapshotService(): SnapshotService
    {
        /** @var SnapshotService $snapShotService */
        $snapShotService = ServiceRegister::getService(SnapshotService::CLASS_NAME);

        return $snapShotService;
    }


    /**
     * @return GroupService
     */
    protected function getGroupService(): GroupService
    {
        /** @var GroupService $groupService */
        $groupService = ServiceRegister::getService(GroupService::class);

        return $groupService;
    }

    /**
     * @return Proxy
     */
    private function getStatsProxy(): Proxy
    {
        /** @var Proxy $statsProxy */
        $statsProxy =  ServiceRegister::getService(Proxy::class);

        return $statsProxy;
    }

    /**
     * Gets task storage.
     *
     * @return QueueItemRepository
     *
     * @throws RepositoryClassException
     * @throws RepositoryNotRegisteredException
     */
    private function getStorage(): QueueItemRepository
    {
        return RepositoryRegistry::getQueueItemRepository();
    }
}
