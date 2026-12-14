<?php

namespace CleverReach\CleverReachIntegration\Plugin\Wysiwyg;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\Contracts\FormCacheService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\Entities\Form;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\Exceptions\FailedToRetrieveFormCacheException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use Magento\Framework\DataObject;
use Magento\Framework\View\Asset\Repository;

class AddCrFormPlugin
{
    public const PLUGIN_NAME = 'insertcrform';
    public const PLUGIN_VERSION = '3.0.0';

    /**
     * @var Repository
     */
    protected $assetRepo;

    /**
     * AddCrFormPlugin constructor.
     *
     * @param Repository $assetRepo
     */
    public function __construct(
        Repository $assetRepo
    ) {
        $this->assetRepo = $assetRepo;
    }

    /**
     * @param DataObject $config
     *
     * @return array<string,mixed>
     */
    public function getPluginSettings(DataObject $config): array
    {
        try {
            $forms = $this->formatForms($this->getFormCacheService()->getForms());
        } catch (FailedToRetrieveFormCacheException $e) {
            $forms = [];
        }

        $plugins = $config->getData('plugins');
        $plugins[] = [
            'name' => self::PLUGIN_NAME,
            'src' => $this->getPluginJsSrc(),
            'options' => [
                'title' => __('Add CleverReach Form'),
                'onclick' => 'this.showPopup()',
                'class' => 'insert-cr-form hidden plugin',
                'label' => __('CleverReach Form'),
                'source' => json_encode($forms),
                'widgetCode' => \CleverReach\CleverReachIntegration\Block\Widget\Form::class,
                'widgetField' => 'cr_select_form',
                'img' => '/img/cr-envelope.png',
                'info' => [
                    'longname' => 'CleverReach Form Plugin',
                    'author' => 'CleverReach',
                    'authorurl' => 'http://cleverreach.com',
                    'infourl' => 'http://cleverreach.com',
                    'version' => self::PLUGIN_VERSION
                ]
            ],

        ];

        return ['plugins' => $plugins];
    }

    /**
     * @return string
     */
    private function getPluginJsSrc(): string
    {
        return $this->assetRepo->getUrl(
            sprintf('CleverReach_CleverReachIntegration::js/tiny_mce/plugins/%s/editor_plugin.js', self::PLUGIN_NAME)
        );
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
     * @param Form[] $forms
     *
     * @return mixed[]
     */
    private function formatForms(array $forms): array
    {
        $formatedForms = [];
        if (!empty($forms)) {
            foreach ($forms as $form) {
                $formatedForms[] = ['value' => $form->getApiId(), 'text' => $form->getName()];
            }
        }

        return $formatedForms;
    }
}
