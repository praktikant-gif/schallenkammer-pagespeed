<?php


namespace Econsor\ProductImport\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;


class CatalogProductImportBunchSaveAfter implements ObserverInterface
{
    private $adjustCategories;

    public function __construct(
        \Econsor\ProductImport\Block\AdjustCategories $adjustCategories,
        \Econsor\ProductImport\Model\FixImages $fixImages
    )
    {
        $this->adjustCategories = $adjustCategories;
        $this->fixImages = $fixImages;
    }

    public function execute(\Magento\Framework\Event\Observer $observer)
    {
        //$this->adjustCategories->execute();
        $this->fixImages->execute();
    }



}
