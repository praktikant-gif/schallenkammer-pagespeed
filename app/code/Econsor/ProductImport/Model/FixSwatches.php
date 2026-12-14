<?php

namespace Econsor\ProductImport\Model;

use Magento\Framework\App\ResourceConnection;
use Magento\Store\Model\StoreManagerInterface;

class FixSwatches
{
    private $resourceConnection;
    private $storeManager;
    /**
     * @var \Magento\Indexer\Model\IndexerFactory
     */
    protected $_indexerFactory;
    /**
     * @var \Magento\Indexer\Model\Indexer\CollectionFactory
     */
    protected $_indexerCollectionFactory;

    public function __construct(
        ResourceConnection    $resourceConnection,
        StoreManagerInterface $storeManager,
        \Magento\Indexer\Model\IndexerFactory $indexerFactory,
        \Magento\Indexer\Model\Indexer\CollectionFactory $indexerCollectionFactory
    )
    {
        $this->resourceConnection = $resourceConnection;
        $this->storeManager = $storeManager;
        $this->_indexerFactory = $indexerFactory;
        $this->_indexerCollectionFactory = $indexerCollectionFactory;
    }

    public function execute()
    {
        try {
            $connection = $this->resourceConnection->getConnection();
            $connection->beginTransaction();
            $stores = $this->storeManager->getStores();
            $query = $connection->query('SELECT eav_attribute_option_value.option_id, eav_attribute_option_value.value FROM eav_attribute_option_value
                        WHERE eav_attribute_option_value.option_id in
(SELECT option_id FROM eav_attribute_option
                  WHERE attribute_id IN (SELECT DISTINCT eav_attribute.attribute_id FROM eav_attribute_option_swatch
                                                                                                        JOIN eav_attribute_option ON eav_attribute_option_swatch.option_id = eav_attribute_option.option_id
                                                                                                JOIN eav_attribute ON eav_attribute_option.attribute_id = eav_attribute.attribute_id
                                                                  WHERE eav_attribute_option_swatch.type = 0 AND entity_type_id = 4))

                                                          AND eav_attribute_option_value.store_id = 0
AND option_id NOT IN (SELECT option_id FROM eav_attribute_option_swatch WHERE store_id = 0 AND value IS NOT NULL)');
            foreach ($query->fetchAll() as $row) {
                $connection->insertOnDuplicate(
                    'eav_attribute_option_swatch',
                    ['option_id' => $row['option_id'], 'store_id' => 0, 'type' => 0, 'value' => $row['value']]
                );
                echo "OptionId: " . $row['option_id'] . " Value: " . $row['value'] . PHP_EOL;
            }
            $connection->commit();
            $this->reIndexing();
        } catch (\Exception $e) {
            $connection->rollBack();
            echo $e->getMessage() . PHP_EOL;
        }
    }

    public function reIndexing()
    {
        $indexerCollection = $this->_indexerCollectionFactory->create();
        $ids = $indexerCollection->getAllIds();
        foreach ($ids as $id) {
            $idx = $this->_indexerFactory->create()->load($id);
            $idx->reindexAll($id); // this reindexes all
        }
    }
}
