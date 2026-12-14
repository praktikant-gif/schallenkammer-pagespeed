<?php

namespace CleverReach\CleverReachIntegration\ViewModel\Forms;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\Contracts\FormCacheService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\Entities\Form;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\Exceptions\FailedToRetrieveFormCacheException;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Group\Contracts\GroupService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\Logger;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * Class FormsData
 *
 * @package CleverReach\CleverReachIntegration\ViewModel\Forms
 */
class FormsData implements ArgumentInterface
{
    /**
     * @return Form[]
     */
    public function getForms(): array
    {
        try {
            return $this->getFormCacheService()->getForms();
        } catch (FailedToRetrieveFormCacheException $e) {
            Logger::logError($e->getMessage(), 'Integration');
            return [];
        }
    }

    /**
     * @return string
     */
    public function getGroupName(): string
    {
        return $this->getGroupService()->getName();
    }

    /**
     * @param string $formApiId
     *
     * @return string
     */
    public function getFormCode(string $formApiId): string
    {
        $widgetString = '{{widget type="CleverReach\CleverReachIntegration\Block\Widget\Form" cr_select_form="%s"}}';

        return sprintf($widgetString, $formApiId);
    }

    /**
     * @return FormCacheService
     */
    private function getFormCacheService(): FormCacheService
    {
        /** @var FormCacheService $formCacheService */
        $formCacheService = ServiceRegister::getService(FormCacheService::CLASS_NAME);

        return $formCacheService;
    }

    /**
     * @return GroupService
     */
    private function getGroupService(): GroupService
    {
        /** @var GroupService $groupService */
        $groupService = ServiceRegister::getService(GroupService::CLASS_NAME);

        return $groupService;
    }
}
