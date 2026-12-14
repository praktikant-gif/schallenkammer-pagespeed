<?php
namespace Magecomp\Hcaptcha\Api;

interface HcaptchaInterface
{
     /**
      * get configuration
      * @param string $auth_token
      * @return string
      */
    public function getConfig($auth_token);
}
