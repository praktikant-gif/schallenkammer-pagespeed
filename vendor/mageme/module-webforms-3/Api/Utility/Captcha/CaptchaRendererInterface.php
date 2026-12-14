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

namespace MageMe\WebForms\Api\Utility\Captcha;

use MageMe\WebForms\Api\Data\FormInterface;
use Magento\Framework\View\Element\BlockInterface;

interface CaptchaRendererInterface extends BlockInterface
{
    /**
     * @return CaptchaInterface|null
     */
    public function getCaptcha(): ?CaptchaInterface;

    /**
     * @param CaptchaInterface $captcha
     * @return CaptchaRendererInterface
     */
    public function setCaptcha(CaptchaInterface $captcha): CaptchaRendererInterface;

    /**
     * @return CaptchaBlockInterface
     */
    public function getCaptchaBlock(): CaptchaBlockInterface;

    /**
     * @return bool
     */
    public function useCaptcha(): bool;

    /**
     * @return string
     */
    public function getUid(): string;

    /**
     * @return FormInterface|null
     */
    public function getForm(): ?FormInterface;
}