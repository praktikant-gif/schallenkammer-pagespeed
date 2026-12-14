<?php

namespace CleverReach\CleverReachIntegration\Repository;

use CleverReach\CleverReachIntegration\Model\ResourceModel\CrMailingEntity;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\Exception\LocalizedException;

class CrMailingRepository
{
    /**
     * Fully qualified name of this class.
     */
    public const THIS_CLASS_NAME = __CLASS__;

    /**
     * Name of the data resources entity table in database.
     */
    public const TABLE_NAME = 'cleverreach_cr_mailing_entity';

    /**
     * @var CrMailingEntity
     */
    protected $resourceEntity;

    public function __construct()
    {
        $this->resourceEntity = ObjectManager::getInstance()->create($this->getResourceEntity());
        $this->resourceEntity->setTableName(static::TABLE_NAME);
    }

    /**
     * @param int $orderId
     * @param string $crMailing
     *
     * @return void
     *
     * @throws LocalizedException
     */
    public function saveCrMailing(int $orderId, string $crMailing)
    {
        $this->resourceEntity->saveCrMailing($orderId, $crMailing);
    }

    /**
     * @param int $orderId
     *
     * @return string|null
     *
     * @throws LocalizedException
     */
    public function getCrMailing(int $orderId): ?string
    {
        return $this->resourceEntity->getCrMailing($orderId);
    }

    /**
     * Returns resource entity.
     *
     * @return string Resource entity class name.
     */
    protected function getResourceEntity(): string
    {
        return CrMailingEntity::class;
    }
}
