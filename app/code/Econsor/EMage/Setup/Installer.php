<?php

namespace Econsor\EMage\Setup;

/**
 *
 */
class Installer {

    /**
     *
     */
    const MODULE_EMAGE_CONFIGURATION = 'Emage_Configuration';

    const MODULE_FIREGENTO_MAGESETUP = 'FireGento_MageSetup';

    const PATH_MODULE_SPLENDID_LOCALEPACK = '/vendor/splendidinternet/mage2-locale-de-de';

    /**
     * @var \Magento\Framework\Module\Manager
     */
    private $moduleManager;

    /**
     * @param \Magento\Framework\Module\Manager $moduleManager
     */
    public function __construct(
        \Magento\Framework\Module\Manager $moduleManager
    ) {
        $this->moduleManager = $moduleManager;
    }

    /**
     * @param string $module
     * @return bool
     */
    private function isEnabled(string $module): bool {
        return $this->moduleManager->isEnabled($module);
    }

    /**
     *
     */
    public function postInstallPackages(bool $isAuto = true) {
        try {
            if($isAuto === false || ($isAuto === true /** && get data table value for first automated execution, to prevent further unwanted automated executions */)) {
                if($this->isEnabled(self::MODULE_EMAGE_CONFIGURATION)) {
                    exec(PHP_BINARY.' bin/magento magesetup:setup:run');
                }

                if($this->isEnabled(self::MODULE_FIREGENTO_MAGESETUP)) {
                    exec(PHP_BINARY.' bin/magento e-mage:setup_install');
                }

                if(is_dir(BP.self::PATH_MODULE_SPLENDID_LOCALEPACK)) {
                    exec('rm pub/static/frontend/Magento/luma/de_DE/js-translation.json');
                }
            }
        } catch(\Exception $e) { }
	}
}
