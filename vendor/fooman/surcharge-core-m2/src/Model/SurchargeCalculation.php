<?php
/**
 * @copyright Copyright (c) 2016 Fooman Limited (http://www.fooman.co.nz)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Fooman\Surcharge\Model;

class SurchargeCalculation
{
    public const FIXED = 'fixed';

    public const PERCENT = 'percent';

    public const FIXED_PLUS_PERCENT = 'fixed_plus_percent';

    public const FIXED_MINIMUM = 'fixed_minimum';

    /**
     * @var \Fooman\Surcharge\Helper\Currency
     */
    private $currencyHelper;

    /**
     * @var \Fooman\Surcharge\Helper\SurchargeConfig
     */
    private $surchargeConfigHelper;

    /**
     * @var \Fooman\Totals\Model\QuoteAddressTotalFactory
     */
    private $quoteAddressTotalFactory;

    /**
     * @var \Magento\Quote\Api\Data\CartInterface
     */
    private $quote;

    /**
     * @var \Fooman\Surcharge\Api\SurchargeInterface
     */
    private $surcharge;

    /**
     * @var \Fooman\Surcharge\Model\SurchargeConfig
     */
    private $surchargeConfig;

    /**
     * @var SurchargeRestrictor
     */
    private $surchargeRestrictor;

    /**
     * @var \Magento\Tax\Model\Calculation
     */
    private $calculation;

    /**
     * @var \Magento\Tax\Model\Config
     */
    private $taxConfig;

    /**
     * @var \Magento\Quote\Api\Data\AddressInterface
     */
    private $assignment;

    /**
     * @param \Fooman\Surcharge\Helper\Currency             $currencyHelper
     * @param \Fooman\Surcharge\Helper\SurchargeConfig      $surchargeConfigHelper
     * @param \Fooman\Totals\Model\QuoteAddressTotalFactory $quoteAddressTotalFactory
     * @param \Magento\Quote\Api\Data\CartInterface         $quote
     * @param \Fooman\Surcharge\Api\SurchargeInterface      $surcharge
     * @param SurchargeRestrictor                           $surchargeRestrictor
     * @param \Magento\Tax\Model\Calculation                $calculation
     * @param \Magento\Tax\Model\Config                     $taxConfig
     * @param \Magento\Quote\Api\Data\AddressInterface      $assignment
     */
    public function __construct(
        \Fooman\Surcharge\Helper\Currency $currencyHelper,
        \Fooman\Surcharge\Helper\SurchargeConfig $surchargeConfigHelper,
        \Fooman\Totals\Model\QuoteAddressTotalFactory $quoteAddressTotalFactory,
        \Magento\Quote\Api\Data\CartInterface $quote,
        \Fooman\Surcharge\Api\SurchargeInterface $surcharge,
        SurchargeRestrictor $surchargeRestrictor,
        \Magento\Tax\Model\Calculation $calculation,
        \Magento\Tax\Model\Config $taxConfig,
        \Magento\Quote\Api\Data\ShippingAssignmentInterface $assignment
    ) {
        $this->currencyHelper = $currencyHelper;
        $this->surchargeConfigHelper = $surchargeConfigHelper;
        $this->quoteAddressTotalFactory = $quoteAddressTotalFactory;
        $this->quote = $quote;
        $this->surcharge = $surcharge;
        $this->surchargeRestrictor = $surchargeRestrictor;
        $this->calculation = $calculation;
        $this->taxConfig = $taxConfig;
        $this->assignment = $assignment;
    }

    /**
     * @return float
     */
    public function getCurrentSubTotal()
    {
        $subTotal = 0;
        if ($this->quote->getIsMultiShipping()) {
            return $this->getCurrentAssignmentAddressTotal($this->assignment, $subTotal);
        }
        foreach ($this->quote->getAllAddresses() as $address) {
            $subTotal = $this->getCurrentAddressTotal($address, $subTotal);
        }
        return $subTotal;
    }

    public function shouldSurchargeApply($quote, $config, $currentSubtotal)
    {
        return $this->surchargeRestrictor->surchargeApplies($quote, $config, $currentSubtotal);
    }

    private function getSurchargeConfig()
    {
        if (null === $this->surchargeConfig) {
            $this->surchargeConfig = $this->surchargeConfigHelper->getConfig($this->surcharge);
        }
        return $this->surchargeConfig;
    }

    /**
     * @return float
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    private function getBaseSurchargeAmount()
    {
        $amount = 0;
        $currentSubtotal = $this->getCurrentSubTotal();
        $config = $this->surchargeConfigHelper->getConfig($this->surcharge);

        if ($this->shouldSurchargeApply($this->quote, $config, $currentSubtotal)) {
            switch ($config->getCalculationMode()) {
                case self::FIXED:
                    $amount = $config->getFixed();
                    break;

                case self::PERCENT:
                    $amount = $currentSubtotal * $config->getRate() / 100;
                    break;

                case self::FIXED_PLUS_PERCENT:
                    $amount = ($currentSubtotal * $config->getRate() / 100)
                        + $config->getFixed();
                    break;

                case self::FIXED_MINIMUM:
                    $amount = $currentSubtotal * $config->getRate() / 100;
                    if ($amount < $config->getFixed()) {
                        $amount = $config->getFixed();
                    }
                    break;
                default:
                    $amount = 0;
            }
        }

        return $this->currencyHelper->round($amount);
    }

    private function adjustForTaxIncl($total)
    {
        $amount = $total->getBaseAmount();
        $taxInclusive = (int)$this->surcharge->getTaxInclusive();
        if ($amount && $this->surcharge->getTaxClassId() && ($taxInclusive === 1 || $taxInclusive === 2)) {
            $taxRateRequest = $this->getTaxRateRequest();
            if ($taxInclusive === 1) {
                $rate = $this->calculation->getRate($taxRateRequest);
            } elseif ($taxInclusive === 2) {
                $rate = $this->calculation->getStoreRate($taxRateRequest);
            }
            $tax = $this->calculation->calcTaxAmount($amount, $rate, true, true);
            if ($this->ratesSimilarOrCrossBorder($rate, $taxRateRequest)) {
                //we only set base price if we can later use for tax inclusive calculations
                $total->setBasePrice($amount);
            }
            $total->setBaseAmount($amount - $tax);
        }
    }

    public function ratesSimilarOrCrossBorder($rate, $taxRateRequest)
    {
        if ($this->taxConfig->crossBorderTradeEnabled($this->quote->getStoreId())) {
            return true;
        }
        $storeRate = $this->calculation->getStoreRate($taxRateRequest, $this->quote->getStoreId());
        return (abs($rate - $storeRate) < 0.00001);
    }

    /**
     * @param $reset
     * @param $amount
     * @param $adjustTax
     * @return \Fooman\Totals\Model\QuoteAddressTotal
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function processTotals($reset = false, $amount = null, $adjustTax = false)
    {
        /** @var \Fooman\Totals\Model\QuoteAddressTotal $total */
        $total = $this->quoteAddressTotalFactory->create();
        $total->setTypeId($this->surcharge->getTypeId());
        $total->setCode(\Fooman\Surcharge\Model\Surcharge::CODE);
        $total->setLabel((string) __($this->surcharge->getDescription()));

        if ($reset) {
            $total->setBaseAmount(0);
            $total->setAmount(0);
            return $total;
        }

        $total->setBaseAmount($amount);
        if (null === $total->getBaseAmount()) {
            $total->setBaseAmount($this->getBaseSurchargeAmount());
            $this->adjustForTaxIncl($total);
        } elseif ($adjustTax) {
            $this->adjustForTaxIncl($total);
        }

        $total->setAmount($this->currencyHelper
            ->convertToQuoteCurrency($this->quote, $total->getBaseAmount()));

        return $total;
    }

    public function processAdminTotal($storeAmount)
    {
        /** @var \Fooman\Totals\Model\QuoteAddressTotal $total */
        $total = $this->quoteAddressTotalFactory->create();
        $total->setTypeId($this->surcharge->getTypeId());
        $total->setCode(\Fooman\Surcharge\Model\Surcharge::CODE);
        $total->setLabel($this->surcharge->getDescription());

        $storeAmount = $this->currencyHelper->round($storeAmount);
        $baseAmount = $this->currencyHelper->convertToBaseCurrency($this->quote, $storeAmount);

        $total->setBaseAmount($baseAmount);
        $this->adjustForTaxIncl($total);
        $total->setAmount($this->currencyHelper
            ->convertToQuoteCurrency($this->quote, $total->getBaseAmount()));

        return $total;
    }

    /**
     * @param       $address
     * @param       $subTotal
     *
     * @return mixed
     */
    public function getCurrentAddressTotal($address, $subTotal = 0)
    {
        $basedOn = $this->getSurchargeConfig()->getSurchargeBasis();
        foreach ($address->getAllItems() as $item) {
            if (in_array(System\SurchargeBasis::BASED_ON_SUBTOTAL, $basedOn)
                && $this->shouldItemCountTowardsTotal($item, $this->surcharge)
            ) {
                $subTotal += $item->getBaseRowTotal()
                    - ($item->getBaseDiscountAmount() - $item->getBaseDiscountTaxCompensationAmount());
            }
        }
        if (in_array(System\SurchargeBasis::BASED_ON_SHIPPING, $basedOn)) {
            $subTotal += $address->getBaseShippingAmount();
        }

        if (in_array(System\SurchargeBasis::BASED_ON_SURCHARGES, $basedOn)) {
            $subTotal += $this->getOtherSurchargesAmount($address);
        }
        return $subTotal;
    }

    private function getOtherSurchargesAmount($address)
    {
        $amount = 0;

        $extAttr = $address->getExtensionAttributes();
        if (!$extAttr) {
            return $amount;
        }
        $foomanTotalGroup = $extAttr->getFoomanTotalGroup();
        if (!$foomanTotalGroup) {
            return $amount;
        }

        if ($foomanTotalGroup->getItems()) {
            foreach ($foomanTotalGroup->getItems() as $total) {
                if ($total->getTypeId() !== $this->surcharge->getTypeId()) {
                    $amount += $total->getBaseAmount();
                }
            }
        }

        return $amount;
    }

    public function getCurrentAssignmentAddressTotal($assignment, $subTotal = 0)
    {
        $basedOn = $this->getSurchargeConfig()->getSurchargeBasis();
        foreach ($assignment->getItems() as $item) {
            if (in_array(System\SurchargeBasis::BASED_ON_SUBTOTAL, $basedOn)
                && $this->shouldItemCountTowardsTotal($item, $this->surcharge)
            ) {
                $subTotal += $item->getBaseRowTotal()
                    - ($item->getBaseDiscountAmount() - $item->getBaseDiscountTaxCompensationAmount());
            }
        }
        if (in_array(System\SurchargeBasis::BASED_ON_SHIPPING, $basedOn)) {
            $subTotal += $assignment->getShipping()->getAddress()->getBaseShippingAmount();
        }

        if (in_array(System\SurchargeBasis::BASED_ON_SURCHARGES, $basedOn)) {
            $subTotal += $this->getOtherSurchargesAmount($assignment->getShipping()->getAddress());
        }
        return $subTotal;
    }

    public function shouldItemCountTowardsTotal($item, $surcharge)
    {
        return !$item->getParentItemId();
    }

    private function getTaxRateRequest()
    {
        $taxRateRequest = $this->calculation->getRateRequest(
            $this->quote->getShippingAddress(),
            $this->quote->getBillingAddress(),
            $this->quote->getCustomerTaxClassId(),
            $this->quote->getStoreId(),
            $this->quote->getCustomerId()
        );
        $taxRateRequest->setProductClassId(
            $this->surcharge->getTaxClassId()
        );
        return $taxRateRequest;
    }

    public function getSurcharge()
    {
        return $this->surcharge;
    }
}
