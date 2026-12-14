<?php

namespace Fooman\SurchargePayment\Model;

class SurchargeAdjustedPaymentMethod implements \Magento\Quote\Api\Data\PaymentMethodInterface
{
    /**
     * @var string
     */
    private $title;

    /**
     * @var string
     */
    private $code;

    /**
     * @param array $data
     */
    public function __construct(array $data = [])
    {
        $this->title = $data['title'];
        $this->code = $data['code'];
    }

    /**
     * @inheritdoc
     */
    public function getCode()
    {
        return $this->code;
    }

    /**
     * @inheritdoc
     */
    public function getTitle()
    {
        return $this->title;
    }
}
