<?php

namespace CleverReach\CleverReachIntegration\Plugin\Wysiwyg;

use Magento\Cms\Model\Wysiwyg\Config as Subject;
use Magento\Framework\DataObject;

class ConfigPlugin
{
    /**
     * @var AddCrFormPlugin
     */
    private $addCrForm;

    /**
     * ConfigPlugin constructor.
     *
     * @param AddCrFormPlugin $addCrForm
     */
    public function __construct(
        AddCrFormPlugin $addCrForm
    ) {
        $this->addCrForm = $addCrForm;
    }

    /**
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     * @param Subject $subject
     * @param DataObject $config
     * @return DataObject
     */
    public function afterGetConfig(Subject $subject, DataObject $config): DataObject
    {
        $addCrFormPluginSettings = $this->addCrForm->getPluginSettings($config);
        $config->addData($addCrFormPluginSettings);
        return $config;
    }
}
