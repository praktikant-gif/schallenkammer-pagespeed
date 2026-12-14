<?php

namespace CleverReach\CleverReachIntegration\ViewModel\Refresh;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\AuthorizationService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Language\Contracts\TranslationService as BaseTranslateService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\AuthService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Language\TranslationService;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * Class ViewModel
 *
 * @package CleverReach\CleverReachIntegration\ViewModel\Refresh
 */
class ViewModel implements ArgumentInterface
{
    /**
     * @var AuthService
     */
    private $authService;

    /**
     * @var TranslationService
     */
    private $translationService;

    /**
     * @return string
     */
    public function getIframeUrl(): string
    {
        $lang = $this->getTranslationService()->getSystemLanguage();

        return $this->getAuthService()->getAuthIframeUrl($lang, true);
    }

    /**
     * @return AuthService
     */
    private function getAuthService(): AuthService
    {
        if ($this->authService === null) {
            /** @var AuthService $authService */
            $authService = ServiceRegister::getService(AuthorizationService::CLASS_NAME);
            $this->authService = $authService;
        }

        return $this->authService;
    }

    /**
     * @return TranslationService
     */
    private function getTranslationService(): TranslationService
    {
        if ($this->translationService === null) {
            /** @var TranslationService $translationService */
            $translationService = ServiceRegister::getService(BaseTranslateService::CLASS_NAME);
            $this->translationService = $translationService;
        }

        return $this->translationService;
    }
}
