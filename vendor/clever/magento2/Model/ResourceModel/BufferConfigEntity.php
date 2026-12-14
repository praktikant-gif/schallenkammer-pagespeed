<?php

namespace CleverReach\CleverReachIntegration\Model\ResourceModel;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\EventsBuffering\Entities\BufferConfiguration;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * Class BufferConfigEntity
 *
 * @package CleverReach\CleverReachIntegration\Model\ResourceModel
 */
class BufferConfigEntity extends AbstractDb
{
    /**
     * Resource model initialization.
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init('cleverreach_buffer_config_entity', 'id');
    }

    /**
     * Set resource model table name.
     *
     * @param string $tableName Name of the database table.
     */
    public function setTableName(string $tableName): void
    {
        $this->_init($tableName, 'id');
    }

    /**
     * @param BufferConfiguration $bufferConfiguration
     *
     * @return void
     *
     * @throws LocalizedException
     */
    public function createConfiguration(BufferConfiguration $bufferConfiguration): void
    {
        /** @var AdapterInterface $connection */
        $connection = $this->getConnection();
        $data = [
            'context' => null,
            'interval_type' => $bufferConfiguration->getIntervalType(),
            'interval_time' => $bufferConfiguration->getInterval(),
            'next_run' => $bufferConfiguration->getNextRun(),
            'has_events' => $bufferConfiguration->isHasEvents(),
        ];

        $connection->insert($this->getMainTable(), $data);
    }

    /**
     * @param string $context
     * @return BufferConfiguration|null
     * @throws LocalizedException
     */
    public function getConfiguration(string $context): ?BufferConfiguration
    {
        /** @var AdapterInterface $connection */
        $connection = $this->getConnection();

        $select = $connection->select()
            ->from($this->getMainTable())
            ->where('context is NULL');

        $result = $connection->fetchRow($select);

        if (!$result) {
            return null;
        }

        return new BufferConfiguration(
            '',
            $result['interval_type'],
            $result['interval_time'],
            $result['next_run'],
            filter_var($result['has_events'], FILTER_VALIDATE_BOOLEAN)
        );
    }

    /**
     * @param int $fromTimestamp
     * @param bool $hasEvents
     *
     * @return array|BufferConfiguration[]
     *
     * @throws LocalizedException
     */
    public function getFilteredConfigurations(int $fromTimestamp, bool $hasEvents): array
    {
        $config = $this->getConfiguration('');

        if ($config && $config->getNextRun() <= $fromTimestamp && $config->isHasEvents() === $hasEvents) {
            return [$config];
        }

        return [];
    }

    /**
     * @param string $context
     * @param bool $hasEvents
     *
     * @return void
     *
     * @throws LocalizedException
     */
    public function updateHasEvents(string $context, bool $hasEvents): void
    {
        /** @var AdapterInterface $connection */
        $connection = $this->getConnection();
        $data = [
            'has_events' => $hasEvents,
        ];

        $connection->update($this->getMainTable(), $data, ['context is NULL']);
    }

    /**
     * @param string $context
     * @param int $nextRun
     *
     * @return void
     *
     * @throws LocalizedException
     */
    public function updateNextRun(string $context, int $nextRun): void
    {
        /** @var AdapterInterface $connection */
        $connection = $this->getConnection();
        $data = [
            'next_run' => $nextRun,
        ];

        $connection->update($this->getMainTable(), $data, ['context is NULL']);
    }

    /**
     * @param string $context
     * @param string $intervalType
     * @param int $interval
     * @param int $nextRun
     *
     * @return void
     *
     * @throws LocalizedException
     */
    public function saveInterval(string $context, string $intervalType, int $interval, int $nextRun): void
    {
        /** @var AdapterInterface $connection */
        $connection = $this->getConnection();
        $data = [
            'interval_type' => $intervalType,
            'interval_time' => $interval,
            'next_run' => $nextRun,
        ];

        $connection->update($this->getMainTable(), $data, ['context is NULL']);
    }
}
