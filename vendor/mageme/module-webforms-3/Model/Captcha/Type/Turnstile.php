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

class Turnstile extends AbstractCaptcha
{
    const TYPE_NAME = 'turnstile';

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
        $url      = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

        //Get the response back decode the json
        $data = json_decode($this->postCurlData($url, [
            'secret' => $this->getPrivateKey(),
            'response' => $response,
            'remoteip' => $ip
        ]));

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
        return 'cf-turnstile-response';
    }

    /**
     * @inheritDoc
     */
    public function getValidationFailureMessage(): string
    {
        return $this->configHelper->getCaptchaTurnstileValidationFailureMessage($this->getStoreId());
    }

    /**
     * @inheritDoc
     */
    public function getTechnicalFailureMessage(): string
    {
        return $this->configHelper->getCaptchaTurnstileTechnicalFailureMessage($this->getStoreId());
    }

    /**
     * @return string
     */
    public function getPublicKey(): string
    {
        if (!$this->publicKey) {
            $this->publicKey = $this->configHelper->getCaptchaTurnstilePublicKey($this->getStoreId());
        }
        return $this->publicKey;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setPublicKey(string $value): Turnstile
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
            $this->privateKey = $this->configHelper->getCaptchaTurnstilePrivateKey($this->getStoreId());
        }
        return $this->privateKey;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setPrivateKey(string $value): Turnstile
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
            $this->theme = $this->configHelper->getCaptchaTurnstileTheme($this->getStoreId());
        }
        return $this->theme;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setTheme(string $value): Turnstile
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
            $this->size = $this->configHelper->getCaptchaTurnstileSize($this->getStoreId());
        }
        return $this->size;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setSize(string $value): Turnstile
    {
        $this->size = $value;
        return $this;
    }
}