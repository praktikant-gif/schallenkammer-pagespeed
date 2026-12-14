<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\Automation;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Exceptions\FailedToUpdateAutomationRecordException;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Interfaces\AutomationRecordService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\Logger;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Automation\Contracts\QuoteService as QuoteServiceInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\UrlInterface;
use Magento\Quote\Api\Data\CartInterface;
use Magento\Quote\Model\MaskedQuoteIdToQuoteIdInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\QuoteIdToMaskedQuoteIdInterface;
use Magento\Quote\Model\QuoteRepository;

/**
 * Class QuoteService
 *
 * @package CleverReach\CleverReachIntegration\Services\BusinessLogic\Automation
 */
class QuoteService implements QuoteServiceInterface
{
    public const CLASS_NAME = __CLASS__;

    /**
     * @var QuoteRepository
     */
    private $quoteRepository;

    /**
     * @var MaskedQuoteIdToQuoteIdInterface
     */
    private $maskedQuoteIdToQuoteId;

    /**
     * @var QuoteIdToMaskedQuoteIdInterface
     */
    private $quoteIdToMaskedQuoteId;

    /**
     * @var UrlInterface
     */
    private $url;

    /**
     * QuoteService constructor.
     *
     * @param QuoteRepository $quoteRepository
     * @param MaskedQuoteIdToQuoteIdInterface $maskedQuoteIdToQuoteIdInterface
     * @param QuoteIdToMaskedQuoteIdInterface $quoteIdToMaskedQuoteId
     * @param UrlInterface $url
     */
    public function __construct(
        QuoteRepository $quoteRepository,
        MaskedQuoteIdToQuoteIdInterface $maskedQuoteIdToQuoteIdInterface,
        QuoteIdToMaskedQuoteIdInterface $quoteIdToMaskedQuoteId,
        UrlInterface $url
    ) {
        $this->quoteRepository = $quoteRepository;
        $this->maskedQuoteIdToQuoteId = $maskedQuoteIdToQuoteIdInterface;
        $this->quoteIdToMaskedQuoteId = $quoteIdToMaskedQuoteId;
        $this->url = $url;
    }

    /**
     * @param Quote|null $quote
     *
     * @throws FailedToUpdateAutomationRecordException
     */
    public function setAutomationRecordRecovered(?Quote $quote): void
    {
        if (!$quote || !$quote->getId()) {
            return;
        }

        $records = $this->getAutomationRecordService()->findBy(['cartId' => $quote->getId()]);

        if (!empty($records[0])) {
            $record = $records[0];
            $record->setIsRecovered(true);
            $this->getAutomationRecordService()->update($record);
        }
    }

    /**
     * @param int $cartId
     *
     * @return Quote|null
     */
    public function getQuoteData($cartId): ?Quote
    {
        try {
            /** @var Quote $quote */
            $quote = $this->quoteRepository->getActive($cartId);

            if ($quote->isEmpty()) {
                return null;
            }

            return $quote;
        } catch (NoSuchEntityException $e) {
            Logger::logInfo("There is no quote with id $cartId.", 'Integration');

            return null;
        }
    }

    /**
     * @param string $customerId
     *
     * @return CartInterface|Quote|null
     */
    public function getActiveQuoteForCustomer(string $customerId)
    {
        try {
            $quote = $this->quoteRepository->getActiveForCustomer((int)$customerId);
            // @phpstan-ignore-next-line
            if ($quote->isEmpty()) {
                return null;
            }

            return $quote;
        } catch (NoSuchEntityException $e) {
            Logger::logInfo("There is no quotes for customer with id $customerId.", 'Integration');

            return null;
        }
    }

    /**
     * @param string $maskId
     *
     * @return Quote|null
     */
    public function getQuoteByMaskId(string $maskId): ?Quote
    {
        try {
            $quoteId = $this->maskedQuoteIdToQuoteId->execute($maskId);
            return $this->getQuoteData($quoteId);
        } catch (NoSuchEntityException $e) {
            Logger::logInfo("There is no quote with mask $maskId.", 'Integration');

            return null;
        }
    }

    /**
     * @param Quote|null $source
     * @param Quote|null $target
     *
     * @return Quote|null
     */
    public function mergeQuotes(?Quote $source, ?Quote $target): ?Quote
    {
        if ($source === null && $target === null) {
            return null;
        }

        if ($target === null) {
            return $source;
        }

        if ($source === null || $source->getId() === $target->getId()) {
            return $target;
        }

        $target->merge($source);

        $source->setIsActive(false);
        $this->quoteRepository->save($source);

        $target->setIsActive(true);
        $target->setStoreId($source->getStoreId());
        $this->quoteRepository->save($target);

        return $target;
    }

    /**
     * @param Quote $quote
     *
     * @return string
     */
    public function getRecoverLink(Quote $quote): string
    {
        $url = 'cleverreach/automation/cartrecovery';
        $maskedId = '';

        try {
            $maskedId = $this->quoteIdToMaskedQuoteId->execute($quote->getId());
        } catch (NoSuchEntityException $e) {
            Logger::logInfo("There is no quote with id {$quote->getId()}.", 'Integration');
        }

        return $this->url->getUrl($url, ['mask' => $maskedId]);
    }

    /**
     * Provides automation record service.
     *
     * @return AutomationRecordService
     */
    protected function getAutomationRecordService(): AutomationRecordService
    {
        /** @var AutomationRecordService $automationRecordService */
        $automationRecordService = ServiceRegister::getService(AutomationRecordService::CLASS_NAME);

        return $automationRecordService;
    }
}
