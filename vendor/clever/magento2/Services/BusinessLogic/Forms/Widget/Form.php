<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\Forms\Widget;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\Contracts\FormCacheService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\Exceptions\FailedToRetrieveFormCacheException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use Magento\Framework\Data\OptionSourceInterface;

class Form implements OptionSourceInterface
{
    /**
     * @var mixed[]
     */
    protected $_options = [];

    /**
     * @var FormCacheService
     */
    private $formCacheService;

    /**
     * @return mixed[]
     */
    public function toOptionArray(): array
    {
        try {
            $forms = $this->getFormCacheService()->getForms();

            if ($forms) {
                foreach ($forms as $form) {
                    $this->_options[] = [
                        'value' => $form->getApiId(),
                        'label' => $form->getName(),
                        'content' => $form->getContent()
                    ];
                }
            }

            return $this->_options;
        } catch (FailedToRetrieveFormCacheException $e) {
            return $this->_options;
        }
    }

    /**
     * @return FormCacheService
     */
    private function getFormCacheService(): FormCacheService
    {
        if ($this->formCacheService === null) {
            /** @var FormCacheService $formCacheService */
            $formCacheService = ServiceRegister::getService(FormCacheService::CLASS_NAME);
            $this->formCacheService = $formCacheService;
        }

        return $this->formCacheService;
    }
}
