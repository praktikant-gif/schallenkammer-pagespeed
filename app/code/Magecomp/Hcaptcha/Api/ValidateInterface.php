<?php

namespace Magecomp\Hcaptcha\Api;

interface ValidateInterface
{
    const PARAM_HCAPTCHA_RESPONSE = 'h-captcha-response';

    /**

     * @param string $hCaptchaResponse
     * @param string $remoteIp
     * @return bool
     */
    public function validate($hCaptchaResponse, $remoteIp);
}
