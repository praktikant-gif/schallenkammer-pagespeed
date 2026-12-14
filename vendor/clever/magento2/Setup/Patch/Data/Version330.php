<?php

namespace CleverReach\CleverReachIntegration\Setup\Patch\Data;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Contracts\RecoveryEmailStatus;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Entities\AutomationRecord;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Scheduler\Models\DailySchedule;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Scheduler\Models\Schedule;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\RepositoryNotRegisteredException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\QueryFilter\Operators;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\QueryFilter\QueryFilter;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\RepositoryRegistry;
use CleverReach\CleverReachIntegration\Setup\Patch\AbstractPatch;
use Magento\Framework\Setup\Patch\DataPatchInterface;

class Version330 extends AbstractPatch implements DataPatchInterface
{
    /**
     * @return array|string[]
     */
    public static function getDependencies(): array
    {
        return [];
    }

    /**
     * @return array|string[]
     */
    public function getAliases(): array
    {
        return [];
    }

    /**
     * @return $this|Version330
     *
     * @throws QueryFilterInvalidParamException
     * @throws RepositoryNotRegisteredException
     */
    public function apply(): Version330
    {
        $this->moduleDataSetup->getConnection()->startSetup();

        $recordRepository = RepositoryRegistry::getRepository(AutomationRecord::getClassName());
        $scheduleRepository = RepositoryRegistry::getRepository(Schedule::getClassName());
        $records = $recordRepository->select();
        /** @var AutomationRecord $record */
        foreach ($records as $record) {
            $scheduleFilter = (new QueryFilter())->where('id', Operators::EQUALS, $record->getScheduleId());
            /** @var DailySchedule $schedule */
            $schedule = $scheduleRepository->selectOne($scheduleFilter);
            if ($schedule) {
                $schedule->setNextSchedule();
                $record->setScheduledTime($schedule->getNextSchedule());
            }

            $record->setStatus(RecoveryEmailStatus::PENDING);
            $record->setIsRecovered(false);

            $recordRepository->update($record);
        }

        $this->moduleDataSetup->getConnection()->endSetup();

        return $this;
    }

    /**
     * @return string
     */
    public static function getVersion(): string
    {
        return '3.3.0';
    }
}
