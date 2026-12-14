<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\Tasks\Cache\Subtasks;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\Contracts\FormCacheService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\DTO\Form;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Configuration\ConfigurationManager;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\Task;

abstract class FormCacheUpdater extends Task
{
    /**
     * @var callable $formsProvider
     */
    protected $formsProvider;

    /**
     * Sets a function that will provide current forms that must be cached.
     *
     * @param callable $formsProvider
     *
     * @return void
     */
    public function setFormsProvider(callable $formsProvider)
    {
        $this->formsProvider = $formsProvider;
    }

    /**
     * @return \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\DTO\Form[]
     */
    protected function getForms()
    {
        return call_user_func($this->formsProvider);
    }

    /**
     * @return FormCacheService
     */
    protected function getFromCacheService()
    {
        /** @var FormCacheService $formCacheService */
        $formCacheService = ServiceRegister::getService(FormCacheService::CLASS_NAME);

        return $formCacheService;
    }

    /**
     * @return ConfigurationManager
     */
    protected function getConfigManager()
    {
        /** @var ConfigurationManager $configurationManager */
        $configurationManager = ServiceRegister::getService(ConfigurationManager::CLASS_NAME);

        return $configurationManager;
    }

    /**
     * Translate dto to entity.
     *
     * @param \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\DTO\Form $dto
     *
     * @return \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\Entities\Form
     */
    protected function translateDtoToEntity(Form $dto)
    {
        $entity = new \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\Entities\Form();
        $entity->setApiId($dto->getId());
        $entity->setContent($dto->getContent());
        $entity->setContext($this->getConfigManager()->getContext());
        $entity->setCustomerTableId($dto->getCustomerTableId());
        $entity->setName($dto->getName());

        return $entity;
    }
}
