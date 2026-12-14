<?php
/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */

namespace Wyomind\ElasticsearchCore\Console\Command;

use Magento\Framework\App\State;
use Magento\Framework\Console\Cli;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Wyomind\ElasticsearchCore\Helper\Config;
use Wyomind\ElasticsearchCore\Helper\Indexer;
use Wyomind\ElasticsearchCore\Helper\IndexerFactory;
use Wyomind\ElasticsearchCore\Model\Index;
use Wyomind\ElasticsearchCore\Model\Indexer\AbstractIndexer;
use Wyomind\ElasticsearchCore\Model\IndexFactory;
use Wyomind\Framework\Helper\ModuleFactory;
use Magento\Framework\Stdlib\DateTime\DateTimeFactory;

/**
 * Class IndexerReindex
 * @package Wyomind\ElasticsearchCore\Console\Command
 */
class RunBacklog extends Command
{
    /**
     * @var State
     */
    protected $state = null;

    /**
     * @var IndexerFactory
     */
    protected $indexerHelperFactory = null;

    public $framework;
    public $datetime;
    public $indexModelFactory;

    /**
     * @param State $state
     * @param IndexerFactory $indexerHelperFactory
     */
    public function __construct(
        State           $state,
        ModuleFactory   $framework,
        DateTimeFactory $datetime,
        IndexerFactory  $indexerHelperFactory,
        IndexFactory    $indexModelFactory
    ) {

        $this->state = $state;
        $this->framework = $framework;
        $this->datetime = $datetime;
        $this->indexerHelperFactory = $indexerHelperFactory;
        $this->indexModelFactory = $indexModelFactory;
        parent::__construct();
    }

    /**
     * Configures the current command.
     */
    protected function configure()
    {
        $this->setName('wyomind:elasticsearchcore:run:backlog')
            ->setDescription(__('Partial Reindexes Wyomind ElasticsearchCore Data'))
            ->setDefinition([
                new InputOption(
                    'index',
                    'i',
                    InputArgument::OPTIONAL | InputArgument::IS_ARRAY,
                    __('Space-separated list of index types or omit to apply to all indexes')
                ),
            ]);
        parent::configure();
    }

    /**
     * Executes the current command
     * @param InputInterface $input
     * @param OutputInterface $output
     * @return boolean
     */
    protected function execute(
        InputInterface  $input,
        OutputInterface $output
    ) {

        $returnValue = Cli::RETURN_SUCCESS;

        try {
            $this->state->setAreaCode('adminhtml');
        } catch (\Exception $e) {
        }

        /** @var Module\ $framework */
        $framework = $this->framework->create();

        /** @var DateTime $datetime */
        $datetime = $this->datetime->create();
        $reindexInvalidated = $framework->getDefaultConfig(Config::XML_PATH_CORE_AUTOMATIC_REINDEX);
        $indexers = $this->getIndexers($input);
        $msg = "";
        /** @var AbstractIndexer $indexer */
        foreach ($indexers as $indexer) {
            $type = $indexer->getType();
            /** @var Index $index */
            $indexModel = $this->indexModelFactory->create();
            $index = $indexModel->loadByIndexerId($type);
            if ($reindexInvalidated && ($index->getStatus() == Index::INVALIDATED || $index->getReindexed() == 0)) {
                // full reindex
                $indexer->execute([]);
                $index->setReindexed(1);
                $datetime = $datetime->date('Y-m-d H:i:s', $datetime->gmtTimestamp());
                $index->setLastIndexDate($datetime);
                $index->setIndexerId($type);
                $index->setStatus(Index::VALID);
                $index->save();
                $indexer->purgeBacklog();
                $msg = "Index ".$type . " fully run.";
            } else {
                // partial index
                list($nbUpdated, $nbDeleted, $waitingIndex) = $indexer->runBacklog();
                $msg = "Index ".$type . " partial index: \n   ".$nbUpdated . " updated\n   " . $nbDeleted . " deleted\n   ".$waitingIndex." waiting for indexes to run";
            }
            $output->writeln("");
            $output->writeln($msg);
            //$schedule->setMessages($msg);
        }

        return $returnValue;
    }

    /**
     * Returns the ordered list of specified indexers or all indexers
     * @param InputInterface $input
     * @return array $indexers
     * @throws \InvalidArgumentException
     */
    protected function getIndexers($input)
    {
        $requestedTypes = [];
        $allIndexers = $this->indexerHelperFactory->create()->getAllIndexers();
        $arguments = $input->getOption('index');

        if ($arguments) {
            $arguments = explode(',', $arguments);
            $requestedTypes = array_filter(array_map('trim', $arguments), 'strlen');
        }

        if (empty($requestedTypes)) {
            $indexers = $allIndexers;
        } else {
            $indexers = array_intersect_key($allIndexers, array_flip($requestedTypes));

            if (empty($indexers)) {
                throw new \InvalidArgumentException(
                    "The following requested index types are not supported: '" . join("', '", $requestedTypes)
                    . "'." . PHP_EOL . 'Supported types: ' . join(', ', array_keys($allIndexers))
                );
            }
        }

        return $indexers;
    }
}
