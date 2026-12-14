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

namespace MageMe\WebForms\Block;

use MageMe\WebForms\Api\Data\FormInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Exception\ValidatorException;
use Magento\Widget\Block\BlockInterface;

/**
 *
 */
class SlideOutForm extends Form implements BlockInterface
{
    /**
     *
     */
    const SLIDE_OUT_TEMPLATE = 'form/slide_out.phtml';

    const DEFAULT_FORM_WIDTH = 400;
    const DEFAULT_BUTTON_WIDTH = 35;
    const DEFAULT_BUTTON_HEIGHT = 160;
    const IS_SLIDE_OUT = 'is_slide_out';

    /**
     * @return array
     */
    public function getFormData(): array
    {
        $formData[FormInterface::ID] = $this->getData(FormInterface::ID) ?: $this->configHelper->getSlideoutWebform($this->getStoreId());
        $this->setData(self::IS_SLIDE_OUT, true);
        return $formData;
    }

    /**
     * @return string
     */
    public function getSliderPosition(): string
    {
        return $this->getData('slider_position') ?: $this->configHelper->getSlideoutSliderPosition($this->getStoreId());
    }

    /**
     * @return string
     * @throws NoSuchEntityException
     */
    public function getButtonText(): string
    {
        return $this->applyTranslation(
            $this->getData('button_text') ?:
                $this->configHelper->getSlideoutButtonText($this->getStoreId()));
    }

    /**
     * @return string
     * @throws NoSuchEntityException
     */
    public function getButtonIcon(): string
    {
        return $this->applyTranslation(
            $this->getData('button_icon') ?:
                $this->configHelper->getSlideoutButtonIcon($this->getStoreId()));
    }

    /**
     * @return string
     */
    public function getButtonColor(): string
    {
        return $this->getData('button_color') ?: $this->configHelper->getSlideoutButtonColor($this->getStoreId());
    }

    /**
     * @return string
     */
    public function getButtonTextColor(): string
    {
        return $this->getData('button_text_color') ?: $this->configHelper->getSlideoutButtonTextColor($this->getStoreId());
    }

    /**
     * @return string
     */
    public function getButtonWidth(): string
    {
        $width = $this->getData('button_width') ?: $this->configHelper->getSlideoutButtonWidth($this->getStoreId());
        return $width ?: self::DEFAULT_BUTTON_WIDTH;
    }

    /**
     * @return string
     */
    public function getButtonHeight(): string
    {
        $height = $this->getData('button_height') ?: $this->configHelper->getSlideoutButtonHeight($this->getStoreId());
        return $height ?: self::DEFAULT_BUTTON_HEIGHT;
    }

    /**
     * @return string
     */
    public function getBackgroundColor(): string
    {
        return $this->getData('background_color') ?: $this->configHelper->getSlideoutBackgroundColor($this->getStoreId());
    }

    /**
     * @return string
     */
    public function getBorderColor(): string
    {
        return $this->getData('border_color') ?: $this->configHelper->getSlideoutBorderColor($this->getStoreId());
    }

    /**
     * @return string
     */
    public function getFormWidth(): string
    {
        $width = $this->getData('form_width') ?: $this->configHelper->getSlideoutFormWidth($this->getStoreId());
        return $width ?: self::DEFAULT_FORM_WIDTH;
    }

    /**
     * @return string
     */
    public function getOverlay(): string
    {
        return $this->getData('overlay') ?: $this->configHelper->getSlideoutOverlay($this->getStoreId());
    }

    /**
     * @return string
     */
    public function getFormMarginBottom(): string
    {
        return $this->getData('form_margin_bottom') ?: $this->configHelper->getSlideoutFormMarginBottom($this->getStoreId());
    }

    /**
     * @return string
     * @throws NoSuchEntityException
     * @throws LocalizedException
     * @throws ValidatorException
     */
    protected function _toHtml()
    {
        $this->setCustomerSessionData();
        $this->setData(self::OVERRIDDEN_TEMPLATE, self::SLIDE_OUT_TEMPLATE);

        try {
            $this->initForm();
        } catch (NoSuchEntityException $e) {
            return $this->formNotInitializedAction($e->getMessage());
        }

        $html = $this->getTemplate() ? $this->fetchView($this->getTemplateFile()) : '';

        $messages = $this->getMessages();

        return $messages->getGroupedHtml() . $html;
    }

    /**
     * Disable for slide out
     */
    protected function switchToAsyncTemplate()
    {
    }

    /**
     * @return int|null
     */
    private function getStoreId(): ?int
    {
        try {
            return $this->_storeManager->getStore()->getId();
        } catch (NoSuchEntityException $e) {
            return null;
        }
    }

    public function getFormBlock(): Form\Element\Form
    {
        $template = 'form/element/form.phtml';
        if (str_contains($this->getForm()->getTemplate(), 'multistep')) {
            $template = 'form/multistep/form.phtml';
        }

        return $this->formBlock->setUid($this->_uid)->setForm($this->getForm())->setResult($this->result)->setTemplate($template);
    }

    public function authenticateCustomer()
    {
        return $this;
    }
}
