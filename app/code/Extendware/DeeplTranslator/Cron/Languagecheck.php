<?php
/*
 * web-vision GmbH
 * Do not edit or add to this file if you wish to upgrade Magento to newer
 * versions in the future. If you wish to customize Magento for your
 * needs please refer to https://www.web-vision.de for more information.
 * @category    Extendware
 * @copyright   Copyright (c) 2001-2022 web-vision GmbH (https://www.web-vision.de)
 * @author      Parth Trivedi <parth@web-vision.de>
 */
namespace Extendware\DeeplTranslator\Cron;

use Extendware\DeeplTranslator\Helper\Data as DeeplTranslatorHelper;
use Extendware\DeeplTranslator\Model\Client\DeeplTranslator;
use Magento\Framework\Notification\NotifierInterface;

class Languagecheck
{
    /**
     * @var DeeplTranslator
     */
    protected $_deeplTranslator;

    /**
     * @var DeeplTranslatorHelper
     */
    protected $_deeplTranslatorHelper;

    /**
     * @var NotifierInterface
     */
    protected $_notifierPool;

    public function __construct(
        DeeplTranslator $deeplTranslator,
        NotifierInterface $notifierPool,
        DeeplTranslatorHelper $deeplTranslatorHelper
    ) {
        $this->_deeplTranslator = $deeplTranslator;
        $this->_deeplTranslatorHelper = $deeplTranslatorHelper;
        $this->_notifierPool = $notifierPool;
    }

    public function execute()
    {
        if ($this->_deeplTranslator->availableLanguages()) {
            $languagesApi = [];

            foreach ($this->_deeplTranslator->availableLanguages() as $language) {
                $languageName = strtolower($language['name']);
                $languagesApi[$languageName] = $language['language'];
            }

            if (!empty($languagesApi)) {
                $currentLanguages = explode(',', $this->_deeplTranslatorHelper->getDeeplAllowedLangugesFromField());
                $extraLanguage = array_diff($languagesApi, $currentLanguages);

                if (!empty($extraLanguage)) {
                    $languagesApi = implode(',', $languagesApi);
                    $this->_deeplTranslatorHelper->setDeeplAllowedLangugesFromApi($languagesApi);
                    // Add minor severity message
                    foreach ($extraLanguage as $extraLanguageName => $extraLanguageCode) {
                        $this->_notifierPool
                            ->addMinor(
                                __('New %1 language is available for Extendware DeepL Translator', $extraLanguageName),
                                __('New %1 language is available for Extendware DeepL Translator. now you can use %1 for translate all sections.', $extraLanguageName),
                                '#'
                            );
                    }
                }
            }
        }
    }
}
