<?php
namespace Econsor\Schallenkammer\Plugin\Checkout;

class SimpleSku {
    public function __construct()
    {

    }

    public function afterGetItemData(\Magento\Checkout\CustomerData\DefaultItem $subject, $result, $item){

        foreach($result['options'] as $key => $option)
        {
            if($option['label']=="Artikelnummer")
            {
                $result['options'][$key]['value']=$item->getSku();
                $result['options'][$key]['value']=$item->getSku();
            }
        }
        return $result;
    }
}
