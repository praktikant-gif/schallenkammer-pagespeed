<?php
/**
 * @copyright Copyright (c) 2016 Fooman Limited (http://www.fooman.co.nz)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Fooman\Surcharge\Model\Quote\Pdf;

use Fooman\Surcharge\Model\SurchargeConfigProvider;
use Magento\Sales\Model\Order\Pdf\Total\DefaultTotal;
use Magento\Tax\Helper\Data;
use Magento\Tax\Model\Calculation;
use Magento\Tax\Model\ResourceModel\Sales\Order\Tax\CollectionFactory;

class Surcharge extends DefaultTotal
{
    /**
     * @var SurchargeConfigProvider
     */
    private $surchargeConfig;

    /**
     * @param Data $taxHelper
     * @param Calculation $taxCalculation
     * @param CollectionFactory $ordersFactory
     * @param SurchargeConfigProvider $surchargeHelper
     * @param array $data
     */
    public function __construct(
        Data $taxHelper,
        Calculation $taxCalculation,
        CollectionFactory $ordersFactory,
        SurchargeConfigProvider $surchargeHelper,
        array $data = []
    ) {
        $this->surchargeConfig = $surchargeHelper;
        parent::__construct($taxHelper, $taxCalculation, $ordersFactory, $data);
    }

    /**
     * @return array
     */
    public function getTotalsForDisplay()
    {
        $totalsItems = $this->getTotalsItems($this->getSource());

        if (empty($totalsItems)) {
            return [];
        }

        $totals = [];

        $displayZero = $this->surchargeConfig->isZeroDisplayed();
        $displayBoth = $this->surchargeConfig->isDisplayedBoth();
        $taxExcl = $this->surchargeConfig->isDisplayedTaxExclusive();
        $fontSize = $this->getFontSize() ? $this->getFontSize() : 7;

        foreach ($totalsItems as $total) {
            if (!$displayZero && !($total->getAmount() <> 0)) {
                continue;
            }

            if ($displayBoth) {
                $totals[] = [
                    'amount' => $this->getSource()->formatPriceTxt($total->getAmount()),
                    'base_amount' => $this->getSource()->getBaseCurrency()->formatTxt($total->getBaseAmount()),
                    'label' => __($total->getLabel()) . ' (' . __('Excl. Tax'). '):',
                    'font_size' => $fontSize
                ];
                $totals[] = [
                    'amount' => $this->getSource()->formatPriceTxt($total->getAmount() + $total->getTaxAmount()),
                    'base_amount' => $this->getSource()->getBaseCurrency()->formatTxt(
                        $total->getBaseAmount() + $total->getBaseTaxAmount()
                    ),
                    'label' => __($total->getLabel()) . ' (' . __('Incl. Tax'). '):',
                    'font_size' => $fontSize
                ];
            } elseif ($taxExcl) {
                $totals[] = [
                    'amount' => $this->getSource()->formatPriceTxt($total->getAmount()),
                    'base_amount' => $this->getSource()->getBaseCurrency()->formatTxt($total->getBaseAmount()),
                    'label' => __($total->getLabel()) . ':',
                    'font_size' => $fontSize
                ];
            } else {
                $totals[] = [
                    'amount' => $this->getSource()->formatPriceTxt($total->getAmount() + $total->getTaxAmount()),
                    'base_amount' => $this->getSource()->getBaseCurrency()->formatTxt(
                        $total->getBaseAmount() + $total->getBaseTaxAmount()
                    ),
                    'label' => __($total->getLabel()) . ':',
                    'font_size' => $fontSize
                ];
            }
        }

        return $totals;
    }

    public function canDisplay()
    {
        $totalsItems = $this->getTotalsItems($this->getSource());
        return (count($totalsItems) > 0);
    }

    private function getTotalsItems($quote)
    {
        if ($quote->isVirtual()) {
            $totals = $quote->getBillingAddress()->getTotals();
        } else {
            $totals = $quote->getShippingAddress()->getTotals();
        }

        if (!isset($totals['fooman_surcharge'])) {
            return [];
        }
        return $totals['fooman_surcharge']->getFullInfo();
    }
}
