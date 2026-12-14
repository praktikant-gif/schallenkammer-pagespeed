<?php
/*
 * web-vision GmbH
 * Do not edit or add to this file if you wish to upgrade Magento to newer
 * versions in the future. If you wish to customize Magento for your
 * needs please refer to https://www.web-vision.de for more information.
 * @category    Extendware
 * @copyright   Copyright (c) 2001-2022 web-vision GmbH (https://www.web-vision.de)
 * @author      Bushra Asif <ba@web-vision.de>
 */
namespace Extendware\DeeplTranslator\Setup\Patch\Data;

use Extendware\Core\Api\Data\ExtendwareModuleInterfaceFactory;
use Extendware\Core\Model\ExtendwareModuleRepository;
use Magento\Framework\Module\Manager;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Framework\Setup\Patch\PatchRevertableInterface;

/**
 * Patch is mechanism, that allows to do atomic upgrade data changes
 */
class SetDataModule implements
    DataPatchInterface,
    PatchRevertableInterface
{
    /**
     * @var ModuleDataSetupInterface $moduleDataSetup
     */
    private $moduleDataSetup;

    /**
     * @var ExtendwareModuleInterfaceFactory
     */
    protected $extendwareModuleFactory;

    /** @var
     * \Extendware\Core\Model\ExtendwareModuleRepository
     */
    protected $extendwareModuleRepository;
    /**
     * @var Manager
     */
    protected $moduleManager;

    /**
     * @param ModuleDataSetupInterface $moduleDataSetup
     * @param ExtendwareModuleInterfaceFactory $extendwareModuleFactory
     * @param ExtendwareModuleRepository $extendwareModuleRepository
     */
    public function __construct(
        ModuleDataSetupInterface $moduleDataSetup,
        ExtendwareModuleInterfaceFactory $extendwareModuleFactory,
        ExtendwareModuleRepository $extendwareModuleRepository,
        Manager $moduleManager
    ) {
        $this->moduleDataSetup = $moduleDataSetup;
        $this->extendwareModuleFactory = $extendwareModuleFactory;
        $this->extendwareModuleRepository = $extendwareModuleRepository;
        $this->moduleManager = $moduleManager;
    }

    /**
     * Do Upgrade
     *
     * @throws \Magento\Framework\Exception\CouldNotSaveException
     *
     * @return void
     *
     */
    public function apply()
    {
        $this->moduleDataSetup->startSetup();
        $moduleName = 'Extendware_DeeplTranslator';

        $extendModule = $this->extendwareModuleFactory->create();
        //MODULE NAME SAME AS THE NAME IN PRODUCT
        $extendModule->setModuleName($moduleName);
        if ($this->moduleManager->isEnabled($moduleName)) {
            $extendModule->setModuleActive(1);
        } else {
            $extendModule->setModuleActive(0);
        }
        $this->extendwareModuleRepository->save($extendModule);
        $this->moduleDataSetup->endSetup();
    }

    /**
     * @inheritdoc
     */
    public function revert()
    {
    }

    /**
     * {@inheritdoc}
     */
    public function getAliases()
    {
        return [];
    }

    /**
     * {@inheritdoc}
     */
    public static function getDependencies()
    {
        return [
        ];
    }
}
