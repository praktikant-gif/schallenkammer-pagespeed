<?php

declare(strict_types=1);

namespace Magecomp\Hcaptcha\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Phrase;
use Magento\Store\Model\ScopeInterface;

class Config
{
    public const XML_PATH_ENABLED_BACKEND = 'magecomp_hcaptcha/backend/enabled';
    public const XML_PATH_ENABLED_FRONTEND = 'magecomp_hcaptcha/frontend/enabled';

    public const XML_PATH_TYPE = 'magecomp_hcaptcha/general/type';
    public const XML_PATH_LANGUAGE_CODE = 'magecomp_hcaptcha/frontend/lang';

    public const XML_PATH_POSITION_FRONTEND = 'magecomp_hcaptcha/frontend/position';

    public const XML_PATH_SIZE_MIN_SCORE_BACKEND = 'magecomp_hcaptcha/backend/min_score';
    public const XML_PATH_SIZE_MIN_SCORE_FRONTEND = 'magecomp_hcaptcha/frontend/min_score';
    public const XML_PATH_SIZE_BACKEND = 'magecomp_hcaptcha/general/size';
    public const XML_PATH_SIZE_FRONTEND = 'magecomp_hcaptcha/general/size';
    public const XML_PATH_THEME_BACKEND = 'magecomp_hcaptcha/general/theme';
    public const XML_PATH_THEME_FRONTEND = 'magecomp_hcaptcha/general/theme';

    public const XML_PATH_PUBLIC_KEY = 'magecomp_hcaptcha/general/public_key';
    public const XML_PATH_PRIVATE_KEY = 'magecomp_hcaptcha/general/private_key';

    public const XML_PATH_ENABLED_FRONTEND_LOGIN = 'magecomp_hcaptcha/frontend/enabled_login';
    public const XML_PATH_ENABLED_FRONTEND_FORGOT = 'magecomp_hcaptcha/frontend/enabled_forgot';
    public const XML_PATH_ENABLED_FRONTEND_CONTACT = 'magecomp_hcaptcha/frontend/enabled_contact';
    public const XML_PATH_ENABLED_FRONTEND_CREATE = 'magecomp_hcaptcha/frontend/enabled_create';
    public const XML_PATH_ENABLED_FRONTEND_REVIEW = 'magecomp_hcaptcha/frontend/enabled_review';
    public const XML_PATH_ENABLED_FRONTEND_NEWSLETTER = 'magecomp_hcaptcha/frontend/enabled_newsletter';
    public const XML_PATH_ENABLED_FRONTEND_SENDFRIEND = 'magecomp_hcaptcha/frontend/enabled_sendfriend';

    /**
     * @var ScopeConfigInterface
     */
    private $scopeConfig;

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(ScopeConfigInterface $scopeConfig)
    {
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * Get error
     * @return Phrase
     */
    public function getErrorDescription()
    {
        if ($this->getType() === 'hcaptcha') {
            return __('You cannot proceed with such operation, your hCaptcha reputation is too low.');
        }

        return __('Incorrect hCaptcha validation');
    }

    /**
     *
     * @return string
     */
    public function getPublicKey()
    {
        return trim((string) $this->scopeConfig->getValue(static::XML_PATH_PUBLIC_KEY, ScopeInterface::SCOPE_STORE));
    }

    /**
     *
     * @return string
     */
    public function getPrivateKey()
    {
        return trim((string) $this->scopeConfig->getValue(static::XML_PATH_PRIVATE_KEY, ScopeInterface::SCOPE_STORE));
    }

    /**
     * Return true if enabled on backend
     * @return bool
     */
    public function isEnabledBackend()
    {
        if (!$this->getPrivateKey() || !$this->getPublicKey()) {
            return false;
        }

        return (bool) $this->scopeConfig->getValue(static::XML_PATH_ENABLED_BACKEND);
    }

    /**
     * Return true if enabled on frontend
     * @return bool
     */
    public function isEnabledFrontend()
    {
        if (!$this->getPrivateKey() || !$this->getPublicKey()) {
            return false;
        }

        return (bool) $this->scopeConfig->getValue(
            static::XML_PATH_ENABLED_FRONTEND,
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * Return true if enabled on frontend login
     * @return bool
     */
    public function isEnabledFrontendLogin()
    {
        if (!$this->isEnabledFrontend()) {
            return false;
        }

        return (bool) $this->scopeConfig->getValue(
            static::XML_PATH_ENABLED_FRONTEND_LOGIN,
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * Return true if enabled on frontend forgot password
     * @return bool
     */
    public function isEnabledFrontendForgot()
    {
        if (!$this->isEnabledFrontend()) {
            return false;
        }

        return (bool) $this->scopeConfig->getValue(
            static::XML_PATH_ENABLED_FRONTEND_FORGOT,
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * Return true if enabled on frontend contact
     * @return bool
     */
    public function isEnabledFrontendContact()
    {
        if (!$this->isEnabledFrontend()) {
            return false;
        }

        return (bool) $this->scopeConfig->getValue(
            static::XML_PATH_ENABLED_FRONTEND_CONTACT,
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * Return true if enabled on frontend create user
     * @return bool
     */
    public function isEnabledFrontendCreate()
    {
        if (!$this->isEnabledFrontend()) {
            return false;
        }

        return (bool) $this->scopeConfig->getValue(
            static::XML_PATH_ENABLED_FRONTEND_CREATE,
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * Return true if enabled on frontend review
     * @return bool
     */
    public function isEnabledFrontendReview()
    {
        if (!$this->isEnabledFrontend()) {
            return false;
        }

        return (bool) $this->scopeConfig->getValue(
            static::XML_PATH_ENABLED_FRONTEND_REVIEW,
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * Return true if enabled on frontend newsletter
     * @return bool
     */
    public function isEnabledFrontendNewsletter()
    {
        if (!$this->isEnabledFrontend()) {
            return false;
        }

        return (bool) $this->scopeConfig->getValue(
            static::XML_PATH_ENABLED_FRONTEND_NEWSLETTER,
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * Return true if enabled on frontend send to friend
     * @return bool
     */
    public function isEnabledFrontendSendFriend()
    {
        if (!$this->isEnabledFrontend()) {
            return false;
        }

        return (bool) $this->scopeConfig->getValue(
            static::XML_PATH_ENABLED_FRONTEND_SENDFRIEND,
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * Get data size
     * @return string
     */
    public function getFrontendSize()
    {
        return $this->scopeConfig->getValue(
            static::XML_PATH_SIZE_FRONTEND,
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * Get data size
     * @return string
     */
    public function getBackendSize()
    {


        return $this->scopeConfig->getValue(static::XML_PATH_SIZE_BACKEND);
    }

    /**
     * Get data size
     * @return string
     */
    public function getFrontendTheme()
    {


        return $this->scopeConfig->getValue(
            static::XML_PATH_THEME_FRONTEND,
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * Get data size
     * @return string
     */
    public function getBackendTheme()
    {
        return $this->scopeConfig->getValue(static::XML_PATH_THEME_BACKEND);
    }

    /**
     * Get data size
     * @return string
     */
    public function getFrontendPosition()
    {

        return $this->scopeConfig->getValue(
            static::XML_PATH_POSITION_FRONTEND,
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * Get frontend type
     * @return string
     * @deprecated since 1.6.0
     * @see getType
     */
    public function getFrontendType()
    {
        return "hcaptcha";
    }

    /**
     *
     * @return string
     */
    public function getType(): string
    {
        return "hcaptcha";
    }

    /**
     * Get language code
     * @return string
     */
    public function getLanguageCode()
    {
        return $this->scopeConfig->getValue(
            static::XML_PATH_LANGUAGE_CODE,
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * Get minimum frontend score
     * @return float
     */
    public function getMinFrontendScore(): float
    {
        return min(1.0, max(0.1, (float) $this->scopeConfig->getValue(
            static::XML_PATH_SIZE_MIN_SCORE_FRONTEND,
            ScopeInterface::SCOPE_STORE
        )));
    }

    /**
     * Get minimum frontend score
     * @return float
     */
    public function getMinBackendScore(): float
    {
        return min(1.0, max(0.1, (float) $this->scopeConfig->getValue(
            static::XML_PATH_SIZE_MIN_SCORE_BACKEND
        )));
    }

    public function getConfig($path, $storeId = null)
    {
        return $this->scopeConfig->getValue(
            $path,
            ScopeInterface::SCOPE_STORE
        );
    }
    public function getConfigData()
    {
        try {
            if ($this->getConfig(self::XML_PATH_ENABLED_FRONTEND)) {
                $data = [
                    "status" => true,
                    "Enable" => $this->getConfig(self::XML_PATH_ENABLED_FRONTEND),
                    "site_key"=> $this->getConfig(self::XML_PATH_PUBLIC_KEY),
                    "secret_key"=> $this->getConfig(self::XML_PATH_PRIVATE_KEY),
                    "customer_login" => $this->getConfig(self::XML_PATH_ENABLED_FRONTEND_LOGIN),
                    "customer_create_account" => $this->getConfig(self::XML_PATH_ENABLED_FRONTEND_CREATE),
                    "customer_forgot_password" => $this->getConfig(self::XML_PATH_ENABLED_FRONTEND_FORGOT),
                    "contact_us" => $this->getConfig(self::XML_PATH_ENABLED_FRONTEND_CONTACT),
                    "product_review" => $this->getConfig(self::XML_PATH_ENABLED_FRONTEND_REVIEW),
                    "newsletter" => $this->getConfig(self::XML_PATH_ENABLED_FRONTEND_NEWSLETTER),
                    "send_to_friend" => $this->getConfig(self::XML_PATH_ENABLED_FRONTEND_SENDFRIEND),
                    "size" => $this->getConfig(self::XML_PATH_SIZE_FRONTEND),
                    "hCaptcha_theme" => $this->getConfig(self::XML_PATH_THEME_FRONTEND)
                ];
            } else {
                $data = ["status" => false, "errormessage" => __("Please Enable The Extension")];
            }
        } catch (\Exception $e) {
            throw new AuthenticationException(__($e->getMessage()));
        }
        return $data;
    }
}
