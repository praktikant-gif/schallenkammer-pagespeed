<?php

namespace Econsor\Schallenkammer\Plugin\Wyomind\Helper;

use Wyomind\ElasticsearchLayeredNavigation\Helper\Toolbar;


/**
 * Class ChangeRatesPrice
 */
class ToolbarHelperPlugin
{

    protected $categoryHelper;

    public function __construct
    (
        \Econsor\Schallenkammer\Helper\CategoryHelper $categoryHelper
    )
    {
        $this->categoryHelper = $categoryHelper;
    }

    public function aroundGetCurrentOrder(Toolbar $subject, Callable $proceed, $type)
    {
        if ($subject->request->getParam('order')) {
            $orders = array_keys($subject->getAvailableOrders());
            if (in_array($subject->request->getParam('order'), $orders)) {
                $subject->setCookie('eln_order_' . $type, $subject->request->getParam('order'));
                return $subject->request->getParam('order');
            }
        }
        $currentOrder = "";
        if (isset($_COOKIE['eln_order_' . $type])) {
            $currentOrder = $_COOKIE['eln_order_' . $type];
        }
        if (empty($currentOrder)) {
            if ($type == "search") {
                $currentOrder = "score";
            } else {
                $currentOrder = $subject->configHelper->getCatalogDefaultSortBy();
                // @todo use the config from Magento for the default sort
            }
        }
        if($this->categoryHelper->getCurrentCategory()!==null && $this->categoryHelper->getCurrentCategory()->getName() =='Magnetbänder')
        {
            $currentOrder = 'sku';
        }
        return $currentOrder;
    }
}
