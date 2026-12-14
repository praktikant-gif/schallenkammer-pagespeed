<?php
/**
 * @copyright Copyright (c) 2016 Fooman Limited (http://www.fooman.co.nz)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Fooman\Totals\Model;

use Fooman\Totals\Model\ResourceModel\OrderTotal as ResourceOrderTotal;

class OrderTotal extends \Magento\Framework\Model\AbstractModel implements \Fooman\Totals\Api\Data\OrderTotalInterface
{
    public const KEY_ORDER_ID = 'order_id';
    public const KEY_TYPE_ID     = 'type_id';
    public const KEY_CODE        = 'code';
    public const KEY_AMOUNT      = 'amount';
    public const KEY_BASE_AMOUNT = 'base_amount';
    public const KEY_LABEL       = 'label';
    public const KEY_TAX_AMOUNT      = 'tax_amount';
    public const KEY_BASE_TAX_AMOUNT = 'base_tax_amount';
    public const KEY_TAX_PERCENT = 'tax_percent';
    public const KEY_AMOUNT_INVOICED = 'amount_invoiced';
    public const KEY_BASE_AMOUNT_INVOICED = 'base_amount_invoiced';
    public const KEY_AMOUNT_REFUNDED = 'amount_refunded';
    public const KEY_BASE_AMOUNT_REFUNDED = 'base_amount_refunded';

    //phpcs:ignore PSR2.Methods.MethodDeclaration.Underscore -- Magento Core Use
    protected function _construct()
    {
        $this->_init(ResourceOrderTotal::class);
    }

    /**
     * Get order id
     *
     * @return int|null
     */
    public function getOrderId()
    {
        return $this->getData(self::KEY_ORDER_ID);
    }

    /**
     * Set order id
     *
     * @param int $orderId
     *
     * @return void
     */
    public function setOrderId($orderId)
    {
        $this->setData(self::KEY_ORDER_ID, $orderId);
    }

    /**
     * @return string|null
     */
    public function getTypeId()
    {
        return $this->getData(self::KEY_TYPE_ID);
    }

    /**
     * @param string $typeId
     * @return $this
     */
    public function setTypeId($typeId)
    {
        return $this->setData(self::KEY_TYPE_ID, $typeId);
    }

    /**
     * @return string|null
     */
    public function getCode()
    {
        return $this->getData(self::KEY_CODE);
    }

    /**
     * @param string $code
     * @return void
     */
    public function setCode($code)
    {
        $this->setData(self::KEY_CODE, $code);
    }

    /**
     * @return float
     */
    public function getAmount()
    {
        return $this->getData(self::KEY_AMOUNT);
    }

    /**
     * @param float $amount
     * @return void
     */
    public function setAmount($amount)
    {
        $this->setData(self::KEY_AMOUNT, $amount);
    }

    /**
     * @return float
     */
    public function getBaseAmount()
    {
        return $this->getData(self::KEY_BASE_AMOUNT);
    }

    /**
     * @param float $baseAmount
     * @return void
     */
    public function setBaseAmount($baseAmount)
    {
        $this->setData(self::KEY_BASE_AMOUNT, $baseAmount);
    }

    /**
     * @return string
     */
    public function getLabel()
    {
        return $this->getData(self::KEY_LABEL);
    }

    /**
     * @param string $label
     * @return void
     */
    public function setLabel($label)
    {
        $this->setData(self::KEY_LABEL, $label);
    }

    /*
     * @return float
     */
    public function getTaxAmount()
    {
        return $this->getData(self::KEY_TAX_AMOUNT);
    }

    /**
     * @param float $taxAmount
     * @return void
     */
    public function setTaxAmount($taxAmount)
    {
        $this->setData(self::KEY_TAX_AMOUNT, $taxAmount);
    }

    /**
     * @return float
     */
    public function getBaseTaxAmount()
    {
        return $this->getData(self::KEY_BASE_TAX_AMOUNT);
    }

    /**
     * @param float $baseTaxAmount
     * @return void
     */
    public function setBaseTaxAmount($baseTaxAmount)
    {
        $this->setData(self::KEY_BASE_TAX_AMOUNT, $baseTaxAmount);
    }

    /**
     * Get amount invoiced
     *
     * @return float
     */
    public function getAmountInvoiced()
    {
        return $this->getData(self::KEY_AMOUNT_INVOICED);
    }

    /**
     * Set amount invoiced
     *
     * @param float $amountInvoiced
     * @return void
     */
    public function setAmountInvoiced($amountInvoiced)
    {
        $this->setData(self::KEY_AMOUNT_INVOICED, $amountInvoiced);
    }

    /**
     * Get base amount invoiced
     *
     * @return float
     */
    public function getBaseAmountInvoiced()
    {
        return $this->getData(self::KEY_BASE_AMOUNT_INVOICED);
    }

    /**
     * Set base amount invoiced
     *
     * @param float $baseAmountInvoiced
     * @return void
     */
    public function setBaseAmountInvoiced($baseAmountInvoiced)
    {
        $this->setData(self::KEY_BASE_AMOUNT_INVOICED, $baseAmountInvoiced);
    }

    /**
     * Get amount refunded
     *
     * @return float
     */
    public function getAmountRefunded()
    {
        return $this->getData(self::KEY_AMOUNT_REFUNDED);
    }

    /**
     * Set amount refunded
     *
     * @param float $amountRefunded
     * @return void
     */
    public function setAmountRefunded($amountRefunded)
    {
        $this->setData(self::KEY_AMOUNT_REFUNDED, $amountRefunded);
    }
    
    /**
     * Get base amount refunded
     *
     * @return float
     */
    public function getBaseAmountRefunded()
    {
        return $this->getData(self::KEY_BASE_AMOUNT_REFUNDED);
    }

    /**
     * Set base amount refunded
     *
     * @param float $baseAmountRefunded
     * @return void
     */
    public function setBaseAmountRefunded($baseAmountRefunded)
    {
        $this->setData(self::KEY_BASE_AMOUNT_REFUNDED, $baseAmountRefunded);
    }

    /**
     * Get tax percent
     *
     * @return float
     */
    public function getTaxPercent()
    {
        return $this->getData(self::KEY_TAX_PERCENT);
    }

    /**
     * Set tax percent
     *
     * @param float $taxPercent
     * @return void
     */
    public function setTaxPercent($taxPercent)
    {
        $this->setData(self::KEY_TAX_PERCENT, $taxPercent);
    }
}
