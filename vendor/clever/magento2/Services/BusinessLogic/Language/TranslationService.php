<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\Language;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Language\Contracts\TranslationService as BaseTranslateService;
use Magento\Backend\Model\Auth\Session;
use Magento\Framework\App\ObjectManager;

/**
 * Class TranslationService
 *
 * @package CleverReach\CleverReachIntegration\Services
 */
class TranslationService implements BaseTranslateService
{
    /** @var string[]  */
    public const CORE_STRINGS = [
        'initialSyncCompletedTitle' => 'CleverReach',
        'initialSyncCompleted' => 'Import was successful!',
        'connectionLostTitle' => 'Your connection between Magento and CleverReach was interrupted!',
        'connectionLost' => 'We have detected that the connection and synchronization with your CleverReach account has been interrupted.',
    ];

    /**
     * Returns lang
     *
     * @return string
     */
    public function getLocale(): string
    {
        $om = ObjectManager::getInstance();
        /** @var Session $session */
        $session = $om->get(Session::class);
        $user = $session->getUser();

        if ($user === null) {
            $locale = 'en_US';
        } else {
            $locale = $user->getInterfaceLocale() ?: '';
        }

        return $locale;
    }

    /**
     * Translates the provided string.
     *
     * @param string $string String to be translated.
     * @param mixed[] $arguments List of translation arguments.
     *
     * @return string Translated string.
     */
    public function translate($string, array $arguments = []): string
    {
        if (array_key_exists($string, self::CORE_STRINGS)) {
            $translatedString = __(self::CORE_STRINGS[$string]);
        } else {
            $translatedString = __($string);
        }

        return vsprintf($translatedString, $arguments);
    }

    /**
     * Returns current system language.
     *
     * @return string
     */
    public function getSystemLanguage(): string
    {
        $locale = $this->getLocale();
        $language = explode('_', $locale);

        return $language[0];
    }

    /**
     * Returns formatted number
     *
     * @param mixed $number
     *
     * @return string
     */
    public function formatNumber($number): string
    {
        $locale = $this->getLocale();

        if (strpos($locale, 'en') === 0) {
            $thousandSep = ',';
            $decimalSep = '.';
        } else {
            $thousandSep = '.';
            $decimalSep = ',';
        }

        return number_format((float)$number, 0, $decimalSep, $thousandSep);
    }
}
