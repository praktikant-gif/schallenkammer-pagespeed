<?php

namespace Econsor\Schallenkammer\Plugin;

class TotalRepositoryPlugin
{
	protected $itemFactory;
	protected $totalItemExtension;
	protected $configurationHelper;
    /**
     * @param \Magento\Authorization\Model\UserContextInterface $userContext
     * @param \Magento\Quote\Api\Data\TotalsItemExtensionFactory $totalItemExtensionFactory
     */
    public function __construct(
        \Magento\Quote\Model\Quote\ItemFactory $itemFactory,
        \Magento\Quote\Api\Data\TotalsItemExtensionFactory $totalItemExtensionFactory,
        \Magento\Catalog\Helper\Product\Configuration $configurationHelper
    ) {
        $this->itemFactory = $itemFactory;
        $this->totalItemExtension = $totalItemExtensionFactory;
        $this->configurationHelper = $configurationHelper;
    }

    /**
     * add sku in total cart items
     *
     * @param  \Magento\Quote\Api\CartTotalRepositoryInterface $subject
     * @param  \Magento\Quote\Api\Data\TotalsInterface $totals
     * @return \Magento\Quote\Api\Data\TotalsInterface $totals
     */
    public function afterGet(
        \Magento\Quote\Api\CartTotalRepositoryInterface $subject,
        \Magento\Quote\Api\Data\TotalsInterface $totals

    ) {
        foreach($totals->getItems() as $item)
        {
            $quoteItem = $this->itemFactory->create()->load($item->getItemId());

//
        //    $extensionAttributes = $item->getExtensionAttributes();
        //    $options = $quoteItem->getOptions();
//
        //    //if ($extensionAttributes === null) {
        //    //    $extensionAttributes = $this->totalItemExtension->create();
        //    //}
////
        //    //$extensionAttributes->setSku($quoteItem->getSku());
        //    //$item->setExtensionAttributes($extensionAttributes);
        }

        return $totals;
    }
}
