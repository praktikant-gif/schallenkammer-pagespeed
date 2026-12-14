<?php
/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */

namespace Wyomind\ElasticsearchCore\Model\Indexer;

use Magento\Catalog\Api\Data\ProductAttributeInterface;
use Magento\Catalog\Model\ResourceModel\Eav\Attribute;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Eav\Api\AttributeRepositoryInterface;
use Magento\Eav\Model\EntityFactory;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\View\Asset\Repository;
use Magento\Framework\View\Design\Theme\FlyweightFactory;
use Magento\Review\Model\ReviewFactory;
use stdClass;
use Wyomind\ElasticsearchCore\Helper\Category;
use Wyomind\ElasticsearchCore\Helper\Config;
use Wyomind\ElasticsearchCore\Model\Formatter\BaseImage;

class Product extends AbstractIndexer
{
    const CLASS_PATH = '\Wyomind\ElasticsearchCore\Model\Indexer\Product';
    const SKU_SUGGESTER = 'sku_suggester';
    const NAME_SUGGESTER = 'name_suggester';
    const PRODUCT_PARENT_IDS = 'parent_ids';
    const PRODUCT_CATEGORIES = 'categories';
    const PRODUCT_PRICES = 'prices';
    const PRODUCT_URL = 'url';
    const PRODUCT_SHORTEST_URL = 'shortest_url';
    const PRODUCT_LONGEST_URL = 'longest_url';
    const PRODUCT_CATEGORIES_PARENT_ID = 'categories_parent_ids';

    /**
     * @var string
     */
    public $type = 'product';

    /**
     * @var string
     */
    public $name = 'Products';

    /**
     * @var string
     */
    public $comment = 'Products main indexer';

    /**
     * @var int
     */
    protected $_productsChunkSize = 500;

    /**
     * @var int
     */
    protected $_attributesChunkSize = 25;

    /**
     * @var string|null
     */
    protected $_excludedCategory = null;

    /**
     * @var array
     */
    protected $_eventExcludedProducts = [];


    /**
     * @var CollectionFactory
     */
    protected $_productCollectionFactory = null;

    /**
     * @var EntityFactory
     */
    protected $_entityFactory = null;

    /**
     * @var ResourceConnection
     */
    protected $_resource = null;

    /**
     * @var ReviewFactory
     */
    protected $_reviewFactory = null;

    /**
     * @var Category
     */
    protected $_categoryHelper = null;

    /**
     * @var Repository
     */
    protected $assetRepo;
    /**
     * @var FlyweightFactory
     */
    protected $themeFactory;
    /**
     * @var BaseImage
     */
    protected $baseImage;
    /**
     * @var AttributeRepositoryInterface
     */
    protected $attributeRepository;
    /**
     * @var SearchCriteriaBuilder
     */
    protected $searchCriteriaBuilder;


    /**
     * Product constructor.
     * @param Context $context
     * @param CollectionFactory $productCollectionFactory
     * @param EntityFactory $entityFactory
     * @param ResourceConnection $resource
     * @param ReviewFactory $reviewFactory
     * @param Category $categoryHelper
     * @param Repository $assetRepo
     * @param FlyweightFactory $themeFactory
     * @param BaseImage $baseImage
     * @param AttributeRepositoryInterface $attributeRepository
     * @param SearchCriteriaBuilder $searchCriteriaBuilder
     * @throws FileSystemException
     */
    public function __construct(
        Context                      $context,
        CollectionFactory            $productCollectionFactory,
        EntityFactory                $entityFactory,
        ResourceConnection           $resource,
        ReviewFactory                $reviewFactory,
        Category                     $categoryHelper,
        Repository                   $assetRepo,
        FlyweightFactory             $themeFactory,
        BaseImage                    $baseImage,
        AttributeRepositoryInterface $attributeRepository,
        SearchCriteriaBuilder        $searchCriteriaBuilder
    ) {
        parent::__construct($context);
        $this->_productCollectionFactory = $productCollectionFactory;
        $this->_entityFactory = $entityFactory;
        $this->_resource = $resource;
        $this->_reviewFactory = $reviewFactory;
        $this->_categoryHelper = $categoryHelper;
        $this->assetRepo = $assetRepo;
        $this->themeFactory = $themeFactory;
        $this->baseImage = $baseImage;
        $this->attributeRepository = $attributeRepository;
        $this->searchCriteriaBuilder = $searchCriteriaBuilder;
    }


    /**
     * {@inheritdoc}
     */
    public function export($storeId, $ids = [])
    {

        $progressBreakLine = " - ";

        $indexingStoreMsg = "store id %1";
        $indexingStoreProductFoundMsg = "$indexingStoreMsg$progressBreakLine%2 products found";
        $indexingStoreProductFoundBetterPerformenceMsg = "Split into %3 chunks for better performance";
        $indexingStoreProductFoundBetterPerformenceProcessingMsg = "$indexingStoreMsg{$progressBreakLine}Processing chunk #%4/%5";

        if (php_sapi_name() != "cli") {
            $progressBreakLine = "<br/>";
            $indexingStoreMsg = "Indexing products for store id: %1";
            $indexingStoreProductFoundMsg = "$indexingStoreMsg$progressBreakLine %2 products found";
            $indexingStoreProductFoundBetterPerformenceMsg = "$indexingStoreProductFoundMsg$progressBreakLine Split into %3 chunks for better performance";
            $indexingStoreProductFoundBetterPerformenceProcessingMsg = "$indexingStoreProductFoundBetterPerformenceMsg$progressBreakLine Processing chunk #%4/%5";
        }


        $this->handleLog('');
        $this->handleLog("<comment>" . __('Indexing products for store id: ') . $storeId . '</comment>');
        //$this->_progressHelper->log(__($indexingStoreMsg, $storeId), true, \Wyomind\Framework\Helper\Progress::PROCESSING, 0);

        $this->eventManager->dispatch('wyomind_elasticsearchcore_product_export_before', ['store_id' => $storeId, 'ids' => $ids]);
        try {
            set_time_limit(0); // export might be a bit slow

            /** @var \Magento\Store\Model\Store $store */
            $store = $this->storeManager->getStore($storeId);

            $categoryNames = $this->_categoryHelper->getCategoriesWithPathNames($storeId);
            $defaultGroupId = \Magento\Customer\Model\Group::NOT_LOGGED_IN_ID;

            $productEntity = $this->_entityFactory->create()->setType(\Magento\Catalog\Model\Product::ENTITY);
            $categoryEntity = $this->_entityFactory->create()->setType(\Magento\Catalog\Model\Category::ENTITY);
            $attributesByTable = $productEntity->loadAllAttributes()->getAttributesByTable();
            $mainTable = $this->_resource->getTableName('catalog_product_entity');
            $connection = $this->_resource->getConnection();
            $connection->query('SET SESSION group_concat_max_len = 10000;');

            $ccpiTable = $this->_resource->getTableName('catalog_category_product');
            if (class_exists('\Magento\Catalog\Model\Indexer\Category\Product\TableMaintainer')
                && $tableMaintainer = $this->objectManager->get('\Magento\Catalog\Model\Indexer\Category\Product\TableMaintainer')) {
                $indexTableName = $tableMaintainer->getMainTable($storeId);
                $ccpiTable = $this->_resource->getTableName($indexTableName);
            }

            $rowId = $this->moduleIsEnabled('Magento_Enterprise') ? 'row_id' : 'entity_id';

            // Export all products of current store
            $select = $connection->select()->from(['e' => $mainTable], 'entity_id');

            if (false === empty($ids)) {
                $cpsl = $this->_resource->getTableName('catalog_product_super_link');
                $parentSelect = $connection->select()->from(['cpsl' => $cpsl], ['parent_id'])->where('product_id in (?)', $ids);
                $query = $connection->query($parentSelect);
                while ($row = $query->fetch()) {
                    $ids[] = $row['parent_id'];
                }
                $ids = array_unique($ids);

                $select->where('e.entity_id IN (?)', $ids);
            }

            // Filter products that are enabled for current store website
            $select->join(
                ['product_website' => $this->_resource->getTableName('catalog_product_website')],
                'product_website.product_id = e.entity_id AND ' . $connection->quoteInto(
                    'product_website.website_id = ?',
                    $store->getWebsiteId()
                ),
                []
            );

            // MAGENTO 2.3

            $sourcesCount = 0;
            $sourceCollection = $this->sourceCollection;
            if ($sourceCollection != null) {
                $sourcesCount = $sourceCollection->getSize();
            }

            // ignore products?
            $attributeCode = "elasticsearchcore_ignore";
            $attributeId = $productEntity->getAttribute($attributeCode)->getId();
            $alias1 = $attributeCode . '_default';
            $select->joinLeft(
                [$alias1 => $this->_resource->getTableName('catalog_product_entity_int')],
                $alias1 . '.attribute_id = ' . $attributeId . ' AND ' . $alias1 . '.' . $rowId . ' = e.' . $rowId . ' AND ' . $alias1 . '.store_id = 0',
                []
            );
            $alias2 = $attributeCode . '_store';
            $valueExpr = $connection->getCheckSql($alias2 . '.value IS NULL', $alias1 . '.value', $alias2 . '.value');
            $select->joinLeft(
                [$alias2 => $this->_resource->getTableName('catalog_product_entity_int')],
                $alias2 . '.attribute_id = ' . $attributeId . ' AND ' . $alias2 . '.' . $rowId . ' = e.' . $rowId . ' AND ' . $alias2 . '.store_id = ' . $store->getId(),
                []
            );
            $select->where("$valueExpr != 1 OR $valueExpr is null");

            // Handle enabled products
            $attributeId = $productEntity->getAttribute('status')->getId();
            if ($attributeId) {
                $select->join(
                    ['status_default' => $this->_resource->getTableName('catalog_product_entity_int')],
                    'status_default.attribute_id = ' . $attributeId . ' AND status_default.store_id = 0 AND status_default.' . $rowId . ' = e.' . $rowId,
                    []
                );
                $select->joinLeft(
                    ['status_store' => $this->_resource->getTableName('catalog_product_entity_int')],
                    'status_store.attribute_id = ' . $attributeId . ' AND status_store.store_id = ' . $storeId . ' AND status_store.' . $rowId . ' = e.' . $rowId,
                    []
                );
                $enabled = \Magento\Catalog\Model\Product\Attribute\Source\Status::STATUS_ENABLED;
                $select->where('IFNULL(status_store.value, status_default.value) = ?', $enabled);
            }


            // Fetch entity ids that match
            $ids = $connection->fetchCol($select);
            $ids = array_unique($ids);

            // Handle N products max at a time
            $allEntityIds = array_chunk($ids, $this->_productsChunkSize);

            $nbChunks = count($allEntityIds);
            $chunkCounter = 1;

            $this->handleLog('<info>' . count($ids) . ' products found</info>');
            //$this->_progressHelper->log(__($indexingStoreProductFoundMsg, $storeId, count($ids)), true, \Wyomind\Framework\Helper\Progress::PROCESSING, 0);

            //$this->handleLog('<info>Split into ' . $nbChunks . ' chunks for better performance</info>');
            $this->progressHelper->log(__($indexingStoreProductFoundBetterPerformenceMsg, $storeId, count($ids), $nbChunks), true, \Wyomind\Framework\Helper\Progress::PROCESSING, 0);

            $indexedAttributes = [];

            $indexableAttributes = $this->getIndexableAttributes($storeId);

            $categoriesPositions = [];

            foreach ($allEntityIds as $i => $entityIds) {
                if (isset($products)) {
                    unset($products);
                }

                $this->progressHelper->log(
                    __($indexingStoreProductFoundBetterPerformenceProcessingMsg, $storeId, count($ids), $nbChunks, $chunkCounter, $nbChunks),
                    true,
                    \Wyomind\Framework\Helper\Progress::PROCESSING,
                    $this->getAdditionalPercent() + (($chunkCounter / $nbChunks) * $this->getStoresRatio()) * 100
                );
                $chunkCounter++;
                //$this->handleLog('' . ($chunkCounter++) . '/' . $nbChunks);

                // Loop through products
                $products = [];
                $attrOptionLabels = [];
                foreach ($attributesByTable as $table => $allAttributes) {
                    $allAttributes = array_chunk($allAttributes, $this->_attributesChunkSize);
                    foreach ($allAttributes as $attributes) {
                        $select = $connection->select()->from(['e' => $mainTable], ['id' => 'entity_id', 'sku', 'type_id', 'created_at']);

                        foreach ($attributes as $attribute) {
                            /** @var \Magento\Catalog\Model\ResourceModel\Eav\Attribute $attribute */
                            if (!$this->attributeHelper->isAttributeIndexable($attribute) && !array_key_exists($attribute->getAttributeCode(), $indexableAttributes) && $attribute->getAttributeCode() != "product_weight") {
                                continue;
                            }
//                            if (!$this->attributeHelper->isAttributeIndexable($attribute) && $attribute->getAttributeCode() != "product_weight") {
//                                continue;
//                            }


                            $attributeId = $attribute->getAttributeId();
                            $attributeCode = $attribute->getAttributeCode();

                            if (!in_array($attributeCode, $indexedAttributes)) {
                                $indexedAttributes[] = $attributeCode;
                            }

                            if (!isset($attrOptionLabels[$attributeCode]) && $this->attributeHelper->isAttributeUsingOptions($attribute)) {
                                $options = $attribute->setStoreId($storeId)->getSource()->getAllOptions();
                                foreach ($options as $option) {
                                    if (!$option['value']) {
                                        continue;
                                    }
                                    $attrOptionLabels[$attributeCode][$option['value']] = $option['label'];
                                }
                            }

                            $alias1 = $attributeCode . '_default';
                            $select->joinLeft(
                                [$alias1 => $this->_resource->getTableName($table)],
                                $alias1 . '.attribute_id = ' . $attributeId . ' AND ' . $alias1 . '.' . $rowId . ' = e.' . $rowId . ' AND ' . $alias1 . '.store_id = 0',
                                []
                            );
                            $alias2 = $attributeCode . '_store';
                            $valueExpr = $connection->getCheckSql($alias2 . '.value IS NULL', $alias1 . '.value', $alias2 . '.value');
                            $select->joinLeft(
                                [$alias2 => $this->_resource->getTableName($table)],
                                $alias2 . '.attribute_id = ' . $attributeId . ' AND ' . $alias2 . '.' . $rowId . ' = e.' . $rowId . ' AND ' . $alias2 . '.store_id = ' . $store->getId(),
                                [$attributeCode => $valueExpr]
                            );
                        }

                        $select->where('e.entity_id IN (?)', $entityIds);


                        $query = $connection->query($select);
                        while ($row = $query->fetch()) {
                            $row = array_filter($row);
                            $row = array_filter($row, 'strlen');
                            $row['id'] = (int)$row['id'];
                            $productId = $row['id'];
                            if (!isset($products[$productId])) {
                                $products[$productId] = [];
                            }
                            foreach ($row as $code => &$value) {
                                if ($code == 'image') {
                                    $attributeData = clone $attributesByTable[$table][$code];
                                    $attributeData->setFrontendInput('media_base_image');
                                    $valueBase = $this->attributeHelper->formatAttributeValue($attributeData, $value, $store);
                                    $row['base_' . $code] = $valueBase;
                                    $attributeData->setFrontendInput('media_image');
                                }
                                if (isset($attributesByTable[$table][$code])) {
                                    $value = $this->attributeHelper->formatAttributeValue($attributesByTable[$table][$code], $value, $store);
                                }
                                if (isset($attrOptionLabels[$code])) {
                                    // liste d'ids d'options ?
                                    $matches = [];
                                    $re = "/([0-9]+), ?/";
                                    preg_match_all($re, $value, $matches);
                                    if (!empty($matches[1])) {
                                        $row[$code . '_ids'] = explode(',', $value);
                                        $value = explode(',', $value);
                                    } else {
                                        $matches = [];
                                        $re = "/([0-9]+)?/";
                                        preg_match_all($re, $value, $matches);
                                        if (!empty($matches[1])) {
                                            $row[$code . '_ids'] = $value;
                                            $value = explode(',', $value);
                                        }
                                    }
                                    if (is_array($value)) {
                                        $label = [];
                                        foreach ($value as $val) {
                                            if (isset($attrOptionLabels[$code][$val])) {
                                                $label[] = $attrOptionLabels[$code][$val];
                                            }
                                        }
                                        if (!empty($label)) {
                                            $row[$code] = $label;
                                        }
                                    } elseif (isset($attrOptionLabels[$code][$value])) {
                                        $row[$code] = $attrOptionLabels[$code][$value];
                                    }
                                }
                                if ($code == 'sku') {
                                    $row[$code] = mb_strtolower($row[$code]);
                                    $row[self::SKU_SUGGESTER] = mb_strtolower($row[$code]);
                                }
                                if ($code == 'name') {
                                    $row[self::NAME_SUGGESTER] = mb_strtolower($row[$code]);

                                    $name = mb_strtolower($row[$code]);


                                    $finalName = [];
                                    $finalName[] = $name;
                                    $nameExploded = preg_split("/( |-)/", $name);
                                    $count = count($nameExploded);
                                    for ($i = 0; $i < $count; $i++) {
                                        if ($i < count($nameExploded) - 1) {
                                            $terms = [$nameExploded[$i], $nameExploded[$i + 1]];
                                            if (strlen($terms[1]) == 1 && is_numeric($terms[1]) && strlen(implode('', $terms)) <= 5) {
                                                $tmpName = implode('', $terms);
                                                if (strpos($name, $tmpName) === false) {
                                                    $finalName[] = $tmpName;
                                                }
                                                $tmpName = implode('-', $terms);
                                                if (strpos($name, $tmpName) === false) {
                                                    $finalName[] = $tmpName;
                                                }
                                            }
                                        }
                                        if (strlen($nameExploded[$i]) > 1 && strlen($nameExploded[$i]) <= 5 && is_numeric(substr($nameExploded[$i], -1))) {
                                            $tmpName = substr($nameExploded[$i], 0, -1) . "-" . substr($nameExploded[$i], -1);
                                            if (strpos($name, $tmpName) === false) {
                                                $finalName[] = $tmpName;
                                            }
                                        }
                                    }
                                    $row['search_in_name'] = implode(' ', $finalName);
                                }
                                if ($code == 'created_at') {
                                    $row[$code] = strtotime($row[$code]);
                                }
                            }
                            unset($value);

                            $products[$productId] = array_merge($products[$productId], $row);
                        }
                    }
                }


                $categoryStatus = $categoryEntity->getAttribute("is_active")->getId();

                // categories columns
                $columns = [
                    'product_id' => 'product_id',
                    'category_ids' => new \Zend_Db_Expr(
                        "TRIM(
                            BOTH ',' FROM CONCAT(
                            TRIM(BOTH ',' FROM GROUP_CONCAT(IF(" . $ccpiTable . ".position = 1, category_id, '') SEPARATOR ',')),
                             ',',
                             TRIM(BOTH ',' FROM GROUP_CONCAT(IF(" . $ccpiTable . ".position >= 0, category_id, '') SEPARATOR ','))
                            )
                        )"
                    )

                ];

                // Add parent products in order to retrieve products that have associated products
                if ($this->moduleIsEnabled('Magento_Enterprise')) {
                    $select = $connection->select()
                        ->from($this->_resource->getTableName('catalog_product_relation'), ['child_id'])
                        ->joinLeft(
                            ['cpe' => $this->_resource->getTableName('catalog_product_entity')],
                            'cpe.row_id = parent_id',
                            ['parent_id' => 'cpe.entity_id']
                        )
                        ->where('child_id IN (?)', $entityIds);
                } else {
                    $select = $connection->select()
                        ->from($this->_resource->getTableName('catalog_product_relation'), ['parent_id', 'child_id'])
                        ->where('child_id IN (?)', $entityIds);

                    // add grouped products child to the request
                    // disabled because to many false positive error when searching products

//                    $select1 = clone $select;
//                    $select2 = clone $select;
//                    $select2->reset()
//                        ->from($this->_resource->getTableName('catalog_product_link'), ['parent_id' => 'product_id', 'child_id'=>'linked_product_id'])
//                        ->where('linked_product_id IN (?)', $entityIds);
//                    $select->reset()->union([$select1,$select2], \Zend_Db_Select::SQL_UNION_ALL);
                }

                $query = $connection->query($select);

                while ($row = $query->fetch()) {
                    $productId = $row['child_id'];
                    if (!isset($products[$productId][self::PRODUCT_PARENT_IDS])) {
                        $products[$productId][self::PRODUCT_PARENT_IDS] = [];
                    }
                    $products[$productId][self::PRODUCT_PARENT_IDS][] = (int)$row['parent_id'];

                    // retrieve parent categories
                    $parentId = $row['parent_id'];
                    $selectParent = $connection->select()
                        ->from($ccpiTable, $columns)
                        ->joinLeft(
                            ['cce' => $this->_resource->getTableName('catalog_category_entity')],
                            'cce.' . $rowId . ' = category_id',
                            []
                        )->joinLeft(
                            ['ccei' => $this->_resource->getTableName('catalog_category_entity_int')],
                            'cce.' . $rowId . ' = ccei.' . $rowId . '',
                            []
                        )
                        ->where('ccei.attribute_id = ' . $categoryStatus . ' && ccei.value > 0')
                        ->where('product_id IN (?)', $parentId)
                        ->where('category_id > 1'); // ignore global root category
                    // fix for Amasty Shopby !
                    if (!$this->moduleIsEnabled('Amasty_Shopby') && !$this->moduleIsEnabled('Amasty_ShopbyBrand')) {
                        $selectParent->where('category_id != ?', $store->getRootCategoryId()); // ignore store root category
                    }

                    $selectParent->group('product_id');

                    $queryParent = $connection->query($selectParent);
                    $rowParent = $queryParent->fetch();
                    if ($rowParent != null) {
                        $products[$productId][self::PRODUCT_CATEGORIES_PARENT_ID] = array_values(array_unique(array_filter(explode(',', $rowParent['category_ids']))));
                    }
                }

                // Add categories
                $columns = [
                    'product_id' => $ccpiTable . '.product_id',
                    'category_ids' => new \Zend_Db_Expr(
                        "TRIM(
                            BOTH ',' FROM CONCAT(
                            TRIM(BOTH ',' FROM GROUP_CONCAT(IF(" . $ccpiTable . ".position = 1, category_id, '') SEPARATOR ',')),
                             ',',
                             TRIM(BOTH ',' FROM GROUP_CONCAT(IF(" . $ccpiTable . ".position >= 0, category_id, '') SEPARATOR ','))
                            )
                        )"
                    )

                ];
                $columns['cat_pos'] = new \Zend_Db_Expr(
                    "TRIM(
                            BOTH ',' FROM CONCAT(
                            TRIM(BOTH ',' FROM GROUP_CONCAT(IF(" . $ccpiTable . ".position = 1, " . $ccpiTable . ".position, '') SEPARATOR ',')),
                             ',',
                             TRIM(BOTH ',' FROM GROUP_CONCAT(IF(" . $ccpiTable . ".position >= 0, " . $ccpiTable . ".position, '') SEPARATOR ','))
                            )
                        )"
                );
                $select = $connection->select()
                    ->from($ccpiTable, $columns)
                    ->joinLeft(
                        ['cce' => $this->_resource->getTableName('catalog_category_entity')],
                        'cce.' . $rowId . ' = category_id',
                        []
                    )->joinLeft(
                        ['ccei' => $this->_resource->getTableName('catalog_category_entity_int')],
                        'cce.' . $rowId . ' = ccei.' . $rowId . '',
                        []
                    )
                    ->where('ccei.attribute_id = ' . $categoryStatus . ' && ccei.value > 0')
                    ->where('product_id IN (?)', $entityIds)
                    ->where('category_id > 1'); // ignore global root category

                // fix for Amasty Shopby !
                if (!$this->moduleIsEnabled('Amasty_Shopby') && !$this->moduleIsEnabled('Amasty_ShopbyBrand')) {
                    $select->where('category_id != ?', $store->getRootCategoryId()); // ignore store root category
                }

                $select->group('product_id');

                $query = $connection->query($select);
                while ($row = $query->fetch()) {
                    $categoryIds = explode(',', $row['category_ids']);
                    $catPos = explode(',', $row['cat_pos']);

                    if (empty($categoryIds)) {
                        continue;
                    }
                    $productId = $row['product_id'];
                    if (!isset($products[$productId][self::PRODUCT_CATEGORIES])) {
                        $products[$productId][self::PRODUCT_CATEGORIES] = [];
                        $products[$productId][self::PRODUCT_CATEGORIES . '_ids'] = [];
                    }

                    $counter = 0;
                    foreach ($categoryIds as $categoryId) {
                        if (!empty($this->_eventExcludedProducts)) {
                            if (in_array($productId, $this->_eventExcludedProducts) && $this->_excludedCategory === $categoryId) {
                                continue;
                            }
                        }

                        /** @var \Magento\Catalog\Model\Category $category */
                        $category = $categoryNames->getItemById($categoryId);
                        if ($category) {
                            $category->setStoreId($storeId);
                            $catName = $this->_categoryHelper->getCategoryPathName($category);
                            if ($catName != '') {
                                $products[$productId][self::PRODUCT_CATEGORIES][] = $catName;
                            }
                            $products[$productId][self::PRODUCT_CATEGORIES . '_ids'][] = $categoryId;
//                            $products[$productId]["cat_pos_" . $categoryId] = $catPos[$counter];
                            $products[$productId]["categories_position"][$categoryId] = (int)$catPos[$counter];
                            $categoriesPositions[] = $categoryId;
                        }
                        $counter++;
                    }
                    $products[$productId][self::PRODUCT_CATEGORIES] = array_values(array_unique($products[$productId][self::PRODUCT_CATEGORIES]));
                    $products[$productId][self::PRODUCT_CATEGORIES . '_ids'] = array_values(array_unique($products[$productId][self::PRODUCT_CATEGORIES . '_ids']));
                }

                // Add prices
                $least = $connection->getLeastSql(['prices.min_price', 'prices.tier_price']);
                $minimalExpr = $connection->getCheckSql('prices.tier_price IS NOT NULL', $least, 'prices.min_price');
                $cols = ['customer_group_id', 'entity_id', 'price', 'final_price', 'minimal_price' => $minimalExpr, 'min_price', 'max_price', 'tier_price'];
                $select = $connection->select()
                    ->from(['prices' => $this->_resource->getTableName('catalog_product_index_price')], $cols)
                    ->where('prices.entity_id IN (?)', $entityIds)
                    ->where('prices.website_id = ?', $store->getWebsiteId());
                $select->joinLeft(
                    ['price_rule' => $this->_resource->getTableName('catalogrule_product_price')],
                    'price_rule.product_id = prices.entity_id AND '
                    . $connection->quoteInto('price_rule.website_id = ?', $store->getWebsiteId()) . ' AND '
                    . 'price_rule.customer_group_id = prices.customer_group_id',
                    ['rule_price', 'latest_start_date', 'earliest_end_date']
                );
                $select->group(["entity_id", "customer_group_id"]);

                $query = $connection->query($select);


                $entityId = $this->moduleIsEnabled('Magento_Enterprise') ? 'max(row_id)' : 'entity_id';

                while ($row = $query->fetch()) {
                    $productId = $row['entity_id'];
                    unset($row['entity_id']);

                    // Format prices as floats
                    array_walk($row, [$this, 'convertPrice']);

                    $customerGroupId = $row['customer_group_id'];

                    // needed because the best price for configurable product is computed dynamically (!?)
                    try {
                        if (isset($products[$productId]['type_id']) && $products[$productId]['type_id'] == "configurable") {
                            if ($row['price'] == 0 && $row['min_price'] != 0) {
                                $row['price'] = $row['min_price'];
                            }

                            if ($row['final_price'] == 0) {
                                $subSelect = $connection->select()
                                    ->from(['prices' => $this->_resource->getTableName('catalog_product_index_price')], ["price", "tier_price", "min_price" => "min(min_price)", "max_price" => "max(max_price)", "final_price" => "min(final_price)"])
                                    ->where("entity_id in (select product_id
                                      from   " . $this->_resource->getTableName('catalog_product_super_link') . "
                                      where  parent_id = (select " . $entityId . " from " . $this->_resource->getTableName('catalog_product_entity') . " where entity_id = " . $productId . "))")
                                    ->where('prices.customer_group_id = ?', $customerGroupId)
                                    ->where('prices.website_id = ?', $store->getWebsiteId());
//                                $subSelect->joinLeft(
//                                    ['cpetp' => $this->_resource->getTableName('catalog_product_entity_tier_price')],
//                                    'cpetp.entity_id = prices.entity_id AND '
//                                    . 'cpetp.website_id = prices.website_id AND '
//                                    . 'cpetp.customer_group_id = prices.customer_group_id',
//                                    ['tier_price']
//                                );
                                $subQuery = $connection->query($subSelect);
                                $subRow = $subQuery->fetch();
                                if ($subRow) {
                                    $row = $subRow;
                                }
                            }
                            if ($row['final_price'] == 0 && $row['min_price'] != 0) {
                                $row['final_price'] = $row['min_price'];
                            }

                            // children products prices
                            $childrenSelect = $connection->select()
                                ->from(['prices' => $this->_resource->getTableName('catalog_product_index_price')], $cols)
                                ->where('prices.entity_id IN (select product_id
                                      from   ' . $this->_resource->getTableName('catalog_product_super_link') . '
                                      where  parent_id = (select ' . $entityId . " from " . $this->_resource->getTableName('catalog_product_entity') . ' where entity_id = ' . $productId . '))')
                                ->where('prices.website_id = ?', $store->getWebsiteId());
                            $childrenSelect->joinLeft(
                                ['price_rule' => $this->_resource->getTableName('catalogrule_product_price')],
                                'price_rule.product_id = prices.entity_id AND '
                                . $connection->quoteInto('price_rule.website_id = ?', $store->getWebsiteId()) . ' AND '
                                . 'price_rule.customer_group_id = prices.customer_group_id',
                                ['rule_price', 'latest_start_date', 'earliest_end_date']
                            );
                            $select->group(["entity_id", "customer_group_id"]);
                            $childrenQuery = $connection->query($childrenSelect);

                            $prices = [];
                            while ($childrenRow = $childrenQuery->fetch()) {
                                $childCustomerGroupId = $childrenRow['customer_group_id'];
                                $childId = $childrenRow['entity_id'];
                                unset($childrenRow['entity_id']);
                                unset($childrenRow['customer_group_id']);
                                unset($childrenRow['minimal_price']);
                                unset($childrenRow['min_price']);
                                unset($childrenRow['max_price']);
                                if (!$childrenRow['rule_price']) {
                                    unset($childrenRow['latest_start_date']);
                                    unset($childrenRow['earliest_end_date']);
                                    unset($childrenRow['rule_price']);
                                }
                                unset($childrenRow['tier_price']);

                                if (isset($products[$childId])) {
                                    $childrenRow['special_price'] = $products[$childId]['special_price'] ?? null;
                                    $childrenRow['special_from_date'] = $products[$childId]['special_from_date'] ?? null;
                                    $childrenRow['special_to_date'] = $products[$childId]['special_to_date'] ?? null;
                                }

                                $prices['_' . $childCustomerGroupId][$childId] = $childrenRow;
                                $products[$productId]['options_prices'] = json_encode($prices);
                            }
                        }

                        if (isset($products[$productId]['type_id']) && $products[$productId]['type_id'] == 'bundle') {
                            $products[$productId]['price'] = $row['min_price'];
                            $row['price'] = $row['min_price'];
                            $row['final_price'] = $row['min_price'];
                        }
                    } catch (\Exception $e) {
                        // to avoid to stop the export if a configurable product don't have child
                    }

                    unset($row['customer_group_id']);

                    if ($row['final_price'] != $row['price']) {
                        $row['percent_off'] = 100 - round($row['final_price'] * 100 / (!empty((float)$row['price']) ? $row['price'] : 1));
                    }

                    foreach ($row as $index => $price) {
                        if ($price !== null && $index != 'latest_start_date' && $index != 'earliest_end_date') {
                            $row[$index] = (float)$price;
                        }
                    }

                    $products[$productId][self::PRODUCT_PRICES . "_" . $customerGroupId] = $row;
                }


                // Add product URL
                $select = $connection->select()
                    ->from($this->_resource->getTableName('url_rewrite'), [
                        'product_id' => 'entity_id',
                        'request_path' => 'group_concat(request_path)',
                        'metadata' => 'group_concat(IFNULL(metadata, ""))'
                    ])
                    ->where('store_id = ?', $storeId)
                    ->where('entity_type = ?', \Magento\UrlRewrite\Controller\Adminhtml\Url\Rewrite::ENTITY_TYPE_PRODUCT)
                    ->where('redirect_type = 0')
                    ->where('entity_id IN (?)', $entityIds)
                    ->group('entity_id');

                $query = $connection->query($select);
                $baseUrl = $store->getBaseUrl(\Magento\Framework\UrlInterface::URL_TYPE_LINK, $store->isFrontUrlSecure());
                $baseUrl = str_replace(['/magento/', '/n98-magerun2/'], ['/', '/'], $baseUrl);

                while ($row = $query->fetch()) {
                    $productId = $row['product_id'];
                    $metadatas = explode(',', $row['metadata']);
                    $requestPaths = explode(',', $row['request_path']);
                    $nbPaths = count($requestPaths);
                    $catUrls = [];
                    for ($i = 0; $i < $nbPaths; $i++) {
                        if (!isset($metadatas[$i]) || $metadatas[$i] == '') {
                            $products[$productId][self::PRODUCT_URL] = $baseUrl . $requestPaths[$i];
                            unset($requestPaths[$i]);
                        } else {
                            $json = json_decode($metadatas[$i], true);
                            if (isset($json['category_id'])) {
                                $catUrls[$json['category_id']] = $baseUrl . $requestPaths[$i];
                            }
                        }
                    }
                    $products[$productId]['cat_url'] = json_encode($catUrls);

                    usort($requestPaths, [$this, 'compareRequestPaths']);
                    if (count($requestPaths) > 0) {
                        $products[$productId][self::PRODUCT_SHORTEST_URL] = $baseUrl . $requestPaths[0];
                        $products[$productId][self::PRODUCT_LONGEST_URL] = $baseUrl . array_pop($requestPaths);
                    }
                }

                /** @var \Wyomind\ElasticsearchCore\Model\Product\Type\Configurable $configurable */
                $configurable = $this->objectManager->create('\Wyomind\ElasticsearchCore\Model\Product\Type\Configurable');


                foreach ($products as $productId => $data) {
                    // bundle
                    if (isset($data['type_id']) && $data['type_id'] == "bundle") {
                        $product = $this->objectManager->create('\Magento\Catalog\Model\Product')->load($productId);
                        $product->setStoreId($storeId);
                        $childrenIds = $product->getTypeInstance()->getChildrenIds($productId);
                        $children = [];
                        foreach ($childrenIds as $childrenGroup) {
                            $children = array_merge($children, array_map(function ($childId) {
                                return $this->objectManager->create('\Magento\Catalog\Model\Product')->load($childId);
                            }, $childrenGroup));
                        }
                        foreach ($indexedAttributes as $field) {
                            if (!in_array($field, ['elasticsearchcore_ignore', 'tax_class_id', 'image', 'visibility', 'name', 'description']) && !isset($data[$field . '_ids'])) {
                                $values = [];
                                foreach ($children as $child) {
                                    try {
                                        $val = $child->getData($field);
                                        if ($val != null) {
                                            if (!is_array($val)) {
                                                $val = explode(',', $val);
                                            }
                                            foreach ($val as $v) {
                                                if (is_numeric($v) && $v != null) {
                                                    $values[] = $v;
                                                }
                                            }
                                        }
                                    } catch (\Exception $e) {
                                    }
                                }
                                if (!empty($values)) {
                                    $products[$productId][$field . '_ids'] = array_values(array_unique($values));
                                }
                            }
                        }
                    }

                    // configurable children options
                    if (isset($data['type_id']) && $data['type_id'] == 'configurable') {
                        $product = $this->objectManager->create('\Magento\Catalog\Model\Product')->load($productId);
                        $product->setStoreId($storeId);

                        $this->storeManager->setCurrentStore($store);

                        /** @var \Wyomind\ElasticsearchCore\Block\Product\Renderer\Configurable $renderer */
                        $renderer = $this->objectManager->create('\Wyomind\ElasticsearchCore\Block\Product\Renderer\Configurable');
                        $renderer->setProduct($product);

                        $productConfig = $renderer->getConfig();

                        $products[$productId]['configurable_index'] = json_encode($productConfig['index']);
                        $products[$productId]['configurable_images'] = json_encode($productConfig['images']);

                        $coll = $configurable->getSalableProducts($product);
                        $usedProducts = array_values($coll->getItems());
                        $usedAttributes = $configurable->getUsedProductAttributes($product);

                        if ($usedAttributes != null) {
                            foreach ($usedAttributes as $attribute) {
                                if (!$this->attributeHelper->isAttributeIndexable($attribute) && !array_key_exists($attribute->getAttributeCode(), $indexableAttributes) && $attribute->getAttributeCode() != "product_weight") {
                                    continue;
                                }
//                                $values = [];
                                $code = $attribute->getAttributeCode();
//                                foreach ($usedProducts as $uP) {
//                                    $values[] = $uP->getData($code);
//                                }
//                                if (!empty($values)) {
//                                    $products[$productId][$code . '_ids'] = array_values(array_unique($values));
                                $products[$productId]['configurable_options'][] = $code;
//                                }
                            }
                        }

                        foreach ($attributesByTable as $table => $allAttributes) {
                            $allAttributes = array_chunk($allAttributes, $this->_attributesChunkSize);

                            /** @var \Magento\Catalog\Model\ResourceModel\Eav\Attribute $attribute */
                            foreach ($allAttributes as $attributes) {
                                $select = $connection->select()->from(['e' => $mainTable], [
                                    'parent' => new \Zend_Db_Expr('1'),
                                    'skus' => new \Zend_Db_Expr('GROUP_CONCAT(DISTINCT(sku))')
                                ]);
                                $attributesCount = 0;
                                foreach ($attributes as $attribute) {
                                    $attributeCode = $attribute->getAttributeCode();
                                    $attributeId = $attribute->getAttributeId();
                                    if (isset($products[$productId][$attributeCode]) && $products[$productId][$attributeCode] != null
                                        || isset($products[$productId][$attributeCode . "_ids"]) && isset($products[$productId][$attributeCode . "_ids"]) != null
                                        || (!$this->attributeHelper->isAttributeIndexable($attribute) && !array_key_exists($attribute->getAttributeCode(), $indexableAttributes))
                                        || $attribute->getAttributeCode() == "product_weight"
                                        || strpos($attribute->getAttributeCode(), 'price') !== false
                                    ) {
                                        continue;
                                    }
                                    $attributesCount++;

                                    $alias1 = $attributeCode . '_default';
                                    $alias2 = $attributeCode . '_store';


                                    $valueExpr = $connection->getCheckSql($alias2 . '_value.value IS NULL', $alias1 . '_value.value', $alias2 . '_value.value');

                                    $select->joinLeft(
                                        [$alias1 => $this->_resource->getTableName($table)],
                                        $alias1 . '.attribute_id = ' . $attributeId . ' AND ' . $alias1 . '.' . $rowId . ' = e.' . $rowId . ' AND ' . $alias1 . '.store_id = 0',
                                        [
                                            $attributeCode => "GROUP_CONCAT(DISTINCT(" . $alias1 . '.value' . "))",
                                            $attributeCode . '_type' => new \Zend_Db_Expr("'" . $attribute->getFrontendInput() . "'"),
                                            $attributeCode . "_value" => "GROUP_CONCAT(DISTINCT(" . $valueExpr . "))"
                                        ]
                                    );

                                    $select->joinLeft(
                                        [$alias1 . "_value" => $this->_resource->getTableName("eav_attribute_option_value")],
                                        $alias1 . "_value" . '.option_id = ' . $alias1 . '.value AND ' . $alias1 . '_value.store_id = 0',
                                        []
                                    );
                                    $select->joinLeft(
                                        [$alias2 . "_value" => $this->_resource->getTableName("eav_attribute_option_value")],
                                        $alias2 . "_value" . '.option_id = ' . $alias1 . '.value AND ' . $alias2 . '_value.store_id = ' . $storeId,
                                        []
                                    );
                                }
                                if (!$attributesCount) {
                                    continue;
                                }
                                $childrenId = [];
                                foreach ($usedProducts as $uP) {
                                    $childrenId[] = $uP->getId();
                                }

                                $select->where('e.entity_id IN (?)', $childrenId);
                                $select->group('parent');
                                $query = $connection->query($select);
                                $row = $query->fetch();
                                if ($row) {
                                    foreach ($row as $key => $values) {
                                        if ($values === null) {
                                            continue;
                                        }
                                        if ($key == "skus") {
                                            $products[$productId]["children_skus"] = explode(',', $values);
                                            $products[$productId]["children_skus"] = implode(' ', $products[$productId]["children_skus"]);
                                        } elseif ($key != 'parent' && substr($key, -5) !== "_type" && substr($key, -6) !== "_value") {
                                            if (in_array($row[$key . '_type'], ["select", "multiselect"])) {
                                                $products[$productId][$key . "_ids"] = explode(',', $values);
                                            } elseif (is_numeric($values)) {
                                                $products[$productId][$key . "_ids"] = $values;
                                            }
                                        } elseif (substr($key, -6) === "_value" && $key != 'quantity_and_stock_status_value') {
                                            $products[$productId][str_replace('_value', '', $key)] = explode(',', $values);
                                        }
                                    }
                                }
                            }
                        }
                    }
                }


                // MAGENTO 2.3
                if ($this->stockResolver !== null && $sourcesCount > 1) { // _stockResolver only := null when using Magento 2.3

                    $websiteCode = $this->storeManager->getWebsite($store->getWebsiteId())->getCode();

                    $stock = $this->stockResolver->execute(\Magento\InventorySalesApi\Api\Data\SalesChannelInterface::TYPE_WEBSITE, $websiteCode);

                    $stockId = (int)$stock->getStockId();

                    $reservationsIndexTableName = $connection->getTableName('reservations_temp_for_stock_' . $stockId);
                    if (version_compare($this->framework->getMagentoVersion(), "2.4.4", ">=") && !$connection->isTableExists($reservationsIndexTableName)) {
                        $this->reservationsIndexTable->createTable($stockId);
                        $this->prepareReservationsIndexData->execute($stockId);
                    }


                    $subSelect = $this->selectBuilder->execute($stockId);

                    $select = $connection->select()->from(['e' => $mainTable], 'entity_id');
                    $select->columns(['is_salable' => 'stock_index.is_salable', 'qty' => 'stock_index.quantity', 'type_id' => 'e.type_id']);
                    $select->joinLeft(
                        ['stock_index' => $subSelect],
                        'e.sku = stock_index.sku',
                        []
                    );
                    //$select->where('stock_index.' . \Magento\InventoryIndexer\Indexer\IndexStructure::IS_SALABLE . ' = ?', 1);
                    $select->where('e.entity_id IN (?)', $entityIds);

                    $query = $connection->query($select);
                    while ($row = $query->fetch()) {
                        $productId = $row['entity_id'];
                        $products[$productId]['quantity_and_stock_status_ids'] =
                            $row[\Magento\InventoryIndexer\Indexer\IndexStructure::IS_SALABLE] == 1 ||
                            in_array($row['type_id'], ["configurable", "bundle", "grouped"]) ? "1" : "0";//true : false;
                        $products[$productId]['qty'] = $row['qty'];
                        $products[$productId]['is_salable'] = $row[\Magento\InventoryIndexer\Indexer\IndexStructure::IS_SALABLE] ?? 1;
                    }

                    // getting saleability for each children
                    $select = $connection->select()->from(['e' => $mainTable], []);
                    $select->columns(['options_salable' => new \Zend_Db_Expr("concat('{',GROUP_CONCAT('\"',cpsl.product_id,'\":\"', stock_index.is_salable,'\"'),'}')")]);
                    $select->columns(['is_salable' => new \Zend_Db_Expr("sum(stock_index.is_salable)")]);
                    $select->joinLeft(
                        ['stock_index' => $subSelect],
                        'e.sku = stock_index.sku',
                        []
                    );
                    $select->joinInner(["cpsl" => $this->_resource->getTableName('catalog_product_super_link')], "parent_id in (" . implode(',', $entityIds) . ")", ["parent_id"]);
                    $select->where("e.entity_id = cpsl.product_id");
                    $select->group("parent_id");
                    $query = $connection->query($select);
                    while ($row = $query->fetch()) {
                        $productId = $row['parent_id'];
                        $products[$productId]['options_salable'] = $row['options_salable'];
                        $products[$productId]['is_salable'] = $row['is_salable'] > 0 ? 1 : 0;
                    }
                } else {
                    $manageStock = $this->configHelper->isManageStock($store);
                    $condArr = [
                        'stock.use_config_manage_stock=0 AND stock.manage_stock=1 AND stock.is_in_stock=1',
                        'stock.use_config_manage_stock=0 AND stock.manage_stock=0',
                    ];
                    if ($manageStock) {
                        $condArr[] = 'stock.use_config_manage_stock=1 AND stock.is_in_stock=1';
                    } else {
                        $condArr[] = 'stock.use_config_manage_stock=1';
                    }
                    $cond = '((' . implode(') OR (', $condArr) . '))';
                    $select = $connection->select()->from(['e' => $mainTable], 'entity_id');
                    $select->columns(['stock' => $cond, 'qty' => 'stock.qty']);
                    $select->join(
                        ['product_website' => $this->_resource->getTableName('catalog_product_website')],
                        'product_website.product_id = e.entity_id AND ' . $connection->quoteInto('product_website.website_id = ?', $store->getWebsiteId()),
                        []
                    );
                    $select->join(
                        ['stock' => $this->_resource->getTableName('cataloginventory_stock_item')],
                        '(stock.product_id = e.entity_id)',
                        []
                    );
                    $select->where('entity_id IN (?)', $entityIds);
                    $query = $connection->query($select);

                    while ($row = $query->fetch()) {
                        $productId = $row['entity_id'];
                        $products[$productId]['quantity_and_stock_status_ids'] = $row['stock'] == 1 ? "1" : "0";//true : false;
                        $products[$productId]['qty'] = $row['qty'];

                        if ($products[$productId]['type_id'] == 'configurable' && $products[$productId]['quantity_and_stock_status_ids'] == "1"/*true*/) {
                            $subSelect = $connection->select()
                                ->from(['stock' => $this->_resource->getTableName('cataloginventory_stock_item')], ["children_in_stock" => "sum(stock.is_in_stock)"])
                                ->where("product_id in (select product_id
                                          from   " . $this->_resource->getTableName('catalog_product_super_link') . "
                                          where  parent_id = (select " . $entityId . " from " . $this->_resource->getTableName('catalog_product_entity') . " where entity_id = " . $productId . "))");//->where('stock.website_id = ?', $store->getWebsiteId());
                            $subQuery = $connection->query($subSelect);
                            $subRow = $subQuery->fetch();
                            if ($subRow) {
                                $products[$productId]['quantity_and_stock_status_ids'] = $subRow['children_in_stock'] > 0 ? "1" : "0";//true : false;
                            }
                        }

                        // getting saleability for each children
                        if ($products[$productId]['type_id'] == 'configurable' && $products[$productId]['quantity_and_stock_status_ids'] == "1"/*true*/) {
                            $subSelect = $connection->select()
                                ->from(['stock' => $this->_resource->getTableName('cataloginventory_stock_item')], ["is_in_stock" => "stock.is_in_stock"])
                                ->columns(["product_id"])
                                ->where("product_id in (select product_id
                                          from   " . $this->_resource->getTableName('catalog_product_super_link') . "
                                          where  parent_id = (select " . $entityId . " from " . $this->_resource->getTableName('catalog_product_entity') . " where entity_id = " . $productId . "))");//->where('stock.website_id = ?', $store->getWebsiteId());
                            $subQuery = $connection->query($subSelect);
                            $optionsSalable = [];
                            $confIsInStock = 0;
                            while ($subRow = $subQuery->fetch()) {
                                $isInStock = $subRow['is_in_stock'];
                                $confIsInStock += $isInStock;
                                $optionsSalable[$subRow['product_id']] = $isInStock;
                            }
                            $products[$productId]['options_salable'] = json_encode($optionsSalable);
                            $products[$productId]['quantity_and_stock_status_ids'] = $confIsInStock > 0 ? "1" : "0";//true : false;
                        }
                    }
                }


                // reviews
                $select = $connection->select()
                    ->from(['review_entity_summary' => $this->_resource->getTableName('review_entity_summary')])
                    ->where('review_entity_summary.entity_pk_value IN (?)', $entityIds);
//                    ->from(['rating_option_vote' => $this->_resource->getTableName('rating_option_vote')], ["rating_option_vote.entity_pk_value", 'count(*) as vote_count', 'round(avg(rating_option_vote.percent)) as percent_approved'])
//                    ->joinInner(["review" => $this->_resource->getTableName('review')], "rating_option_vote.review_id = review.review_id")
//                    ->joinInner(["review_detail" => $this->_resource->getTableName('review_detail')], "review_detail.review_id = review.review_id")
//                    ->where('rating_option_vote.entity_pk_value IN (?)', $entityIds)
//                    ->where('store_id = ?', $storeId)
//                    ->where(" review.status_id = 1")
//                    ->group("rating_option_vote.entity_pk_value");

                $query = $connection->query($select);
                while ($row = $query->fetch()) {
                    $productId = $row['entity_pk_value'];
                    $products[$productId]['rating'] = $row['rating_summary'];
                    $products[$productId]['review_count'] = $row['reviews_count'];
//                    $products[$productId]['rating'] = $row['percent_approved'];
//                    $products[$productId]['review_count'] = $row['vote_count'];
                }

                // #########
                // Amasty_Sorting
                if ($this->framework->moduleIsEnabled("Amasty_Sorting")) {
                    // bestsellers
                    $select = $connection->select()
                        ->from(['e' => $this->_resource->getTableName('amasty_sorting_bestsellers')], ['qty_ordered'])
                        ->columns(['product_id'])
                        ->where('product_id IN (?)', $entityIds)
                        ->where('store_id = ?', $storeId);
                    $query = $connection->query($select);
                    while ($row = $query->fetch()) {
                        $productId = $row['product_id'];
                        $products[$productId]['bestsellers'] = $row['qty_ordered'];
                    }

                    $select = $connection->select()
                        ->from(['e' => $this->_resource->getTableName('amasty_sorting_most_viewed')], ['views_num'])
                        ->columns(['product_id'])
                        ->where('product_id IN (?)', $entityIds)
                        ->where('store_id = ?', $storeId);
                    $query = $connection->query($select);
                    while ($row = $query->fetch()) {
                        $productId = $row['product_id'];
                        $products[$productId]['most_viewed'] = $row['views_num'];
                    }
                }
                // #########


                $galValueTable = $this->_resource->getTableName(\Magento\Catalog\Model\ResourceModel\Product\Gallery::GALLERY_VALUE_TABLE);
                $galTable = $this->_resource->getTableName(\Magento\Catalog\Model\ResourceModel\Product\Gallery::GALLERY_TABLE);

                $select = $this->_resource->getConnection()->select();
                $select->distinct('value')
                    ->from(['main' => $galTable])
                    ->joinLeft(['cpemgv' => $galValueTable], 'cpemgv.value_id = main.value_id', ['cpemgv.position', 'cpemgv.disabled', 'cpemgv.' . $rowId])
                    ->where("value<>TRIM('') AND(store_id=" . $storeId . " OR  store_id=0) AND cpemgv.disabled=0")
                    ->where('cpemgv.' . $rowId . ' IN (?)', $entityIds)
                    ->where('cpemgv.position > 1')
                    ->order(['position', 'value_id'])
                    ->group(['value_id']);

                $mediaGallery = $this->_resource->getConnection()->fetchAll($select);
                foreach ($mediaGallery as $media) {
                    if ($media['value'] != null && $media['value'] != '' && !$media['disabled'] && isset($products[$productId])) {
                        $productId = $media[$rowId];
                        if (!isset($products[$productId]['additional_image'])) {
                            $value = $this->baseImage->format($media['value'], $store);
                            $products[$productId]['additional_image'] = $value;
                        }
                    }
                }


                // placeholder image
                $mediaBaseUrl = $store->getBaseUrl(\Magento\Framework\UrlInterface::URL_TYPE_MEDIA);
                $placeholderPath = $this->configHelper->getStoreConfig('catalog/placeholder/image_placeholder', $storeId);//Base Image

                if ($placeholderPath != '') {
                    $placeholderBaseImage = $mediaBaseUrl . 'catalog/product/placeholder/' . $placeholderPath;
                } else {
                    $themeId = $this->configHelper->getTheme($storeId);
                    if (is_null($themeId)) { // if no theme is assigned, use default theme (luma)
                        $themeId = 3;
                    }
                    $placeholderBaseImage = $this->assetRepo
                        ->createAsset('Magento_Catalog::images/product/placeholder/image.jpg', [
                            'area' => 'frontend',
                            'theme' => $this->themeFactory->create($themeId)->getThemePath(),
                        ]);
                    $placeholderBaseImage = $placeholderBaseImage->getUrl();
                }

                foreach (array_keys($products) as $key) {
                    if (!isset($products[$key]['bestsellers'])) {
                        $products[$key]['bestsellers'] = 0;
                    }
                    if (!isset($products[$key]['most_viewed'])) {
                        $products[$key]['most_viewed'] = 0;
                    }
                    if (!isset($products[$key]['product_weight'])) {
                        $products[$key]['product_weight'] = 1;
                    }
                    if (!isset($products[$key]['rating'])) {
                        $products[$key]['rating'] = -1;
                        $products[$key]['review_count'] = 0;
                    }

                    if (!isset($products[$key]['quantity_and_stock_status_ids'])) {
                        $products[$key]['quantity_and_stock_status_ids'] = 0;
                    } else {
                        $products[$key]['quantity_and_stock_status_ids'] = (int)$products[$key]['quantity_and_stock_status_ids'];
                    }

                    if (isset($products[$key]['visibility'])
                        && $products[$key]['visibility'] > 2
                        && !isset($products[$key][self::PRODUCT_URL])
                    ) {
                        $products[$key][self::PRODUCT_URL] = $baseUrl . 'catalog/product/view/id/' . $key;
                        $products[$key][self::PRODUCT_SHORTEST_URL] = $baseUrl . 'catalog/product/view/id/' . $key;
                        $products[$key][self::PRODUCT_LONGEST_URL] = $baseUrl . 'catalog/product/view/id/' . $key;
                    }
                    if (empty($products[$key]['base_image'])) {
                        $products[$key]['base_image'] = $placeholderBaseImage;
                    }
                    if (empty($products[$key]['image'])) {
                        $products[$key]['image'] = $placeholderBaseImage;
                    }
                }

                yield $products;

                if (php_sapi_name() != "cli") {
                    session_write_close();
                }
            }

            $this->setNbEntitiesIndexed(count($ids));
            //$this->handleLog('<info>' . count($ids) . __(' products indexed') . '</info>');
        } catch (\Magento\Framework\Exception\LocalizedException $e) {
            $this->handleError($e->getMessage());
        }
        $this->eventManager->dispatch('wyomind_elasticsearchcore_product_export_after', ['store_id' => $storeId, 'ids' => $ids]);
    }


    public function getIndexableAttributes($store, $backendType = null)
    {
        $indexableAttributes = parent::getIndexableAttributes($store, $backendType);
        if ($backendType == null || in_array('float', $backendType) || in_array('date', $backendType)) {
            $indexableAttributes['special_price'] = ['ci' => 1, 'b' => 'float', 'boost' => 1];
            $indexableAttributes['special_from_date'] = ['ci' => 1, 'b' => 'date', 'boost' => 1];
            $indexableAttributes['special_to_date'] = ['ci' => 1, 'b' => 'date', 'boost' => 1];
        }
        return $this->addFieldData($indexableAttributes);
    }


    private function addFieldData($attributes)
    {
        $typeCode = ProductAttributeInterface::ENTITY_TYPE_CODE;
        $searchCriteria = $this->searchCriteriaBuilder
            ->addFilter('attribute_code', array_keys($attributes), 'in')
            ->create();
        $atts = $this->attributeRepository->getList($typeCode, $searchCriteria);

        /** @var Attribute $attribute */
        foreach ($atts->getItems() as $attribute) {
            $attributes[$attribute->getAttributeCode()]['fielddata'] = $attribute->getUsedForSortBy();
        }
        return $attributes;
    }

    /**
     * {@inheritdoc}
     */
    public function getProperties($store = null, $withBoost = false, $search = false)
    {
        $properties = parent::getProperties($store, $withBoost, $search);

        $compatibility = $this->configHelper->getCompatibility($store);


        if ($compatibility >= 5) {
            $properties['quantity_and_stock_status_ids'] = [
                'type' => 'text',
                'store' => 'true',
                'index' => 'true',
                'fielddata' => 'true'
            ];

            $properties['name']['index'] = 'true';
            $properties['name']['type'] = 'text';
            $properties['name']['fielddata'] = 'true';
            $properties['name']['fields']['raw'] = ['type' => 'keyword'];

            $properties['sku']['index'] = 'true';
            $properties['sku']['type'] = 'text';
            $properties['sku']['fielddata'] = 'true';
            $properties['sku']['fields']['raw'] = ['type' => 'keyword'];


            if ($this->framework->moduleIsEnabled("Amasty_Sorting")) {
                $properties['bestsellers'] = [
                    'type' => 'text',
                    'store' => 'true',
                    'index' => 'true',
                    'fielddata' => 'true'
                ];
                $properties['most_viewed'] = [
                    'type' => 'text',
                    'store' => 'true',
                    'index' => 'true',
                    'fielddata' => 'true'
                ];
            }


            $properties['categories_position'] = [
                'dynamic' => true,
                "properties" => new stdClass()
            ];

            // Add categories field
            $properties[Config::PRODUCT_CATEGORIES] = [
                'type' => 'text',
                'copy_to' => 'all',
                'analyzer' => $this->getLanguageAnalyzer($store),
            ];


            $properties[Config::PRODUCT_CATEGORIES . '_ids'] = ['type' => 'integer'];

            // Add parent_ids field
            $properties[Config::PRODUCT_PARENT_IDS] = [
                'type' => 'integer',
                'store' => 'true',
                'index' => 'false',
            ];

            // Add URL field
            $properties[Config::PRODUCT_URL] = [
                'type' => 'text',
                'store' => 'true',
                'index' => 'false',
            ];

            // Add name autocompletion
            $properties[Config::NAME_SUGGESTER] = [
                'type' => 'completion',
                'analyzer' => 'std',
                'search_analyzer' => 'std'
            ];
            $properties[Config::SKU_SUGGESTER] = [
                'type' => 'completion',
                'analyzer' => 'std',
                'search_analyzer' => 'std'
            ];

            $properties['all'] = [
                'type' => 'text'
            ];
        } elseif ($compatibility < 6) {
            $properties['quantity_and_stock_status_ids'] = [
                'type' => 'string',
                'store' => 'true',
                'index' => 'not_analyzed'
            ];


            if ($this->framework->moduleIsEnabled("Amasty_Sorting")) {
                $properties['bestsellers'] = [
                    'type' => 'text',
                    'store' => 'true',
                    'index' => 'true',
                    'fielddata' => 'true'
                ];
                $properties['most_viewed'] = [
                    'type' => 'text',
                    'store' => 'true',
                    'index' => 'true',
                    'fielddata' => 'true'
                ];
            }

            // Add categories field
            $properties[Config::PRODUCT_CATEGORIES] = [
                'type' => 'string',
                'include_in_all' => true,
                'analyzer' => $this->getLanguageAnalyzer($store),
            ];

            // Add parent_ids field
            $properties[Config::PRODUCT_PARENT_IDS] = [
                'type' => 'integer',
                'store' => 'yes',
                'index' => 'no',
            ];

            // Add URL field
            $properties[Config::PRODUCT_URL] = [
                'type' => 'string',
                'store' => 'yes',
                'index' => 'no',
            ];

            // Add name autocompletion
            $properties[Config::NAME_SUGGESTER] = [
                'type' => 'completion',
                'analyzer' => 'std',
                'search_analyzer' => 'std'
            ];
            $properties[Config::SKU_SUGGESTER] = [
                'type' => 'completion',
                'analyzer' => 'std',
                'search_analyzer' => 'std'
            ];
        }

        $properties['children_skus'] = $properties['sku'];
        $properties['search_in_name'] = $properties['name'];
        $properties['qty']['type'] = 'integer';
        $properties['product_weight']['type'] = 'integer';

        // position of the products in the categories
//        $categoryCollection = $this->_categoryHelper->createCategoryCollection();
//        foreach ($categoryCollection as $cat) {
//            $properties['cat_pos_' . $cat->getId()] = [
//                'type' => 'integer'
//            ];
//        }

        // rating type
        $properties['rating'] = [
            'type' => 'integer'
        ];

        $this->eventManager->dispatch('wyomind_elasticsearchcore_product_index_properties', [
            'indexer' => $this,
            'store' => $store,
            'properties' => $properties,
        ]);

        return $properties;
    }

    /**
     * {@inheritdoc}
     */
    public function getSearchFields($store = null, $withBoost = false, $compatibility = null)
    {
        $excludedFields = ['categories'];
        $fields = parent::getSearchFields($store, $withBoost, $compatibility);
        return array_values(array_diff($fields, $excludedFields));
    }

    /**
     * {@inheritdoc}
     */
    public function getDynamicConfigGroups()
    {
        // indexation enabled?
        $dynamicConfigFields['enable'] = [
            'id' => 'enable',
            'translate' => 'label comment',
            'type' => 'select',
            'sortOrder' => '10',
            'showInDefault' => '1',
            'showInWebsite' => '1',
            'showInStore' => '1',
            'label' => __('Enable Product Index'),
            'source_model' => 'Magento\Config\Model\Config\Source\Yesno',
            'comment' => __('If enabled, products will be indexed in Elasticsearch.'),
            '_elementType' => 'field',
            'path' => 'wyomind_elasticsearchcore/types/product',
        ];

        // images size for the autocompletes
        $dynamicConfigFields['image_size'] = [
            'id' => 'image_size',
            'translate' => 'label comment',
            'type' => 'text',
            'sortOrder' => '20',
            'showInDefault' => '1',
            'showInWebsite' => '1',
            'showInStore' => '1',
            'label' => __('Image Size'),
            'comment' => __('Image size in px, default is 90px.'),
            'depends' => [
                'fields' => [
                    'enable' => [
                        'id' => 'wyomind_elasticsearchcore/types/product/enable',
                        'value' => '1',
                        '_elementType' => 'field',
                        'dependPath' => [
                            0 => 'wyomind_elasticsearchcore',
                            1 => 'types',
                            2 => 'product',
                            3 => 'enable'
                        ]
                    ]
                ]
            ],
            'validate' => 'required-entry validate-greater-than-zero validate-digits',
            '_elementType' => 'field',
            'path' => 'wyomind_elasticsearchcore/types/product'
        ];

        // Indexable attributes
        $dynamicConfigFields['attributes'] = [
            'id' => 'attributes',
            'translate' => 'label comment',
            'type' => 'hidden',
            'sortOrder' => '30',
            'showInDefault' => '1',
            'showInWebsite' => '1',
            'showInStore' => '1',
            'label' => 'Attributes to index',
            '_elementType' => 'field',
            'frontend_model' => 'Wyomind\ElasticsearchCore\Block\Adminhtml\System\Config\Form\Field\ProductAttributes',
            'path' => 'wyomind_elasticsearchcore/types/product',
            'depends' => [
                'fields' => [
                    'enable' => [
                        'id' => 'wyomind_elasticsearchcore/types/product/enable',
                        'value' => '1',
                        '_elementType' => 'field',
                        'dependPath' => [
                            0 => 'wyomind_elasticsearchcore',
                            1 => 'types',
                            2 => 'product',
                            3 => 'enable'
                        ]
                    ]
                ]
            ]
        ];

        $dynamicConfigGroups['product'] = [
            'id' => 'product',
            'translate' => 'label',
            'sortOrder' => '30',
            'showInDefault' => '1',
            'showInWebsite' => '1',
            'showInStore' => '1',
            'label' => __('Product'),
            'children' => $dynamicConfigFields,
            '_elementType' => 'group',
            'path' => 'wyomind_elasticsearchcore/types'
        ];

        return $dynamicConfigGroups;
    }

    /**
     * Format prices as floats
     */
    public function convertPrice(&$value)
    {
        if (is_numeric($value)) {
            $value = (float)$value;
        }
    }

    public function compareRequestPaths($a, $b)
    {
        return (count(explode('/', $a)) < count(explode('/', $b))) ? -1 : 1;
    }


    public function getActionColumn()
    {
        return [];
    }

    public function getBrowseActions(&$item, $name)
    {
        $item[$name]['edit'] = [
            'href' => $this->urlBuilder->getUrl(
                'catalog/product/edit',
                ['id' => $item['id']]
            ),
            'label' => __('Edit')
        ];
    }

    /**
     * @param int $storeId
     * @return array
     */
    public function getBrowseColumns($storeId)
    {
        $columns = [];

        $columns['image'] = $this->addBrowseColumn('image', 'image', 'Image', 20);
        $columns['sku'] = $this->addBrowseColumn('html', 'sku', 'Sku', 30);
        $columns['name'] = $this->addBrowseColumn('html', 'name', 'Product Name', 40);
        $columns['url'] = $this->addBrowseColumn('url', 'url', 'Url', 50);
        $columns['type_id'] = $this->addBrowseColumn('html', 'type_id', 'Type', 60);
        $columns['visibility'] = $this->addBrowseColumn('html', 'visibility', 'Visibility', 70);
        $columns['price'] = $this->addBrowseColumn('price', 'price', 'Price', 80);

        return $columns;
    }
}
