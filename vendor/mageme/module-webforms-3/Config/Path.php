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

namespace MageMe\WebForms\Config;

class Path
{
    const SECTION = 'webforms';
    const GROUP_GENERAL = 'general';
    const GROUP_STATISTICS = 'statistics';
    const GROUP_EMAIL = 'email';
    const GROUP_MESSAGE = 'message';
    const GROUP_CAPTCHA = 'captcha';
    const GROUP_MAP = 'map';
    const GROUP_FILES = 'files';
    const GROUP_IMAGES = 'images';
    const GROUP_CONTACTS = 'contacts';
    const GROUP_SLIDEOUT = 'slideout';
    const GROUP_ACCESSIBILITY = 'accessibility';
    const GROUP_DATA_CLEANUP = 'data_cleanup';
    const SECTION_GENERAL = self::SECTION . '/' . self::GROUP_GENERAL;
    const SECTION_STATISTICS = self::SECTION . '/' . self::GROUP_STATISTICS;
    const SECTION_EMAIL = self::SECTION . '/' . self::GROUP_EMAIL;
    const SECTION_MESSAGE = self::SECTION . '/' . self::GROUP_MESSAGE;
    const SECTION_CAPTCHA = self::SECTION . '/' . self::GROUP_CAPTCHA;
    const SECTION_MAP = self::SECTION . '/' . self::GROUP_MAP;
    const SECTION_FILES = self::SECTION . '/' . self::GROUP_FILES;
    const SECTION_IMAGES = self::SECTION . '/' . self::GROUP_IMAGES;
    const SECTION_CONTACTS = self::SECTION . '/' . self::GROUP_CONTACTS;
    const SECTION_SLIDEOUT = self::SECTION . '/' . self::GROUP_SLIDEOUT;
    const SECTION_ACCESSIBILITY = self::SECTION . '/' . self::GROUP_ACCESSIBILITY;
    const SECTION_DATA_CLEANUP = self::SECTION . '/' . self::GROUP_DATA_CLEANUP;

    /* General Configuration */
    const ADMIN_TOOLBAR = self::SECTION_GENERAL . '/admin_toolbar';
    const AJAX = self::SECTION_GENERAL . '/ajax';
    const USE_TRANSLATION = self::SECTION_GENERAL . '/use_translation';
    const LOGIN_REDIRECT = self::SECTION_GENERAL . '/login_redirect';
    const PREVIEW_ENABLED = self::SECTION_GENERAL . '/preview_enabled';
    const PREVIEW_STORE = self::SECTION_GENERAL . '/preview_store';
    const CUSTOMER_NAVIGATION_BLOCK_TITLE = self::SECTION_GENERAL . '/customer_navigation_block_title';
    const USE_UID = self::SECTION_GENERAL . '/use_uid';
    const COLLECT_CUSTOMER_IP = self::SECTION_GENERAL . '/collect_customer_ip';
    const SHOW_SELECT_DB_VALUE = self::SECTION_GENERAL . '/show_select_db_value';
    const RESULT_ALLOWED_STATUSES = self::SECTION_GENERAL . '/result_allowed_statuses';

    /* Statistics Configuration */
    const STATISTICS_ENABLE = self::SECTION_STATISTICS . '/enable';
    const STATISTICS_SHOW_UNREAD_BADGE = self::SECTION_STATISTICS . '/show_unread_badge';
    const STATISTICS_CRON_ENABLE = self::SECTION_STATISTICS . '/cron_enable';
    const STATISTICS_ENABLED_STATS = self::SECTION_STATISTICS . '/enabled_stats';
    const STATISTICS_SHOW_NULL_STATS = self::SECTION_STATISTICS . '/show_null_stats';

    /* Email Configuration */
    const EMAIL_ASYNC_SENDING = self::SECTION_EMAIL . '/async_sending';
    const EMAIL_SENDING_LIMIT = self::SECTION_EMAIL . '/sending_limit';
    const EMAIL_DEFAULT_EMAIL = self::SECTION_EMAIL . '/email';
    const EMAIL_CUSTOMER_NOTIFICATION_REPLY_TO = self::SECTION_EMAIL . '/customer_notification_reply_to';
    const EMAIL_SEND_FROM = self::SECTION_EMAIL . '/email_from';
    const EMAIL_STOPLIST = self::SECTION_EMAIL . '/stoplist';

    /* Reply Messages Configuration */
    const REPLY_FILES_PURGE_ENABLE = self::SECTION_MESSAGE . '/files_purge_enable';
    const REPLY_FILES_PURGE_PERIOD = self::SECTION_MESSAGE . '/files_purge_period';
    const REPLY_ADMIN_COPY = self::SECTION_MESSAGE . '/admin_copy';

    /* Captcha Configuration */
    const CAPTCHA_GROUP_RECAPTCHA = 'recaptcha';
    const CAPTCHA_GROUP_HCAPTCHA = 'hcaptcha';
    const CAPTCHA_GROUP_TURNSTILE ='turnstile';
    const CAPTCHA_SECTION_RECAPTCHA = self::SECTION_CAPTCHA . '/' . self::CAPTCHA_GROUP_RECAPTCHA;
    const CAPTCHA_SECTION_HCAPTCHA = self::SECTION_CAPTCHA . '/' . self::CAPTCHA_GROUP_HCAPTCHA;
    const CAPTCHA_SECTION_TURNSTILE = self::SECTION_CAPTCHA . '/' . self::CAPTCHA_GROUP_TURNSTILE;
    /**/
    const CAPTCHA_MODE = self::SECTION_CAPTCHA . '/mode';
    const CAPTCHA_TYPE = self::SECTION_CAPTCHA . '/type';
    /*   Recaptcha */
    const CAPTCHA_RECAPTCHA_VERSION = self::CAPTCHA_SECTION_RECAPTCHA . '/recaptcha_version';
    const CAPTCHA_RECAPTCHA_THEME = self::CAPTCHA_SECTION_RECAPTCHA . '/theme';
    const CAPTCHA_RECAPTCHA_PUBLIC_KEY_V2 = self::CAPTCHA_SECTION_RECAPTCHA . '/public_key';
    const CAPTCHA_RECAPTCHA_PRIVATE_KEY_V2 = self::CAPTCHA_SECTION_RECAPTCHA . '/private_key';
    const CAPTCHA_RECAPTCHA_PUBLIC_KEY_V3 = self::CAPTCHA_SECTION_RECAPTCHA . '/public_key3';
    const CAPTCHA_RECAPTCHA_PRIVATE_KEY_V3 = self::CAPTCHA_SECTION_RECAPTCHA . '/private_key3';
    const CAPTCHA_RECAPTCHA_POSITION = self::CAPTCHA_SECTION_RECAPTCHA . '/position';
    const CAPTCHA_RECAPTCHA_SCORE_THRESHOLD = self::CAPTCHA_SECTION_RECAPTCHA . '/score_threshold';
    const CAPTCHA_RECAPTCHA_ENTERPRISE_API_KEY = self::CAPTCHA_SECTION_RECAPTCHA . '/enterprise_api_key';
    const CAPTCHA_RECAPTCHA_ENTERPRISE_SITE_KEY = self::CAPTCHA_SECTION_RECAPTCHA . '/enterprise_site_key';
    const CAPTCHA_RECAPTCHA_ENTERPRISE_PROJECT_ID = self::CAPTCHA_SECTION_RECAPTCHA . '/enterprise_project_id';
    const CAPTCHA_RECAPTCHA_ENTERPRISE_ACTION = self::CAPTCHA_SECTION_RECAPTCHA . '/enterprise_action_name';
    const CAPTCHA_RECAPTCHA_ENTERPRISE_POSITION = self::CAPTCHA_SECTION_RECAPTCHA . '/enterprise_position';
    const CAPTCHA_RECAPTCHA_ENTERPRISE_SCORE_THRESHOLD = self::CAPTCHA_SECTION_RECAPTCHA . '/enterprise_score_threshold';
    const CAPTCHA_RECAPTCHA_ENTERPRISE_CHECKBOX_CHALLENGE = self::CAPTCHA_SECTION_RECAPTCHA . '/enterprise_checkbox_challenge';
    const CAPTCHA_RECAPTCHA_VALIDATION_FAILURE_MESSAGE = self::CAPTCHA_SECTION_RECAPTCHA . '/validation_failure_message';
    const CAPTCHA_RECAPTCHA_TECHNICAL_FAILURE_MESSAGE = self::CAPTCHA_SECTION_RECAPTCHA . '/technical_failure_message';
    /*   Hcaptcha */
    const CAPTCHA_HCAPTCHA_THEME = self::CAPTCHA_SECTION_HCAPTCHA . '/theme';
    const CAPTCHA_HCAPTCHA_PUBLIC_KEY = self::CAPTCHA_SECTION_HCAPTCHA . '/public_key';
    const CAPTCHA_HCAPTCHA_PRIVATE_KEY = self::CAPTCHA_SECTION_HCAPTCHA . '/private_key';
    const CAPTCHA_HCAPTCHA_SIZE = self::CAPTCHA_SECTION_HCAPTCHA . '/size';
    const CAPTCHA_HCAPTCHA_SCORE_THRESHOLD = self::CAPTCHA_SECTION_HCAPTCHA . '/score_threshold';
    const CAPTCHA_HCAPTCHA_VALIDATION_FAILURE_MESSAGE = self::CAPTCHA_SECTION_HCAPTCHA . '/validation_failure_message';
    const CAPTCHA_HCAPTCHA_TECHNICAL_FAILURE_MESSAGE = self::CAPTCHA_SECTION_HCAPTCHA . '/technical_failure_message';
    /*   Turnstile */
    const CAPTCHA_TURNSTILE_THEME = self::CAPTCHA_SECTION_TURNSTILE . '/theme';
    const CAPTCHA_TURNSTILE_PUBLIC_KEY = self::CAPTCHA_SECTION_TURNSTILE . '/public_key';
    const CAPTCHA_TURNSTILE_PRIVATE_KEY = self::CAPTCHA_SECTION_TURNSTILE . '/private_key';
    const CAPTCHA_TURNSTILE_SIZE = self::CAPTCHA_SECTION_TURNSTILE . '/size';
    const CAPTCHA_TURNSTILE_VALIDATION_FAILURE_MESSAGE = self::CAPTCHA_SECTION_TURNSTILE . '/validation_failure_message';
    const CAPTCHA_TURNSTILE_TECHNICAL_FAILURE_MESSAGE = self::CAPTCHA_SECTION_TURNSTILE . '/technical_failure_message';

    /* Google Maps Configuration */
    const GOOGLE_API_KEY = self::SECTION_MAP . '/google_api_key';

    /* Files Configuration */
    const FILES_UPLOAD_LIMIT = self::SECTION_FILES . '/upload_limit';

    /* Images Configuration */
    const IMAGES_CACHE = self::SECTION_IMAGES . '/cache';
    const IMAGES_UPLOAD_LIMIT = self::SECTION_IMAGES . '/upload_limit';
    const IMAGES_GRID_THUMBNAIL_WIDTH = self::SECTION_IMAGES . '/grid_thumbnail_width';
    const IMAGES_GRID_THUMBNAIL_HEIGHT = self::SECTION_IMAGES . '/grid_thumbnail_height';
    const IMAGES_EMAIL_THUMBNAIL_WIDTH = self::SECTION_IMAGES . '/email_thumbnail_width';
    const IMAGES_EMAIL_THUMBNAIL_HEIGHT = self::SECTION_IMAGES . '/email_thumbnail_height';

    /* Contacts Form Configuration */
    const CONTACTS_FORM_ENABLE = self::SECTION_CONTACTS . '/enable';
    const CONTACTS_FORM_WEBFORM = self::SECTION_CONTACTS . '/webform';

    /* Slide-out Form Configuration */
    const SLIDEOUT_ENABLE = self::SECTION_SLIDEOUT . '/enable';
    const SLIDEOUT_WEBFORM = self::SECTION_SLIDEOUT . '/webform';
    const SLIDEOUT_SLIDER_POSITION = self::SECTION_SLIDEOUT . '/slider_position';
    const SLIDEOUT_BUTTON_TEXT = self::SECTION_SLIDEOUT . '/button_text';
    const SLIDEOUT_BUTTON_ICON = self::SECTION_SLIDEOUT . '/button_icon';
    const SLIDEOUT_BUTTON_COLOR = self::SECTION_SLIDEOUT . '/button_color';
    const SLIDEOUT_BUTTON_TEXT_COLOR = self::SECTION_SLIDEOUT . '/button_text_color';
    const SLIDEOUT_BUTTON_WIDTH = self::SECTION_SLIDEOUT . '/button_width';
    const SLIDEOUT_BUTTON_HEIGHT = self::SECTION_SLIDEOUT . '/button_height';
    const SLIDEOUT_BACKGROUND_COLOR = self::SECTION_SLIDEOUT . '/background_color';
    const SLIDEOUT_BORDER_COLOR = self::SECTION_SLIDEOUT . '/border_color';
    const SLIDEOUT_FORM_WIDTH = self::SECTION_SLIDEOUT . '/form_width';
    const SLIDEOUT_FORM_MARGIN_BOTTOM = self::SECTION_SLIDEOUT . '/form_margin_bottom';
    const SLIDEOUT_OVERLAY = self::SECTION_SLIDEOUT . '/overlay';

    /* Accessibility Configuration */
    const ACCESSIBLE_CALENDAR = self::SECTION_ACCESSIBILITY . '/accessible_calendar';

    /* Data Cleanup Configuration */
    const CLEANUP_GALLERY_FILES_PURGE_ENABLE = self::SECTION_DATA_CLEANUP . '/gallery_files_purge_enable';
    const CLEANUP_PURGE_DATA_ON_ACCOUNT_DELETE = self::SECTION_DATA_CLEANUP . '/purge_data_on_account_delete';
}