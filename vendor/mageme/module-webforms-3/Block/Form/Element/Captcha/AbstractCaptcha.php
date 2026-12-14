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

namespace MageMe\WebForms\Block\Form\Element\Captcha;

use MageMe\WebForms\Api\Utility\Captcha\CaptchaBlockInterface;
use MageMe\WebForms\Api\Utility\Captcha\CaptchaInterface;
use MageMe\WebForms\Block\Form\Element\AbstractElement;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\ScopeInterface;

abstract class AbstractCaptcha extends AbstractElement implements CaptchaBlockInterface
{
    const TEMPLATE_PATH = 'form/element/captcha/type/';

    /**
     * @var CaptchaInterface
     */
    protected $captcha;

    /**
     * @inheritDoc
     */
    public function getCaptcha(): ?CaptchaInterface
    {
        return $this->captcha;
    }

    /**
     * @inheritDoc
     */
    public function setCaptcha(CaptchaInterface $captcha): CaptchaBlockInterface
    {
        $this->captcha = $captcha;
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function getLocale(): string
    {
        try {
            $storeId = $this->_storeManager->getStore()->getId();
        } catch (NoSuchEntityException $ex) {
            return '';
        }
        return substr($this->_scopeConfig->getValue('general/locale/code', ScopeInterface::SCOPE_STORE, $storeId), 0,
            2);
    }
}