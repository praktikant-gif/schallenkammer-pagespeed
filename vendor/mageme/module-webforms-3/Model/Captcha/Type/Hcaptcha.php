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

namespace MageMe\WebForms\Model\Captcha\Type;

use MageMe\WebForms\Model\Captcha\AbstractCaptcha;

class Hcaptcha extends AbstractCaptcha
{
    const TYPE_NAME = 'hcaptcha';

    /**
     * @var string
     */
    private $publicKey;
    /**
     * @var string
     */
    private $privateKey;
    /**
     * @var string
     */
    private $theme;
    /**
     * @var string
     */
    private $size;
    /**
     * @var float
     */
    private $scoreThreshold;

    /**
     * @inheritDoc
     */
    public function isConfigured(): bool
    {
        return $this->getPublicKey() && $this->getPrivateKey();
    }

    /**
     * @inheritDoc
     */
    public function verify(string $response): bool
    {
        //Get user ip
        $ip = $this->remoteAddress->getRemoteAddress();

        //Build up the url
        $url      = 'https://api.hcaptcha.com/siteverify';
        $full_url = $url . '?secret=' . $this->getPrivateKey() . '&response=' . $response . '&remoteip=' . $ip;

        //Get the response back decode the json
        $data = json_decode($this->getCurlData($full_url));

        if (isset($data->score) && (float)$data->score > $this->getScoreThreshold()) {
            return false;
        }

        //Return true or false, based on users input
        if (isset($data->success) && $data->success) {
            return true;
        }
        return false;
    }

    /**
     * @inheritDoc
     */
    public function getResponseName(): string
    {
        return 'h-captcha-response';
    }

    /**
     * @inheritDoc
     */
    public function getValidationFailureMessage(): string
    {
        return $this->configHelper->getCaptchaHcaptchaValidationFailureMessage($this->getStoreId());
    }

    /**
     * @inheritDoc
     */
    public function getTechnicalFailureMessage(): string
    {
        return $this->configHelper->getCaptchaHcaptchaTechnicalFailureMessage($this->getStoreId());
    }

    /**
     * @return string
     */
    public function getPublicKey(): string
    {
        if (!$this->publicKey) {
            $this->publicKey = $this->configHelper->getCaptchaHcaptchaPublicKey($this->getStoreId());
        }
        return $this->publicKey;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setPublicKey(string $value): Hcaptcha
    {
        $this->publicKey = $value;
        return $this;
    }

    /**
     * @return string
     */
    public function getPrivateKey(): string
    {
        if (!$this->privateKey) {
            $this->privateKey = $this->configHelper->getCaptchaHcaptchaPrivateKey($this->getStoreId());
        }
        return $this->privateKey;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setPrivateKey(string $value): Hcaptcha
    {
        $this->privateKey = $value;
        return $this;
    }

    /**
     * @return string
     */
    public function getTheme(): string
    {
        if (!$this->theme) {
            $this->theme = $this->configHelper->getCaptchaHcaptchaTheme($this->getStoreId());
        }
        return $this->theme;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setTheme(string $value): Hcaptcha
    {
        $this->theme = $value;
        return $this;
    }

    /**
     * @return string
     */
    public function getSize(): string
    {
        if (!$this->size) {
            $this->size = $this->configHelper->getCaptchaHcaptchaSize($this->getStoreId());
        }
        return $this->size;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setSize(string $value): Hcaptcha
    {
        $this->size = $value;
        return $this;
    }

    /**
     * @return float
     */
    public function getScoreThreshold(): float
    {
        if (!$this->scoreThreshold) {
            $this->scoreThreshold = $this->configHelper->getCaptchaHcaptchaScoreThreshold();
        }
        return $this->scoreThreshold;
    }
}