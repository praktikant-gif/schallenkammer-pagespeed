<?php

namespace CleverReach\CleverReachIntegration\Block\Widget;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\Contracts\FormCacheService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\Exceptions\FailedToRetrieveFormCacheException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\Logger;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Forms\ContentTransformer;
use Magento\Framework\View\Element\Template;
use Magento\Widget\Block\BlockInterface;

class Form extends Template implements BlockInterface
{
    /**
     * @var string
     */
    protected $_template = 'widget/forms.phtml';

    /**
     * @var FormCacheService
     */
    private $formCacheService;

    /**
     * @param string $formId
     *
     * @return string
     */
    public function transformForm(string $formId): string
    {
        $formContent = '';

        try {
            $formEntity = $this->getFormService()->getFormByApiId($formId);
            $formContent = $formEntity->getContent();
        } catch (FailedToRetrieveFormCacheException $e) {
            Logger::logError($e->getMessage(), 'Integration');
        } finally {
            /** @var string $transformedForm */
            $transformedForm = ContentTransformer::transform($formContent);

            return $transformedForm;
        }
    }

    /**
     * @return FormCacheService
     */
    private function getFormService(): FormCacheService
    {
        if ($this->formCacheService === null) {
            /** @var FormCacheService $service formCacheService */
            $service = ServiceRegister::getService(FormCacheService::CLASS_NAME);
            $this->formCacheService = $service;
        }

        return $this->formCacheService;
    }
}
