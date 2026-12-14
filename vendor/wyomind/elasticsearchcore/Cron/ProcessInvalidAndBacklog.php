<?php

/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
namespace Wyomind\ElasticsearchCore\Cron;

use Magento\Cron\Model\Schedule;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Framework\Stdlib\DateTime\DateTimeFactory;
use Wyomind\ElasticsearchCore\Helper\Config;
use Wyomind\ElasticsearchCore\Helper\Indexer;
use Wyomind\ElasticsearchCore\Helper\IndexerFactory;
use Wyomind\ElasticsearchCore\Model\Index;
use Wyomind\ElasticsearchCore\Model\Indexer\AbstractIndexer;
use Wyomind\ElasticsearchCore\Model\IndexFactory;
use Wyomind\Framework\Helper\Module;
use Wyomind\Framework\Helper\ModuleFactory;
/**
 * Class UpdateAllIndexes
 */
class ProcessInvalidAndBacklog
{
    /**
     * @var DateTimeFactory
     */
    protected $coreDateFactory = null;
    /**
     * @var IndexerFactory
     */
    protected $indexerHelperFactory;
    /**
     * @var IndexFactory
     */
    protected $indexModelFactory = null;
    /**
     * @var ModuleFactory
     */
    protected $frameworkFactory;
    public function __construct(
        \Wyomind\ElasticsearchCore\Helper\Delegate $wyomind,
        /** @delegation off */
        DateTimeFactory $coreDateFactory,
        /** @delegation off */
        IndexerFactory $indexerHelperFactory,
        /** @delegation off */
        IndexFactory $indexModelFactory,
        /** @delegation off */
        ModuleFactory $frameworkFactory
    )
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
        $this->coreDateFactory = $coreDateFactory;
        $this->indexerHelperFactory = $indexerHelperFactory;
        $this->indexModelFactory = $indexModelFactory;
        $this->frameworkFactory = $frameworkFactory;
    }
    /**
     * @param Schedule $schedule
     * @throws \Exception
     */
    public function execute(Schedule $schedule)
    {
        /** @var Module\ $framework */
        $framework = $this->frameworkFactory->create();
        /** @var Indexer $indexerHelper */
        $indexerHelper = $this->indexerHelperFactory->create();
        /** @var DateTime $coreDate */
        $coreDate = $this->coreDateFactory->create();
        $reindexInvalidated = $framework->getDefaultConfig(Config::XML_PATH_CORE_AUTOMATIC_REINDEX);
        $indexers = $indexerHelper->getAllIndexers();
        $msg = "";
        /** @var AbstractIndexer $indexer */
        foreach ($indexers as $indexer) {
            $type = $indexer->getType();
            /** @var Index $index */
            $indexModel = $this->indexModelFactory->create();
            $index = $indexModel->loadByIndexerId($type);
            if ($reindexInvalidated && ($index->getStatus() == Index::INVALIDATED || $index->getReindexed() == 0)) {
                // full reindex
                $indexer->reindex($type);
                //$indexer->execute([]);
                $index->setReindexed(1);
                $datetime = $coreDate->date('Y-m-d H:i:s', $coreDate->gmtTimestamp());
                $index->setLastIndexDate($datetime);
                $index->setIndexerId($type);
                $index->setStatus(Index::VALID);
                $index->save();
                $indexer->purgeBacklog();
                $msg .= $type . ' (full re-index)';
            } else {
                // partial index
                list($nbUpdated, $nbDeleted, $waiting) = $indexer->runBacklog();
                if ($msg != '') {
                    $msg .= ' | ';
                }
                $msg .= $type . ' (partiel index) :' . $nbUpdated . ' updated; ' . $nbDeleted . ' deleted;' . $waiting . ' waiting';
            }
            $schedule->setMessages($msg);
        }
    }
}