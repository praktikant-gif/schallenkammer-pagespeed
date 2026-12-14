<?php

namespace CleverReach\CleverReachIntegration\Model\ResourceModel;

use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * Class CrMailingEntity
 *
 * @package CleverReach\CleverReachIntegration\Model\ResourceModel
 */
class CrMailingEntity extends AbstractDb
{
    /**
     * Resource model initialization.
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init('cleverreach_cr_mailing_entity', 'id');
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
     * @param int $orderId
     * @param string $crMailing
     *
     * @return void
     *
     * @throws LocalizedException
     */
    public function saveCrMailing(int $orderId, string $crMailing): void
    {
        /** @var AdapterInterface $connection */
        $connection = $this->getConnection();
        $data = [
            'order_id' => $orderId,
            'cr_mailing' => $crMailing
        ];

        $connection->insert($this->getMainTable(), $data);
    }

    /**
     * @param int $orderId
     *
     * @return string
     *
     * @throws LocalizedException
     */
    public function getCrMailing(int $orderId): string
    {
        /** @var AdapterInterface $connection */
        $connection = $this->getConnection();

        $select = $connection->select()
            ->from($this->getMainTable())
            ->where('order_id = ?', $orderId);

        $result = $connection->fetchRow($select);

        if (!$result) {
            return '';
        }

        return $result['cr_mailing'];
    }
}
