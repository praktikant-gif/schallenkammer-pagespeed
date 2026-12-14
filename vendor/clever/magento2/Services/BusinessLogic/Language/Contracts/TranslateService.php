<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\Language\Contracts;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Language\Contracts\TranslationService as BaseTranslateService;

interface TranslateService extends BaseTranslateService
{
    /**
     * Returns formatted number
     *
     * @param mixed $number
     *
     * @return string
     */
    public function formatNumber($number): string;
}
