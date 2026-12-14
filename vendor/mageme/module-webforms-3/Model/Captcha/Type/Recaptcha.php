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

use MageMe\WebForms\Config\Options\Captcha\Recaptcha\Version;
use MageMe\WebForms\Model\Captcha\AbstractCaptcha;

class Recaptcha extends AbstractCaptcha
{
    const TYPE_NAME = 'recaptcha';

    /**
     * @var string
     */
    private $publicKey;

    /**
     * @var string
     */
    private $privateKey;

    /**
     * @var float
     */
    private $scoreThreshold;

    /**
     * @var string
     */
    private $version;

    /**
     * @var string
     */
    private $position;

    /**
     * @var string
     */
    private $theme;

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
        if ($this->getVersion() == Version::ENTERPRISE) {
            return $this->verifyEnterprise($response);
        }

        //Get user ip
        $ip = $this->remoteAddress->getRemoteAddress();

        //Build up the url
        $url      = 'https://www.google.com/recaptcha/api/siteverify';
        $full_url = $url . '?secret=' . $this->getPrivateKey() . '&response=' . $response . '&remoteip=' . $ip;

        //Get the response back decode the json
        $data = json_decode($this->getCurlData($full_url));

        if (isset($data->score) && (float)$data->score <= $this->getScoreThreshold()) {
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
        return 'g-recaptcha-response';
    }

    /**
     * @inheritDoc
     */
    public function getValidationFailureMessage(): string
    {
        return $this->configHelper->getCaptchaRecaptchaValidationFailureMessage($this->getStoreId());
    }

    /**
     * @inheritDoc
     */
    public function getTechnicalFailureMessage(): string
    {
        return $this->configHelper->getCaptchaRecaptchaTechnicalFailureMessage($this->getStoreId());
    }

    /**
     * @param string $token
     * @return bool
     */
    public function verifyEnterprise(string $token): bool
    {
        //Get user ip
        $ip = $this->remoteAddress->getRemoteAddress();

        // Enterprise data
        $projectId = $this->configHelper->getCaptchaRecaptchaEnterpriseProjectID($this->getStoreId());
        $apiKey    = $this->getPrivateKey();
        $siteKey   = $this->getPublicKey();
        $action    = $this->configHelper->getCaptchaRecaptchaEnterpriseAction($this->getStoreId());
        $checkboxChallenge = $this->getCheckboxChallenge();

        //Build up the url
        $url    = "https://recaptchaenterprise.googleapis.com/v1/projects/$projectId/assessments?key=$apiKey";
        $params = [
            'event' => [
                'token'         => $token,
                'userIpAddress' => $ip,
                'siteKey'       => $siteKey,
            ],
        ];

        // Only add expectedAction if checkbox challenge is disabled
        if (!$checkboxChallenge && $action) {
            $params['event']['expectedAction'] = $action;
        }

        //Get the response back decode the json
        $response = $this->postCurlData($url, json_encode($params), ['Content-Type' => 'application/json']);
        $data     = json_decode($response);

        // Check if token is valid first
        if (!isset($data->tokenProperties, $data->tokenProperties->valid) || !$data->tokenProperties->valid) {
            return false;
        }

        // For checkbox challenge, skip score validation as Google doesn't provide reliable score
        // User has already passed the interactive challenge
        if ($checkboxChallenge) {
            return true;
        }

        // For invisible mode, check the risk analysis score
        if (isset($data->riskAnalysis, $data->riskAnalysis->score) && (float)$data->riskAnalysis->score <= $this->getScoreThreshold()) {
            return false;
        }

        return true;
    }

    /**
     * @return string
     */
    public function getPublicKey(): string
    {
        if (!$this->publicKey) {
            switch ($this->getVersion()) {
                case Version::V2:
                {
                    $this->publicKey = $this->configHelper->getCaptchaRecaptchaPublicKeyV2($this->getStoreId());
                    break;
                }
                case Version::V3:
                {
                    $this->publicKey = $this->configHelper->getCaptchaRecaptchaPublicKeyV3($this->getStoreId());
                    break;
                }
                case Version::ENTERPRISE:
                {
                    $this->publicKey = $this->configHelper->getCaptchaRecaptchaEnterpriseSiteKey($this->getStoreId());
                    break;
                }
                default:
                {
                    $this->publicKey = '';
                }
            }
        }
        return $this->publicKey;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setPublicKey(string $value): Recaptcha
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
            switch ($this->getVersion()) {
                case Version::V2:
                {
                    $this->privateKey = $this->configHelper->getCaptchaRecaptchaPrivateKeyV2($this->getStoreId());
                    break;
                }
                case Version::V3:
                {
                    $this->privateKey = $this->configHelper->getCaptchaRecaptchaPrivateKeyV3($this->getStoreId());
                    break;
                }
                case Version::ENTERPRISE:
                {
                    $this->privateKey = $this->configHelper->getCaptchaRecaptchaEnterpriseApiKey($this->getStoreId());
                    break;
                }
                default:
                {
                    $this->privateKey = '';
                }
            }
        }
        return $this->privateKey;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setPrivateKey(string $value): Recaptcha
    {
        $this->privateKey = $value;
        return $this;
    }

    /**
     * @return string
     */
    public function getVersion(): string
    {
        if (!$this->version) {
            $this->version = $this->configHelper->getCaptchaRecaptchaVersion($this->getStoreId());
        }
        return $this->version;
    }

    /**
     * @param string $version
     * @return $this
     */
    public function setVersion(string $version): Recaptcha
    {
        $this->version = $version;
        return $this;
    }

    /**
     * @return string
     */
    public function getPosition(): string
    {
        if (!$this->position) {
            switch ($this->getVersion()) {
                case Version::V3:
                {
                    $this->position = $this->configHelper->getCaptchaRecaptchaPosition($this->getStoreId());
                    break;
                }
                case Version::ENTERPRISE:
                {
                    $this->position = $this->configHelper->getCaptchaRecaptchaEnterprisePosition($this->getStoreId());
                    break;
                }
                default:
                {
                    $this->position = 'inline';
                }
            }
        }
        return $this->position;
    }

    /**
     * @param string $position
     * @return $this
     */
    public function setPosition(string $position): Recaptcha
    {
        $this->position = $position;
        return $this;
    }

    /**
     * @return string
     */
    public function getTheme(): string
    {
        if (!$this->theme) {
            $this->theme = $this->configHelper->getCaptchaRecaptchaTheme($this->getStoreId());
        }
        return $this->theme ?? 'standard';
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setTheme(string $value): Recaptcha
    {
        $this->theme = $value;
        return $this;
    }

    /**
     * @return string
     */
    public function getAction(): string
    {
        if ($this->getVersion() != Version::ENTERPRISE) {
            return '';
        }
        return $this->configHelper->getCaptchaRecaptchaEnterpriseAction($this->getStoreId());
    }

    /**
     * @return bool
     */
    public function getCheckboxChallenge(): bool
    {
        if ($this->getVersion() != Version::ENTERPRISE) {
            return false;
        }
        return $this->configHelper->getCaptchaRecaptchaEnterpriseCheckboxChallenge($this->getStoreId());
    }

    /**
     * @return float
     */
    public function getScoreThreshold(): float
    {
        if (!$this->scoreThreshold) {
            switch ($this->getVersion()) {
                case Version::V3:
                {
                    $this->scoreThreshold = $this->configHelper->getCaptchaRecaptchaScoreThreshold();
                    break;
                }
                case Version::ENTERPRISE:
                {
                    $this->scoreThreshold = $this->configHelper->getCaptchaRecaptchaEnterpriseScoreThreshold();
                    break;
                }
                default:
                {
                    $this->scoreThreshold = 0.5;
                }
            }
        }
        return $this->scoreThreshold;
    }
}