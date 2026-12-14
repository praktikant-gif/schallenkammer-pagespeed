<?php

namespace CleverReach\CleverReachIntegration\ViewModel\Dashboard;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Dashboard\Contracts\DashboardService as BaseDashboardService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Dashboard\DashboardService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\Contracts\FormService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Language\Contracts\TranslationService as BaseTranslateService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Segment\Contracts\SegmentService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Configuration\Configuration;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\ConfigService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Language\TranslationService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Segment\SegmentsService;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * Class ImportStatistics
 *
 * @package CleverReach\CleverReachIntegration\ViewModel\Dashboard
 */
class ImportStatistics implements ArgumentInterface
{
    /**
     * @return string
     */
    public function getNumberOfSyncedRecipients(): string
    {
        try {
            $numberOfRecipients = $this->getDashboardService()->getSyncedReceiversCount();
        } catch (QueryFilterInvalidParamException $e) {
            $numberOfRecipients = 0;
        }

        return $this->getTranslationService()
            ->formatNumber($numberOfRecipients);
    }

    /**
     * @return string
     */
    public function getIntegrationName(): string
    {
        return $this->getConfigService()->getIntegrationName();
    }

    /**
     * @return string
     */
    public function getSignUpForm(): string
    {
        return $this->getFormService()->getDefaultFormName();
    }

    /**
     * @return string
     */
    public function getSegments(): string
    {
        $segments = $this->getSegmentsService()->getSegmentsNames();

        return $this->buildSegments($segments);
    }

    /**
     * Formats segments for report panel on dashboard after initial sync
     *
     * @param string[] $segments
     *
     * @return string
     */
    private function buildSegments(array $segments): string
    {
        $segmentList = '';

        for ($i = 0; $i < 3; $i++) {
            $segmentList .= $segments[$i] . ', ';
        }

        $segmentList .= '...';

        return $segmentList;
    }

    /**
     * Returns Config Service
     *
     * @return ConfigService
     */
    private function getConfigService(): ConfigService
    {
        /** @var ConfigService $configService */
        $configService = ServiceRegister::getService(Configuration::CLASS_NAME);

        return $configService;
    }

    /**
     * Returns Segment Service
     *
     * @return SegmentsService
     */
    private function getSegmentsService(): SegmentsService
    {
        /** @var SegmentsService $segmentsService */
        $segmentsService = ServiceRegister::getService(SegmentService::class);

        return $segmentsService;
    }

    /**
     * Retrieves form service.
     *
     * @return FormService
     */
    private function getFormService(): FormService
    {
        /** @var FormService $formService */
        $formService = ServiceRegister::getService(FormService::CLASS_NAME);

        return $formService;
    }

    /**
     * Returns translation service
     *
     * @return TranslationService
     */
    private function getTranslationService(): TranslationService
    {
        /** @var TranslationService $translationService */
        $translationService = ServiceRegister::getService(BaseTranslateService::CLASS_NAME);

        return $translationService;
    }

    /**
     * Returns dashboard service
     *
     * @return DashboardService
     */
    private function getDashboardService(): DashboardService
    {
        /** @var DashboardService $dashboardService */
        $dashboardService = ServiceRegister::getService(BaseDashboardService::CLASS_NAME);

        return $dashboardService;
    }
}
