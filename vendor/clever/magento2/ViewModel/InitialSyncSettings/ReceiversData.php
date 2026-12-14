<?php

namespace CleverReach\CleverReachIntegration\ViewModel\InitialSyncSettings;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Language\Contracts\TranslationService as BaseTranslateService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Repository\Customers\BuyerRepository;
use CleverReach\CleverReachIntegration\Repository\Customers\ContactRepository;
use CleverReach\CleverReachIntegration\Repository\Customers\SubscriberRepository;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Language\TranslationService;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * Class ReceiversData
 *
 * @package CleverReach\CleverReachIntegration\ViewModel\InitialSyncSettings
 */
class ReceiversData implements ArgumentInterface
{
    /**
     * @var SubscriberRepository
     */
    private $subscriberRepository;

    /**
     * @var BuyerRepository
     */
    private $buyerRepository;

    /**
     * @var ContactRepository
     */
    private $contactRepository;

    /**
     * @var TranslationService
     */
    private $translationService;

    /**
     * ReceiversData constructor.
     *
     * @param SubscriberRepository $subscriberRepository
     * @param BuyerRepository $buyerRepository
     * @param ContactRepository $contactRepository
     */
    public function __construct(
        SubscriberRepository $subscriberRepository,
        BuyerRepository $buyerRepository,
        ContactRepository $contactRepository
    ) {
        $this->subscriberRepository = $subscriberRepository;
        $this->buyerRepository = $buyerRepository;
        $this->contactRepository = $contactRepository;
    }

    /**
     * @return string
     */
    public function getSubscribersExists(): string
    {
        return $this->subscriberRepository->count() > 0 ? '1' : '0';
    }

    /**
     * @return string
     */
    public function getSubscribersCount(): string
    {
        return $this->getTranslationService()->formatNumber($this->subscriberRepository->count());
    }

    /**
     * @return string
     */
    public function getBuyersCount(): string
    {
        return $this->getTranslationService()->formatNumber($this->buyerRepository->count());
    }

    /**
     * @return string
     */
    public function getContactsCount(): string
    {
        return $this->getTranslationService()->formatNumber($this->contactRepository->count());
    }

    /**
     * Returns translation service
     *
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
