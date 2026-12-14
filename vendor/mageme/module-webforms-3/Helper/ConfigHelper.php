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

namespace MageMe\WebForms\Helper;

use MageMe\WebForms\Config\Path;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class ConfigHelper
{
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

    #region General Configuration

    /**
     * @return bool
     */
    public function getAdminToolbar(): bool
    {
        return (bool)$this->scopeConfig->getValue(Path::ADMIN_TOOLBAR);
    }

    /**
     * @param int|null $storeId
     * @return bool
     */
    public function getAjax(?int $storeId = null): bool
    {
        return (bool)$this->scopeConfig->getValue(Path::AJAX, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return bool
     */
    public function getUseTranslation(?int $storeId = null): bool
    {
        return (bool)$this->scopeConfig->getValue(Path::USE_TRANSLATION, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getLoginRedirect(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::LOGIN_REDIRECT, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return bool
     */
    public function getPreviewEnabled(?int $storeId = null): bool
    {
        return (bool)$this->scopeConfig->getValue(Path::PREVIEW_ENABLED, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getPreviewStore(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::PREVIEW_STORE, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getCustomerNavigationBlockTitle(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::CUSTOMER_NAVIGATION_BLOCK_TITLE, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return bool
     */
    public function getUseUid(?int $storeId = null): bool
    {
        return (bool)$this->scopeConfig->getValue(Path::USE_UID, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $websiteId
     * @return bool
     */
    public function getCollectCustomerIp(?int $websiteId = null): bool
    {
        return (bool)$this->scopeConfig->getValue(Path::COLLECT_CUSTOMER_IP, ScopeInterface::SCOPE_WEBSITE, $websiteId);
    }

    /**
     * @return bool
     */
    public function getShowSelectDbValue(): bool
    {
        return (bool)$this->scopeConfig->getValue(Path::SHOW_SELECT_DB_VALUE);
    }

    /**
     * @param int|null $storeId
     * @return array
     */
    public function getResultAllowedStatuses(?int $storeId = null): array
    {
        $value = (string)$this->scopeConfig->getValue(Path::RESULT_ALLOWED_STATUSES, ScopeInterface::SCOPE_STORE, $storeId);
        return strlen($value) ? explode(',', $value) : [];
    }
    #endregion

    #region Statistics Configuration
    /**
     * @return bool
     */
    public function getStatisticsEnable(): bool
    {
        return (bool)$this->scopeConfig->getValue(Path::STATISTICS_ENABLE);
    }

    /**
     * @return bool
     */
    public function getStatisticsShowUnreadBadge(): bool
    {
        return (bool)$this->scopeConfig->getValue(Path::STATISTICS_SHOW_UNREAD_BADGE);
    }

    /**
     * @return bool
     */
    public function getStatisticsCronEnable(): bool
    {
        return (bool)$this->scopeConfig->getValue(Path::STATISTICS_CRON_ENABLE);
    }

    /**
     * @return array
     */
    public function getStatisticsEnabledStats(): array
    {
        $value = (string)$this->scopeConfig->getValue(Path::STATISTICS_ENABLED_STATS);
        return $value ? explode(',', $value) : [];
    }

    /**
     * @return bool
     */
    public function getStatisticsShowNullStats(): bool
    {
        return (bool)$this->scopeConfig->getValue(Path::STATISTICS_SHOW_NULL_STATS);
    }
    #endregion

    #region Email Configuration
    /**
     * @return bool
     */
    public function getEmailAsyncSending(): bool
    {
        return (bool)$this->scopeConfig->getValue(Path::EMAIL_ASYNC_SENDING);
    }

    /**
     * @return int
     */
    public function getEmailSendingLimit(): int
    {
        return (int)$this->scopeConfig->getValue(Path::EMAIL_SENDING_LIMIT);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getEmailDefaultEmail(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::EMAIL_DEFAULT_EMAIL, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getEmailCustomerNotificationReplyTo(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::EMAIL_CUSTOMER_NOTIFICATION_REPLY_TO, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getEmailSendFrom(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::EMAIL_SEND_FROM, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getEmailStoplist(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::EMAIL_STOPLIST, ScopeInterface::SCOPE_STORE, $storeId);
    }
    #endregion

    #region Reply Messages Configuration
    /**
     * @param int|null $storeId
     * @return bool
     */
    public function getReplyFilesPurgeEnable(?int $storeId = null): bool
    {
        return (bool)$this->scopeConfig->getValue(Path::REPLY_FILES_PURGE_ENABLE, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return int
     */
    public function getReplyFilesPurgePeriod(?int $storeId = null): int
    {
        return (int)$this->scopeConfig->getValue(Path::REPLY_FILES_PURGE_PERIOD, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @return string
     */
    public function getReplyAdminCopy(): string
    {
        return (string)$this->scopeConfig->getValue(Path::REPLY_ADMIN_COPY);
    }
    #endregion

    #region Captcha Configuration
    /**
     * @param int|null $storeId
     * @return string
     */
    public function getCaptchaMode(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::CAPTCHA_MODE, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getCaptchaType(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::CAPTCHA_TYPE, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getCaptchaRecaptchaVersion(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::CAPTCHA_RECAPTCHA_VERSION, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getCaptchaRecaptchaTheme(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::CAPTCHA_RECAPTCHA_THEME, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getCaptchaRecaptchaPublicKeyV2(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::CAPTCHA_RECAPTCHA_PUBLIC_KEY_V2, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getCaptchaRecaptchaPrivateKeyV2(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::CAPTCHA_RECAPTCHA_PRIVATE_KEY_V2, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getCaptchaRecaptchaPublicKeyV3(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::CAPTCHA_RECAPTCHA_PUBLIC_KEY_V3, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getCaptchaRecaptchaPrivateKeyV3(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::CAPTCHA_RECAPTCHA_PRIVATE_KEY_V3, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getCaptchaRecaptchaPosition(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::CAPTCHA_RECAPTCHA_POSITION, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @return float
     */
    public function getCaptchaRecaptchaScoreThreshold(): float
    {
        return (float)$this->scopeConfig->getValue(Path::CAPTCHA_RECAPTCHA_SCORE_THRESHOLD);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getCaptchaRecaptchaEnterpriseApiKey(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::CAPTCHA_RECAPTCHA_ENTERPRISE_API_KEY, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getCaptchaRecaptchaEnterpriseSiteKey(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::CAPTCHA_RECAPTCHA_ENTERPRISE_SITE_KEY, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getCaptchaRecaptchaEnterpriseProjectID(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::CAPTCHA_RECAPTCHA_ENTERPRISE_PROJECT_ID, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getCaptchaRecaptchaEnterpriseAction(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::CAPTCHA_RECAPTCHA_ENTERPRISE_ACTION, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getCaptchaRecaptchaEnterprisePosition(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::CAPTCHA_RECAPTCHA_ENTERPRISE_POSITION, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @return float
     */
    public function getCaptchaRecaptchaEnterpriseScoreThreshold(): float
    {
        return (float)$this->scopeConfig->getValue(Path::CAPTCHA_RECAPTCHA_ENTERPRISE_SCORE_THRESHOLD);
    }

    /**
     * @param int|null $storeId
     * @return bool
     */
    public function getCaptchaRecaptchaEnterpriseCheckboxChallenge(?int $storeId = null): bool
    {
        return (bool)$this->scopeConfig->getValue(Path::CAPTCHA_RECAPTCHA_ENTERPRISE_CHECKBOX_CHALLENGE, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getCaptchaRecaptchaValidationFailureMessage(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::CAPTCHA_RECAPTCHA_VALIDATION_FAILURE_MESSAGE, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getCaptchaRecaptchaTechnicalFailureMessage(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::CAPTCHA_RECAPTCHA_TECHNICAL_FAILURE_MESSAGE, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getCaptchaHcaptchaTheme(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::CAPTCHA_HCAPTCHA_THEME, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getCaptchaHcaptchaPublicKey(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::CAPTCHA_HCAPTCHA_PUBLIC_KEY, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getCaptchaHcaptchaPrivateKey(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::CAPTCHA_HCAPTCHA_PRIVATE_KEY, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getCaptchaHcaptchaSize(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::CAPTCHA_HCAPTCHA_SIZE, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @return float
     */
    public function getCaptchaHcaptchaScoreThreshold(): float
    {
        return (float)$this->scopeConfig->getValue(Path::CAPTCHA_HCAPTCHA_SCORE_THRESHOLD);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getCaptchaHcaptchaValidationFailureMessage(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::CAPTCHA_HCAPTCHA_VALIDATION_FAILURE_MESSAGE, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getCaptchaHcaptchaTechnicalFailureMessage(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::CAPTCHA_HCAPTCHA_TECHNICAL_FAILURE_MESSAGE, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getCaptchaTurnstileTheme(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::CAPTCHA_TURNSTILE_THEME, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getCaptchaTurnstilePublicKey(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::CAPTCHA_TURNSTILE_PUBLIC_KEY, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getCaptchaTurnstilePrivateKey(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::CAPTCHA_TURNSTILE_PRIVATE_KEY, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getCaptchaTurnstileSize(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::CAPTCHA_TURNSTILE_SIZE, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getCaptchaTurnstileValidationFailureMessage(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::CAPTCHA_TURNSTILE_VALIDATION_FAILURE_MESSAGE, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getCaptchaTurnstileTechnicalFailureMessage(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::CAPTCHA_TURNSTILE_TECHNICAL_FAILURE_MESSAGE, ScopeInterface::SCOPE_STORE, $storeId);
    }

    #endregion

    #region Google Maps Configuration
    /**
     * @param int|null $storeId
     * @return string
     */
    public function getGoogleApiKey(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::GOOGLE_API_KEY, ScopeInterface::SCOPE_STORE, $storeId);
    }
    #endregion

    #region Files Configuration
    /**
     * @param int|null $storeId
     * @return int
     */
    public function getFilesUploadLimit(?int $storeId = null): int
    {
        return (int)$this->scopeConfig->getValue(Path::FILES_UPLOAD_LIMIT, ScopeInterface::SCOPE_STORE, $storeId);
    }
    #endregion

    #region Images Configuration
    /**
     * @param int|null $storeId
     * @return bool
     */
    public function getImagesCache(?int $storeId = null): bool
    {
        return (bool)$this->scopeConfig->getValue(Path::IMAGES_CACHE, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return int
     */
    public function getImagesUploadLimit(?int $storeId = null): int
    {
        return (int)$this->scopeConfig->getValue(Path::IMAGES_UPLOAD_LIMIT, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return int
     */
    public function getImagesGridThumbnailWidth(?int $storeId = null): int
    {
        return (int)$this->scopeConfig->getValue(Path::IMAGES_GRID_THUMBNAIL_WIDTH, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return int
     */
    public function getImagesGridThumbnailHeight(?int $storeId = null): int
    {
        return (int)$this->scopeConfig->getValue(Path::IMAGES_GRID_THUMBNAIL_HEIGHT, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return int
     */
    public function getImagesEmailThumbnailWidth(?int $storeId = null): int
    {
        return (int)$this->scopeConfig->getValue(Path::IMAGES_EMAIL_THUMBNAIL_WIDTH, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return int
     */
    public function getImagesEmailThumbnailHeight(?int $storeId = null): int
    {
        return (int)$this->scopeConfig->getValue(Path::IMAGES_EMAIL_THUMBNAIL_HEIGHT, ScopeInterface::SCOPE_STORE, $storeId);
    }
    #endregion

    #region Contacts Form Configuration
    /**
     * @param int|null $storeId
     * @return bool
     */
    public function getContactsFormEnable(?int $storeId = null): bool
    {
        return (bool)$this->scopeConfig->getValue(Path::CONTACTS_FORM_ENABLE, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return int
     */
    public function getContactsFormWebform(?int $storeId = null): int
    {
        return (int)$this->scopeConfig->getValue(Path::CONTACTS_FORM_WEBFORM, ScopeInterface::SCOPE_STORE, $storeId);
    }
    #endregion

    #region Slide-out Form Configuration
    /**
     * @param int|null $storeId
     * @return bool
     */
    public function getSlideoutEnable(?int $storeId = null): bool
    {
        return (bool)$this->scopeConfig->getValue(Path::SLIDEOUT_ENABLE, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return int
     */
    public function getSlideoutWebform(?int $storeId = null): int
    {
        return (int)$this->scopeConfig->getValue(Path::SLIDEOUT_WEBFORM, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getSlideoutSliderPosition(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::SLIDEOUT_SLIDER_POSITION, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getSlideoutButtonText(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::SLIDEOUT_BUTTON_TEXT, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getSlideoutButtonIcon(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::SLIDEOUT_BUTTON_ICON, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getSlideoutButtonColor(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::SLIDEOUT_BUTTON_COLOR, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getSlideoutButtonTextColor(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::SLIDEOUT_BUTTON_TEXT_COLOR, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return int
     */
    public function getSlideoutButtonWidth(?int $storeId = null): int
    {
        return (int)$this->scopeConfig->getValue(Path::SLIDEOUT_BUTTON_WIDTH, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return int
     */
    public function getSlideoutButtonHeight(?int $storeId = null): int
    {
        return (int)$this->scopeConfig->getValue(Path::SLIDEOUT_BUTTON_HEIGHT, ScopeInterface::SCOPE_STORE, $storeId);
    }


    /**
     * @param int|null $storeId
     * @return string
     */
    public function getSlideoutBackgroundColor(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::SLIDEOUT_BACKGROUND_COLOR, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getSlideoutBorderColor(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(Path::SLIDEOUT_BORDER_COLOR, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return int
     */
    public function getSlideoutFormWidth(?int $storeId = null): int
    {
        return (int)$this->scopeConfig->getValue(Path::SLIDEOUT_FORM_WIDTH, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return int
     */
    public function getSlideoutFormMarginBottom(?int $storeId = null): int
    {
        return (int)$this->scopeConfig->getValue(Path::SLIDEOUT_FORM_MARGIN_BOTTOM, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return int
     */
    public function getSlideoutOverlay(?int $storeId = null): int
    {
        return (int)$this->scopeConfig->getValue(Path::SLIDEOUT_OVERLAY, ScopeInterface::SCOPE_STORE, $storeId);
    }
    #endregion

    #region Accessibility Configuration
    /**
     * @param int|null $storeId
     * @return bool
     */
    public function getAccessibleCalendar(?int $storeId = null): bool
    {
        return (bool)$this->scopeConfig->getValue(Path::ACCESSIBLE_CALENDAR, ScopeInterface::SCOPE_STORE, $storeId);
    }
    #endregion

    #region Data Cleanup Configuration
    /**
     * @return bool
     */
    public function getGalleryFilesPurgeEnable(): bool
    {
        return (bool)$this->scopeConfig->getValue(Path::CLEANUP_GALLERY_FILES_PURGE_ENABLE);
    }

    /**
     * @param int|null $websiteId
     * @return bool
     */
    public function getCleanupPurgeDataOnAccountDelete(?int $websiteId = null): bool
    {
        return (bool)$this->scopeConfig->getValue(Path::CLEANUP_PURGE_DATA_ON_ACCOUNT_DELETE, ScopeInterface::SCOPE_WEBSITE, $websiteId);
    }
    #endregion
}