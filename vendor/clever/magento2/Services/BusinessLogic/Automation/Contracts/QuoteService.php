<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\Automation\Contracts;

use Magento\Quote\Api\Data\CartInterface;
use Magento\Quote\Model\Quote;

interface QuoteService
{
    /**
     * @param Quote|null $quote
     *
     * @return void
     */
    public function setAutomationRecordRecovered(?Quote $quote): void;

    /**
     * @param mixed $cartId
     *
     * @return Quote|null
     */
    public function getQuoteData($cartId): ?Quote;

    /**
     * @param string $customerId
     *
     * @return CartInterface|Quote|null
     */
    public function getActiveQuoteForCustomer(string $customerId);

    /**
     * @param string $maskId
     *
     * @return Quote|null
     */
    public function getQuoteByMaskId(string $maskId): ?Quote;

    /**
     * @param Quote|null $source
     * @param Quote|null $target
     *
     * @return Quote|null
     */
    public function mergeQuotes(?Quote $source, ?Quote $target): ?Quote;

    /**
     * @param Quote $quote
     *
     * @return string
     */
    public function getRecoverLink(Quote $quote): string;
}
