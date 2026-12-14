<?php

namespace Swissup\AddressAutocomplete\Block\Adminhtml;

use Magento\Framework\View\Element\Template;

class CountryData extends Template
{
    private $directoryHelper;

    public function __construct(
        Template\Context $context,
        \Magento\Directory\Helper\Data $directoryHelper,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->directoryHelper = $directoryHelper;
    }

    public function getCountryData()
    {
        $result = [];
        $regionsData = $this->directoryHelper->getRegionData();

        foreach ($this->directoryHelper->getCountryCollection() as $code => $data) {
            $result[$code]['name'] = $data->getName();
            if (array_key_exists($code, $regionsData)) {
                foreach ($regionsData[$code] as $key => $region) {
                    $result[$code]['regions'][$key]['code'] = $region['code'];
                    $result[$code]['regions'][$key]['name'] = $region['name'];
                }
            }
        }

        return $result;
    }
}
