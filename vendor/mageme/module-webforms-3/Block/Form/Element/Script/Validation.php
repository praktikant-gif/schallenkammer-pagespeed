<?php
/**
 * MageMe
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the MageMe.com license that is
 * available through the world-wide-web at this URL:
 * https://mageme.com/license
 *
 * DISCLAIMER
 *
 * Do not edit or add to this file if you wish to upgrade this extension to a newer
 * version in the future.
 *
 * Copyright (c) MageMe (https://mageme.com)
 **/

namespace MageMe\WebForms\Block\Form\Element\Script;

use MageMe\WebForms\Block\Form\Element\AbstractElement;

class Validation extends AbstractElement
{
    const ADDITIONAL_VALIDATION_TEMPLATES = 'additional_validation_templates';

    /**
     * @inheritdoc
     */
    protected $_template = self::TEMPLATE_PATH . 'script/validation.phtml';

    /**
     * @return array
     */
    public function getAdditionalValidationTemplates(): array
    {
        $arr = $this->getData(self::ADDITIONAL_VALIDATION_TEMPLATES);
        return is_array($arr) ? $arr : [];
    }

    /**
     * @param array $templates
     * @return $this
     */
    public function setAdditionalValidationTemplates(array $templates): Validation
    {
        $this->setData(self::ADDITIONAL_VALIDATION_TEMPLATES, $templates);
        return $this;
    }

    /**
     * @param string $template
     * @return $this
     */
    public function addAdditionalValidationTemplate(string $template): Validation
    {
        $arr = $this->getData(self::ADDITIONAL_VALIDATION_TEMPLATES);
        $arr = is_array($arr) ? $arr : [];
        $this->setAdditionalValidationTemplates(array_merge($arr, [$template]));
        return $this;
    }
}