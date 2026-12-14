<?php
namespace Econsor\ProductImport\Block;

use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Indexer\Model\IndexerFactory;
use Magento\Indexer\Model\Indexer\Collection;
use Wyomind\ElasticsearchCore\Console\Command\IndexerReindex;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;


class AdjustCategories
{
    private $productCollectionFactory;
    private $categoryLinkManagement;
    private $_categroyFactory;
    private $indexCollection;
    private $indexFactory;
    private $_categoryCollectionFactory;
    private $wyomindIndexer;

    public function __construct(
        CollectionFactory $productCollectionFactory,
        \Magento\Catalog\Api\CategoryLinkManagementInterface $categoryLinkManagement,
        IndexerFactory $indexFactory,
        Collection $indexCollection,
        \Magento\Catalog\Model\ResourceModel\Category\CollectionFactory $categoryCollectionFactory,
        IndexerReindex $wyomindIndexer
    )
    {
        $this->productCollectionFactory = $productCollectionFactory;
        $this->categoryLinkManagement = $categoryLinkManagement;
        $this->indexCollection = $indexCollection;
        $this->indexFactory = $indexFactory;
        $this->_categoryCollectionFactory = $categoryCollectionFactory;
        $this->wyomindIndexer = $wyomindIndexer;
    }

    public function execute()
    {
        try{
            set_time_limit(0);
            $productCollection = $this->productCollectionFactory->create();
            $productCollection->addFieldToSelect('*')
                ->addAttributeToFilter('type_id', ['neq'=>'simple']);

            $parentIndex = 0;
            $bestsellerId = $this->_categoryCollectionFactory->create()
                ->addAttributeToFilter('name','Bestseller')->getFirstItem()->getId();


            foreach($productCollection as $parentProduct)
            {
                $parentIndex++;
                $parentCategories = $parentProduct->getCategoryIds();
                if (($key = array_search($bestsellerId, $parentCategories)) !== false) {
                    unset($parentCategories[$key]);
                }
                $usedProducts = [];
                $productTypeInstance = $parentProduct->getTypeInstance();
                switch($parentProduct->getTypeId())
                {
                    case 'configurable':
                        $usedProducts = $productTypeInstance->getUsedProducts($parentProduct);
                        break;
                    case 'grouped':
                        $usedProducts = $productTypeInstance->getAssociatedProducts($parentProduct);
                        break;
                    default: continue 2;
                }
                $childIndex = 0;
                if($parentProduct->getSku()=='11450GP')
                {
                    $extraId = $this->_categoryCollectionFactory->create()->addAttributeToFilter('name','Beschreibbare Magnetfolie')->getFirstItem()->getId();
                    $parentCategories[]=$extraId;
                    $this->categoryLinkManagement->assignProductToCategories(
                        $parentProduct->getSku(),
                        $parentCategories
                    );
                }

                foreach($usedProducts as $childProduct)
                {
                    $childIndex++;
                    $this->categoryLinkManagement->assignProductToCategories(
                        $childProduct->getSku(),
                        $parentCategories
                    );

                    if($childProduct->getVisibility()!=3)
                    {
                        $childProduct->setVisibility(3);
                        $childProduct->save();
                    }
                }
                echo $parentIndex.'/'.count($productCollection).PHP_EOL;
            }

            $this->manuallIndexing();
            $this->wyomindReindex();
        }
        catch(\Exception $e)
        {
            echo $e->getMessage();
            file_Put_contents(BP.'/var/log/importObserver.log', $e->getMessage().PHP_EOL, 8);
        }
    }

    public function manuallIndexing()
    {
        $indexes = $this->indexCollection->getAllIds();
        foreach ($indexes as $index){
            $indexFactory = $this->indexFactory->create()->load($index);
            $indexFactory->reindexAll($index);
            $indexFactory->reindexRow($index);

        }
    }

    public function wyomindReindex()
    {
        //$this->wyomindIndexer->execute();
    }
}
