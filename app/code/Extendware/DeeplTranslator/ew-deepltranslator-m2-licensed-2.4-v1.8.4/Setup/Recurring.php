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
namespace Extendware\DeeplTranslator\Setup;

use Extendware\Core\Api\Data\ExtendwareModuleInterfaceFactory;
use Extendware\Core\Model\ExtendwareModuleFactory;
use Extendware\Core\Model\ExtendwareModuleRepository;
use Magento\Framework\Module\Manager;
use Magento\Framework\Setup\InstallSchemaInterface;
use Magento\Framework\Setup\ModuleContextInterface;
use Magento\Framework\Setup\SchemaSetupInterface;

class Recurring implements InstallSchemaInterface
{
    const DEEPL_MODULE = 'Extendware_DeeplTranslator';
    /**
     * @var ExtendwareModuleInterfaceFactory
     */
    protected $extendwareModuleFactory;

    /**
     * @var ExtendwareModuleRepository
     */
    protected $extendwareModuleRepository;

    /**
     * @var Manager
     */
    protected $moduleManager;

    /**
     * @param ExtendwareModuleFactory $extendwareModuleFactory
     * @param ExtendwareModuleRepository $extendwareModuleRepository
     * @param Manager $moduleManager
     */
    public function __construct(
        ExtendwareModuleFactory $extendwareModuleFactory,
        ExtendwareModuleRepository $extendwareModuleRepository,
        Manager $moduleManager
    ) {
        $this->extendwareModuleFactory = $extendwareModuleFactory;
        $this->extendwareModuleRepository = $extendwareModuleRepository;
        $this->moduleManager = $moduleManager;
    }

    /**
     * @param SchemaSetupInterface $setup
     * @param ModuleContextInterface $context
     *
     * @throws \Magento\Framework\Exception\CouldNotSaveException
     *
     * @return void
     */
    public function install(SchemaSetupInterface $setup, ModuleContextInterface $context)
    {
        $setup->startSetup();
        $extendModule = $this->extendwareModuleFactory->create();
        $extendModule->load(self::DEEPL_MODULE, 'module_name');
        if ($this->isModuleActive(self::DEEPL_MODULE) && $extendModule->getId() && $extendModule->getModuleActive() != 1) {
            $extendModule->setModuleActive(1);
            $this->extendwareModuleRepository->save($extendModule);
        }

        $setup->endSetup();
    }

    /**
     * @param $moduleName
     *
     * @return bool
     */
    public function isModuleActive($moduleName)
    {
        return $this->moduleManager->isEnabled($moduleName);
    }
}
