<?php

namespace Econsor\Schallenkammer\Block\Adminhtml\Custom;

class TabEconsor extends \Magento\Backend\Block\Template
{
    // protected $_template = 'catalog/category/tabEconsor.phtml';
    
    public function __construct(
        \Magento\Backend\Block\Template\Context $context,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }
}
?>