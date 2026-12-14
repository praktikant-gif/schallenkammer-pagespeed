<?php
/**
 * @copyright Copyright (c) 2016 Fooman Limited (http://www.fooman.co.nz)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Fooman\Surcharge\Model\Total\Quote;

use Fooman\Surcharge\Model\ResourceModel\Surcharge\Collection;
use Fooman\Surcharge\Model\Surcharge as SurchargeModel;
use Fooman\Totals\Helper\QuoteAddress;
use Fooman\Totals\Model\GroupFactory;
use Fooman\Totals\Model\QuoteAddressTotalManagement;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\Registry;
use Magento\Quote\Api\Data\ShippingAssignmentInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address\Total;
use Magento\Quote\Model\Quote\Address\Total\AbstractTotal;
use Magento\Store\Model\Store;

class Surcharge extends AbstractTotal
{

    /**
     * @var QuoteAddressTotalManagement
     */
    private $quoteAddressTotalManagement;

    /**
     * @var QuoteAddress
     */
    private $quoteAddressHelper;

    /**
     * @var Collection
     */
    private $collection;

    /**
     * @var PriceCurrencyInterface
     */
    private $priceCurrency;

    /**
     * @var Registry
     */
    private $registry;

    /**
     * @var GroupFactory
     */
    private $groupFactory;

    /**
     * @param Collection $collection
     * @param QuoteAddressTotalManagement $quoteAddressTotalManagement
     * @param QuoteAddress $quoteAddressHelper
     * @param PriceCurrencyInterface $priceCurrency
     * @param Registry $registry
     * @param GroupFactory $groupFactory
     */
    public function __construct(
        Collection $collection,
        QuoteAddressTotalManagement $quoteAddressTotalManagement,
        QuoteAddress $quoteAddressHelper,
        PriceCurrencyInterface $priceCurrency,
        Registry $registry,
        GroupFactory $groupFactory
    ) {
        $this->collection = $collection;
        $this->quoteAddressTotalManagement = $quoteAddressTotalManagement;
        $this->quoteAddressHelper = $quoteAddressHelper;
        $this->priceCurrency = $priceCurrency;
        $this->registry = $registry;
        $this->groupFactory = $groupFactory;
    }

    /**
     * @return string
     */
    public function getLabel()
    {
        return (string)__('Surcharge');
    }

    /**
     * @param Quote                          $quote
     * @param ShippingAssignmentInterface $shippingAssignment
     * @param Total            $total
     *
     * @return $this
     */
    public function collect(
        Quote $quote,
        ShippingAssignmentInterface $shippingAssignment,
        Total $total
    ) {
        parent::collect($quote, $shippingAssignment, $total);

        $address = $shippingAssignment->getShipping()->getAddress();

        if (!$shippingAssignment->getItems()) {
            return $this;
        }

        $surchargeTotalFee = 0;
        $surchargeBaseTotalFee = 0;
        $processedSurcharges = [];
        $foomanTotalGroup = $this->groupFactory->create();

        $surcharges = $this->getSurcharges($quote->getStoreId());

        if ($surcharges->getSize() > 0) {
            foreach ($surcharges as $surcharge) {
                $surchargeTotals = $surcharge->collect($quote, $shippingAssignment);
                if (!empty($surchargeTotals)) {
                    foreach ($surchargeTotals as $surchargeTotal) {
                        $foomanTotalGroup->addItem($surchargeTotal, (int)$surcharge->getSortOrder());
                        $surchargeTotal->setSortOrder((int)$surcharge->getSortOrder());
                        $surchargeTotalFee += $surchargeTotal->getAmount();
                        $surchargeBaseTotalFee += $surchargeTotal->getBaseAmount();
                        $this->quoteAddressHelper->setExtensionAttributes(
                            $address,
                            $surchargeTotal
                        );
                    }
                    $processedSurcharges[$surcharge->getTypeId()] = true;
                }
            }
        }
        $total->setFoomanSurcharges($foomanTotalGroup);
        $this->removeInactiveSurcharges($quote, $processedSurcharges);

        $total->setTotalAmount(SurchargeModel::CODE, $this->priceCurrency->round($surchargeTotalFee));
        $total->setBaseTotalAmount(SurchargeModel::CODE, $this->priceCurrency->round($surchargeBaseTotalFee));

        return $this;
    }

    private function removeInactiveSurcharges($quote, $processedSurcharges)
    {
        $dbSurcharges = $this->quoteAddressTotalManagement
            ->getByCodeAndQuoteId(SurchargeModel::CODE, $quote->getId());
        if ($dbSurcharges) {
            foreach ($dbSurcharges as $dbSurcharge) {
                if (!isset($processedSurcharges[$dbSurcharge->getTypeId()])) {
                    $this->quoteAddressTotalManagement->deleteByTypeIdAndQuoteId(
                        $dbSurcharge->getTypeId(),
                        $quote->getId()
                    );
                }
            }
        }
        if ($quote->getIsVirtual()) {
            $address = $quote->getBillingAddress();
        } else {
            $address = $quote->getShippingAddress();
        }

        $extAttr = $address->getExtensionAttributes();
        if (!$extAttr) {
            return;
        }

        $foomanTotalGroup = $extAttr->getFoomanTotalGroup();
        if (!$foomanTotalGroup) {
            return;
        }

        if ($foomanTotalGroup->getItems()) {
            foreach ($foomanTotalGroup->getItems() as $total) {
                if (!isset($processedSurcharges[$total->getTypeId()])) {
                    $foomanTotalGroup->removeByTypeId($total->getTypeId());
                }
            }
        }
    }

    /**
     * @param Quote $quote
     * @param Total $total
     *
     * @return array
     */
    public function fetch(Quote $quote, Total $total)
    {
        $value = 0;
        $totals = [];
        $surchargeTotals = $this->getSurchargeTotals($total);
        if (!empty($surchargeTotals)) {
            foreach ($surchargeTotals as $quoteAddressTotal) {
                $value += $quoteAddressTotal->getAmount();
                $totals[] = $quoteAddressTotal;
                $this->ensureExtensionAttrIsSet($quote, $quoteAddressTotal);
            }
        }

        return [
            'code' => SurchargeModel::CODE,
            'title' => $this->getLabel(),
            'value' => $value,
            'full_info' => $totals
        ];
    }

    /**
     * @param $storeId
     *
     * @return Collection
     */
    public function getSurcharges($storeId)
    {
        return $this->collection
            ->addFieldToFilter('store_id', [$storeId, Store::DEFAULT_STORE_ID])
            ->addFieldToFilter('is_active', true)
            ->addOrder('sort_order', 'ASC');
    }

    /**
     * If the totals are retrieved from the DB the surcharge totals are available via the registry
     * @see \Fooman\Totals\Plugin\CartTotalGet::aroundGet()
     *
     * If we have just run a collect on this quote in the same process
     * \Magento\Quote\Model\Quote\Address\Total will have the totals available via
     * getFoomanSurcharges()
     *
     * @param Total $total
     *
     * @return array
     */
    private function getSurchargeTotals(
        Total $total
    ) {
        $totals = [];
        $foomanTotalGroup = $total->getFoomanSurcharges();
        if ($foomanTotalGroup) {
            $quoteAddressTotals = $foomanTotalGroup->getItems();
            if (!empty($quoteAddressTotals)) {
                foreach ($quoteAddressTotals as $quoteTotal) {
                    if ($quoteTotal->getCode() === SurchargeModel::CODE) {
                        $totals[] = $quoteTotal;
                    }
                }
            }
        }

        if (!empty($totals)) {
            return $totals;
        }
        $extensionAttributes = $this->registry->registry('fooman_totals_quote_address_extension_attributes');
        if ($extensionAttributes) {
            $foomanTotalGroup = $extensionAttributes->getFoomanTotalGroup();
            if ($foomanTotalGroup) {
                $quoteAddressTotals = $foomanTotalGroup->getItems();
                if (!empty($quoteAddressTotals)) {
                    foreach ($quoteAddressTotals as $quoteTotal) {
                        if ($quoteTotal->getCode() === SurchargeModel::CODE) {
                            $totals[] = $quoteTotal;
                        }
                    }
                }
            }
        }

        return $totals;
    }

    private function ensureExtensionAttrIsSet($quote, $surchargeTotal)
    {
        if ($quote->getIsVirtual()) {
            $address = $quote->getBillingAddress();
        } else {
            $address = $quote->getShippingAddress();
        }

        $this->quoteAddressHelper->setExtensionAttributes(
            $address,
            $surchargeTotal
        );
    }
}
