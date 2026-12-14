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
use MageMe\WebForms\Api\Utility\Captcha\CaptchaRendererInterface;
use MageMe\WebForms\Block\Form\Element\AbstractElement;

class Renderer extends AbstractElement implements CaptchaRendererInterface
{
    /**
     * @inheritDoc
     */
    protected $_template = self::TEMPLATE_PATH . 'captcha.phtml';

    /**
     * @var CaptchaInterface
     */
    protected $captcha;

    /**
     * @inheritDoc
     */
    public function getCaptcha(): ?CaptchaInterface
    {
        if (!$this->captcha && $this->getForm()) {
            $this->captcha = $this->getForm()->getCaptcha();
        }
        return $this->captcha;
    }

    /**
     * @inheritDoc
     */
    public function setCaptcha(CaptchaInterface $captcha): CaptchaRendererInterface
    {
        $this->captcha = $captcha;
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function getCaptchaBlock(): CaptchaBlockInterface
    {
        return $this->getCaptcha()->getCaptchaBlock()
            ->setUid($this->getUid())
            ->setForm($this->getForm());
    }

    /**
     * @inheritDoc
     */
    public function useCaptcha(): bool
    {
        return $this->getForm()->useCaptcha();
    }
}