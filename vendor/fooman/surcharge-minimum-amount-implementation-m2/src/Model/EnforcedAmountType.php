<?php
/**
 * @copyright Copyright (c) 2009 Fooman Limited (http://www.fooman.co.nz)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Fooman\SurchargeMinimumAmount\Model;

use Fooman\Surcharge\Api\Data\TypeInterface;
use Fooman\Surcharge\Api\SurchargeInterface;
use Fooman\Surcharge\Helper\Currency;
use Fooman\Surcharge\Helper\SurchargeConfig;
use Fooman\Surcharge\Model\SurchargeCalculationFactory;
use Fooman\Totals\Model\QuoteAddressTotal;
use Fooman\Totals\Model\QuoteAddressTotalManagement;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Api\Data\CartInterface;
use Magento\Quote\Api\Data\ShippingAssignmentInterface;

class EnforcedAmountType implements TypeInterface
{
    /**
     * @var string
     */
    private $type = 'enforced_amount';

    /**
     * @var SurchargeConfig
     */
    private $surchargeConfigHelper;

    /**
     * @var SurchargeCalculationFactory
     */
    private $surchargeCalculationFactory;

    /**
     * @var Currency
     */
    private $currencyHelper;

    /**
     * @var QuoteAddressTotalManagement
     */
    private $quoteAddressTotalManagement;

    /**
     * @param SurchargeCalculationFactory $surchargeCalculationFactory
     * @param SurchargeConfig $surchargeConfigHelper
     * @param Currency $currencyHelper
     * @param QuoteAddressTotalManagement $quoteAddressTotalManagement
     */
    public function __construct(
        SurchargeCalculationFactory $surchargeCalculationFactory,
        SurchargeConfig $surchargeConfigHelper,
        Currency $currencyHelper,
        QuoteAddressTotalManagement $quoteAddressTotalManagement
    ) {
        $this->surchargeCalculationFactory = $surchargeCalculationFactory;
        $this->surchargeConfigHelper = $surchargeConfigHelper;
        $this->currencyHelper = $currencyHelper;
        $this->quoteAddressTotalManagement = $quoteAddressTotalManagement;
    }

    /**
     * @param SurchargeInterface $surcharge
     * @param CartInterface $quote
     * @param ShippingAssignmentInterface $shippingAssignment
     * @return array|QuoteAddressTotal[]
     * @throws LocalizedException
     */
    public function calculate(
        SurchargeInterface $surcharge,
        CartInterface $quote,
        ShippingAssignmentInterface $shippingAssignment
    ) {
        $config = $this->surchargeConfigHelper->getConfig($surcharge);
        $surchargeCalculation = $this->surchargeCalculationFactory
            ->create(['quote' => $quote, 'surcharge' => $surcharge, 'assignment' => $shippingAssignment]);

        $currentSubTotal = $surchargeCalculation->getCurrentSubTotal();

        if ($currentSubTotal < $this->getEnforcedAmount($config, $quote)
            && $surchargeCalculation->shouldSurchargeApply($quote, $config, $currentSubTotal)
        ) {
            $total = $surchargeCalculation->processTotals(true);
            $this->enforceAmount($quote, $total, $currentSubTotal, $config);
            $total->setLabel($surcharge->getDescription());
            return [$total];
        }

        $this->quoteAddressTotalManagement->deleteByTypeIdAndQuoteId($surcharge->getTypeId(), $quote->getId());
        return [];
    }

    public function getEnforcedAmount($config, $quote)
    {
        return $config->getEnforcedAmount();
    }

    /**
     * @return string
     */
    public function getLabel()
    {
        return (string)__('Minimum Order Fee');
    }

    /**
     * @return string
     */
    public function getType()
    {
        return $this->type;
    }

    private function enforceAmount($quote, $total, $currentSubTotal, $config)
    {
        $total->setBaseAmount($this->currencyHelper->round($config->getEnforcedAmount() - $currentSubTotal));
        $total->setAmount($this->currencyHelper->convertToQuoteCurrency($quote, $total->getBaseAmount()));
    }
}
