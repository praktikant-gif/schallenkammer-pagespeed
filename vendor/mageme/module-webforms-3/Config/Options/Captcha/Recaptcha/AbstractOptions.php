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

namespace MageMe\WebForms\Config\Options\Captcha\Recaptcha;

use MageMe\WebForms\Config\Config;
use MageMe\WebForms\Model\Captcha\Type\Recaptcha;

abstract class AbstractOptions
{
    /**
     * @var array
     */
    protected $options;
    /**
     * @var Config
     */
    protected $config;

    /**
     * @param Config $config
     */
    public function __construct(Config $config)
    {
        $this->config = $config;
    }

    /**
     * @return array
     */
    protected function getConfig(): array
    {
        return $this->config->getCaptchaTypeConfig(Recaptcha::TYPE_NAME);
    }
}