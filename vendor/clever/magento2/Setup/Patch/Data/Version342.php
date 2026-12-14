<?php

namespace CleverReach\CleverReachIntegration\Setup\Patch\Data;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\Entities\Form;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Stats\Entity\Stats;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\SyncSettings\Entities\EnabledServicesChangeLog;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Configuration\ConfigEntity;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\RepositoryNotRegisteredException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\RepositoryRegistry;
use CleverReach\CleverReachIntegration\Repository\BaseRepository;
use CleverReach\CleverReachIntegration\Setup\Patch\AbstractPatch;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Setup\Patch\DataPatchInterface;

class Version342 extends AbstractPatch implements DataPatchInterface
{
    /**
     * Entities for migration
     *
     * @var string[]
     */
    protected static $dataResourcesEntities = [
        ConfigEntity::class,
        Form::class,
        EnabledServicesChangeLog::class,
        Stats::class,
    ];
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
     * @return $this|Version342
     *
     * @throws QueryFilterInvalidParamException
     * @throws RepositoryNotRegisteredException
     * @throws LocalizedException
     */
    public function apply(): Version342
    {
        $this->moduleDataSetup->getConnection()->startSetup();

        foreach (self::$dataResourcesEntities as $dataResourcesEntity) {
            $this->migrateEntityFromBaseToResourcesEntityTable($dataResourcesEntity);
        }

        $this->moduleDataSetup->getConnection()->endSetup();

        return $this;
    }

    /**
     * @return string
     */
    public static function getVersion(): string
    {
        return '3.4.2';
    }

    /**
     * Migrates given entity from base entity table to data resources entity table.
     *
     * @throws RepositoryNotRegisteredException
     * @throws QueryFilterInvalidParamException
     * @throws LocalizedException
     */
    private function migrateEntityFromBaseToResourcesEntityTable(string $entityName): void
    {
        $baseRepository = new BaseRepository();
        $baseRepository->setEntityClass($entityName);
        $arrayOfEntities = $baseRepository->select();
        $resourcesDataRepository = RepositoryRegistry::getRepository($entityName);

        foreach ($arrayOfEntities as $entity) {
            $id = $entity->getId();
            $entity->setId(0);
            $resourcesDataRepository->save($entity);
            $entity->setId($id);
            $baseRepository->delete($entity);
        }
    }
}
