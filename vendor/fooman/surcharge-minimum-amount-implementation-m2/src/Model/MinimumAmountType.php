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
use Fooman\Surcharge\Helper\SurchargeConfig;
use Fooman\Surcharge\Model\SurchargeCalculationFactory;
use Fooman\Totals\Model\QuoteAddressTotal;
use Fooman\Totals\Model\QuoteAddressTotalManagement;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Api\Data\CartInterface;
use Magento\Quote\Api\Data\ShippingAssignmentInterface;

class MinimumAmountType implements TypeInterface
{
    /**
     * @var string
     */
    private $type = 'minimum_amount';

    /**
     * @var SurchargeConfig
     */
    private $surchargeConfigHelper;

    /**
     * @var SurchargeCalculationFactory
     */
    private $surchargeCalculationFactory;

    /**
     * @var QuoteAddressTotalManagement
     */
    private $quoteAddressManagement;

    /**
     * @param SurchargeCalculationFactory $surchargeCalculationFactory
     * @param SurchargeConfig $surchargeConfigHelper
     * @param QuoteAddressTotalManagement $quoteAddressTotalManagement
     */
    public function __construct(
        SurchargeCalculationFactory $surchargeCalculationFactory,
        SurchargeConfig $surchargeConfigHelper,
        QuoteAddressTotalManagement $quoteAddressTotalManagement
    ) {
        $this->surchargeCalculationFactory = $surchargeCalculationFactory;
        $this->surchargeConfigHelper = $surchargeConfigHelper;
        $this->quoteAddressManagement = $quoteAddressTotalManagement;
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

        if ($currentSubTotal < $this->getMinimumAmount($config, $quote)) {
            $total = $surchargeCalculation->processTotals();
            $total->setLabel($surcharge->getDescription());
            return [$total];
        }

        $this->quoteAddressManagement->deleteByTypeIdAndQuoteId($surcharge->getTypeId(), $quote->getId());
        return [];
    }

    public function getMinimumAmount($config, $quote)
    {
        return $config->getMinimumAmount();
    }

    /**
     * @return string
     */
    public function getLabel()
    {
        return (string)__('Small Order Fee');
    }

    /**
     * @return string
     */
    public function getType()
    {
        return $this->type;
    }
}
