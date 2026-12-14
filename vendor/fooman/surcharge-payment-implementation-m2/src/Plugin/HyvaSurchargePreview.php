<?php
/**
 * @copyright Copyright (c) 2009 Fooman Limited (http://www.fooman.co.nz)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Fooman\SurchargePayment\Plugin;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Hyva\Checkout\ViewModel\Checkout\Payment\MethodList;
use Magento\Framework\Pricing\Helper\Data as PricingHelper;
use Fooman\Surcharge\Helper\Surcharge as SurchargeHelper;
use Fooman\SurchargePayment\Model\SurchargeAdjustedPaymentMethodFactory;
use Magento\Quote\Model\QuoteFactory;
use Magento\Store\Model\ScopeInterface;
use Magento\Framework\View\Element\Template;
use Magento\Payment\Model\MethodInterface as PaymentMethodInterface;

/**
 * requires update to
 * vendor/hyva-themes/magento2-hyva-checkout/src/view/frontend/templates/checkout/payment/method-list.phtml
 * change
 * <?= $escaper->escapeHtml($method->getTitle()) ?>
 *     to
 * <?= $escaper->escapeHtml($methodMetaData->getFoomanAdjustedTitle()??$method->getTitle()) ?>
 */
class HyvaSurchargePreview
{
    /**
     * @var ScopeConfigInterface
     */
    private $scopeConfig;

    /**
     * @var QuoteFactory
     */
    private $quoteFactory;

    /**
     * @var SurchargeHelper
     */
    private $surchargeHelper;

    /**
     * @var PricingHelper
     */
    private $pricingHelper;

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param QuoteFactory $quoteFactory
     * @param SurchargeHelper $surchargeHelper
     * @param PricingHelper $pricingHelper
     */
    public function __construct(
        ScopeConfigInterface $scopeConfig,
        QuoteFactory $quoteFactory,
        SurchargeHelper $surchargeHelper,
        PricingHelper $pricingHelper
    ) {
        $this->scopeConfig = $scopeConfig;
        $this->quoteFactory = $quoteFactory;
        $this->surchargeHelper = $surchargeHelper;
        $this->pricingHelper = $pricingHelper;
    }

    /**
     * @param MethodList $subject
     * @param $result
     * @param Template $parent
     * @param PaymentMethodInterface $method
     * @return mixed
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function afterGetMethodMetaData(
        MethodList $subject,
        $result,
        Template $parent,
        PaymentMethodInterface $method
    ) {
        $originalQuote = $method->getInfoInstance()->getQuote();

        if (!$originalQuote) {
            return $result;
        }

        if ($this->scopeConfig->isSetFlag(
            'sales/surcharge/titleadjust',
            ScopeInterface::SCOPE_STORE,
            $originalQuote->getStoreId()
        )) {
            try {
                $methodCode = $method->getCode();
                $quoteClone = $this->quoteFactory->create();
                $quoteClone->setStoreId($originalQuote->getStoreId());

                $quoteClone->merge($originalQuote);
                $payment = $quoteClone->getPayment();
                $payment->setQuote($quoteClone);
                $quoteClone->getPayment()->importData(
                    [
                        'method' => $methodCode,
                        'additional_data'=> [
                            'fooman_payment_surcharge_preview' => 'true',
                            'buckaroo_skip_validation' => 'true'
                        ]
                    ]
                );
                if ($originalQuote->getCustomer()) {
                    $quoteClone->setCustomer($originalQuote->getCustomer());
                    $quoteClone->setCustomerIsGuest(0);
                }
                $quoteClone->setBillingAddress($originalQuote->getBillingAddress());
                $quoteClone->setShippingAddress($originalQuote->getShippingAddress());
                if ($quoteClone->isVirtual()) {
                    $address = $quoteClone->getBillingAddress();
                } else {
                    $address = $quoteClone->getShippingAddress();
                }

                $address->setId(null);
                $quoteClone->setTotalsCollectedFlag(false);
                $quoteClone->collectTotals();
            } catch (\Exception $e) {
                return $result;
            }

            $appliedSurcharges = [];

            if ($foomanTotalGroup = $address->getExtensionAttributes()->getFoomanTotalGroup()) {
                foreach ($foomanTotalGroup->getItems() as $item) {
                    $appliedSurcharges[] = [
                        'amount' => $item->getAmount(),
                        'surcharge' => $this->surchargeHelper->getSurchargeByTypeId($item->getTypeId())
                    ];
                }
            } else {
                return $result;
            }

            $descriptions = [];
            $totalAmount = 0;

            foreach ($appliedSurcharges as $appliedSurcharge) {
                if ($appliedSurcharge['amount'] != 0) {
                    $descriptions[] = $appliedSurcharge['surcharge']->getDescription();
                }
                $totalAmount += $appliedSurcharge['amount'];
            }

            if ($totalAmount != 0) {
                $formattedAmount = $this->pricingHelper->currency(
                    $totalAmount,
                    true,
                    false
                );
                $result->setFoomanAdjustedTitle($this->replaceTitle(
                    $method->getTitle(),
                    $formattedAmount,
                    implode(', ', $descriptions)
                ));
            }
        }

        return $result;
    }

    /**
     * @param string $title
     * @param string $formattedAmount
     * @param string $description
     * @return string
     */
    private function replaceTitle($title, $formattedAmount, $description)
    {
        $search = ['{TITLE}', '{AMOUNT}', '{DESCRIPTION}'];
        $replace = [$title, $formattedAmount, $description];
        $format = $this->scopeConfig->getValue('sales/surcharge/titleformat');
        $result = str_replace($search, $replace, $format);

        return $result;
    }
}
