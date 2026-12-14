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

namespace MageMe\WebForms\Model\Captcha;

use MageMe\WebForms\Api\Utility\Captcha\CaptchaInterface;
use MageMe\WebForms\Config\Config;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\ObjectManagerInterface;

class CaptchaFactory
{
    protected const DEFAULT_CAPTCHA = 'recaptcha';

    /**
     * @var ObjectManagerInterface
     */
    protected $objectManager;

    /**
     * @var Config
     */
    protected $config;

    /**
     * @param ObjectManagerInterface $objectManager
     * @param Config $config
     */
    public function __construct(
        ObjectManagerInterface $objectManager,
        Config                 $config
    ) {
        $this->objectManager = $objectManager;
        $this->config        = $config;
    }

    /**
     * Factory method
     *
     * @param string $captchaType
     * @param array $data
     * @return CaptchaInterface
     * @throws LocalizedException
     */
    public function create(string $captchaType = self::DEFAULT_CAPTCHA, array $data = []): CaptchaInterface
    {
        $fieldTypes = $this->config->getCaptchaTypes();
        if (isset($fieldTypes[$captchaType])) {
            $className = $fieldTypes[$captchaType]['model'];
        } else {
            $className = str_contains($captchaType, '\\') ? $captchaType : '';
        }
        if (!$className) {
            $className = $fieldTypes[self::DEFAULT_CAPTCHA]['model'];
        }
        try {
            $captcha = $this->objectManager->create($className, $data);
            $captcha->setData('type', $captchaType);
        } catch (\Exception $exception) {
            throw new LocalizedException(
                __('(%1) : %2', self::class, $exception->getMessage())
            );
        }
        if (!$captcha instanceof CaptchaInterface) {
            throw new LocalizedException(
                __('(%1) class doesn\'t implement %2', $className, CaptchaInterface::class)
            );
        }
        return $captcha;
    }

}