<?php
namespace Econsor\Schallenkammer\Plugin\Model;

class MethodList
{
    public function afterGetAvailableMethods(
        \Magento\Payment\Model\MethodList $subject,
        $availableMethods,
        \Magento\Quote\Api\Data\CartInterface $quote = null
    ) {
        file_put_contents(BP . '/var/log/scommerce.log', "[".date('Y-m-d H:i:s')."] QUOTE DEBUG: ".($quote ? $quote->getId() : 'NULL').PHP_EOL, FILE_APPEND);

        $billingCountry = $this->getBillingCountryFromQuote($quote);
        $billingCompany = $this->getBillingCompanyFromQuote($quote);
        $noBanktransferCountries = ['DE', 'AT'];

        // Log quote info
        $logData = [
            'billing_country' => $billingCountry,
            'billing_company' => $billingCompany,
            'available_before' => array_map(fn($m) => $m->getCode(), $availableMethods)
        ];
        file_put_contents(BP . '/var/log/scommerce.log', "[".date('Y-m-d H:i:s')."] BEFORE FILTER: ".print_r($logData, true), FILE_APPEND);

        foreach ($availableMethods as $key => $method) {
            $removed = false;

            // Bank transfer rules
            if ($billingCountry) {
                if (in_array($billingCountry, $noBanktransferCountries) && $method->getCode() == 'banktransfer') {
                    unset($availableMethods[$key]);
                    $removed = true;
                }
                if (!in_array($billingCountry, $noBanktransferCountries) && $method->getCode() != 'banktransfer') {
                    unset($availableMethods[$key]);
                    $removed = true;
                }
            }

            // Checkmo / company rules
            if (!$billingCompany && $method->getCode() == 'checkmo') {
                unset($availableMethods[$key]);
                $removed = true;
            }

            if ($removed) {
                file_put_contents(BP . '/var/log/scommerce.log', "[".date('Y-m-d H:i:s')."] REMOVED METHOD: ".$method->getCode()." | Country: ".$billingCountry." | Company: ".$billingCompany.PHP_EOL, FILE_APPEND);
            }
        }

        // Log final available methods
        $logDataAfter = array_map(fn($m) => $m->getCode(), $availableMethods);
        file_put_contents(BP . '/var/log/scommerce.log', "[".date('Y-m-d H:i:s')."] AFTER FILTER: ".print_r($logDataAfter, true).PHP_EOL, FILE_APPEND);

        return $availableMethods;
    }

    private function getBillingCountryFromQuote($quote)
    {
        if ($quote && $quote->getBillingAddress()) {
            return $quote->getBillingAddress()->getCountryId();
        }
        return '';
    }

    private function getBillingCompanyFromQuote($quote)
    {
        if ($quote && $quote->getBillingAddress()) {
            return $quote->getBillingAddress()->getCompany();
        }
        return '';
    }
}
