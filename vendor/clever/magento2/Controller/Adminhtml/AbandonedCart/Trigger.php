<?php

namespace CleverReach\CleverReachIntegration\Controller\Adminhtml\AbandonedCart;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Interfaces\AutomationRecordService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\ResponseInterface;

class Trigger extends Action
{
    /**
     * @return ResponseInterface
     */
    public function execute(): ResponseInterface
    {
        try {
            $this->getAutomationRecordService()->triggerRecord($this->_request->getParam('recordId'));
        } catch (\Exception $exception) {
        }

        return $this->_redirect('cleverreach/content/abandonedcartrecords');
    }

    /**
     * Automation record service.
     *
     * @return AutomationRecordService
     */
    private function getAutomationRecordService(): AutomationRecordService
    {
        /** @var AutomationRecordService $automationRecordService */
        $automationRecordService = ServiceRegister::getService(AutomationRecordService::CLASS_NAME);

        return $automationRecordService;
    }
}
