<?php
namespace Fooman\Surcharge\Block\Adminhtml\OrderCreate;

class SurchargeTax extends \Magento\Sales\Block\Adminhtml\Order\Create\Totals\DefaultTotals
{
    // phpcs:ignore PSR2.Classes.PropertyDeclaration.Underscore -- Magento 2 core use
    protected $_template = 'Fooman_Surcharge::orderCreate/totals/surcharge-tax.phtml';
}
