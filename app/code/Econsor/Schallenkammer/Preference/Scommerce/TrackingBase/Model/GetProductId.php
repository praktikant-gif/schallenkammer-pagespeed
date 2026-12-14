<?php

namespace Econsor\Schallenkammer\Preference\Scommerce\TrackingBase\Model;

use Scommerce\TrackingBase\Helper\Data;
use Scommerce\TrackingBase\Model\GetProductSkuById;
use Magento\Quote\Model\Quote\Item as QuoteItem;

class GetProductId extends \Scommerce\TrackingBase\Model\GetProductId
{
	protected $_helper;
	
    public function __construct(
        GetProductSkuById $getProductSkuById,
        Data $helper
    )
    {
        parent::__construct($getProductSkuById, $helper);
        $this->_helper = $helper;
    }

    public function getIdsForItem($item)
    {
        file_put_contents(BP . '/var/log/scommerce.log', __METHOD__ . PHP_EOL,8);
        $_realId = $item->getProduct()->getId();
        $id = $this->getAttributeIdValue($item->getProduct()->getId());
        $allSkus = [$id];
        if ($item->getProductType() == 'configurable') {
            $allSkus = [];
            $children = $item instanceof QuoteItem ? $item->getChildren() : $item->getChildrenItems();
            if (is_array($children) && count($children)) {
                $_realId = $children[0]->getProduct()->getId();
                $childId = $this->getAttributeIdValue($_realId);
                $allSkus = array_merge($allSkus, [$childId]);
                if (!$this->_helper->sendParentSKU()) {
                    $id = $childId;
                }
            }
        }
        return [$id, $allSkus, $_realId];
    }
}
