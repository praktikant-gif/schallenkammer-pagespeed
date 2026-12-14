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

interface CaptchaInterface
{
    /**
     * @return bool
     */
    public function isConfigured(): bool;

    /**
     * @param string $response
     * @return bool
     */
    public function verify(string $response): bool;

    /**
     * @return string
     */
    public function getResponseName(): string;

    /**
     * @return string
     */
    public function getValidationFailureMessage(): string;

    /**
     * @return string
     */
    public function getTechnicalFailureMessage(): string;

    /**
     * @return CaptchaRendererInterface
     */
    public function getCaptchaRenderer(): CaptchaRendererInterface;

    /**
     * @return CaptchaBlockInterface
     */
    public function getCaptchaBlock(): CaptchaBlockInterface;

}