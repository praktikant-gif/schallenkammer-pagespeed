<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\Forms;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\FormService as BaseFormService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Configuration\Configuration;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\ConfigService;

/**
 * Class FormService
 *
 * @package CleverReach\CleverReachIntegration\Services\BusinessLogic
 */
class FormService extends BaseFormService
{
    /**
     * @var ConfigService
     */
    private $configService;

    /**
     * @inheritDoc
     */
    public function getDefaultFormName(): string
    {
        return $this->getConfigService()->getIntegrationName();
    }

    /**
     * @return ConfigService
     */
    private function getConfigService(): ConfigService
    {
        if ($this->configService === null) {
            /** @var ConfigService $configService */
            $configService = ServiceRegister::getService(Configuration::CLASS_NAME);
            $this->configService = $configService;
        }

        return $this->configService;
    }
}
