<?php
/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */

namespace Wyomind\ElasticsearchCore\Console\Command;

use Magento\Framework\App\State;
use Magento\Framework\Console\Cli;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Wyomind\ElasticsearchCore\Helper\IndexerFactory;

/**
 * Class IndexerReindex
 * @package Wyomind\ElasticsearchCore\Console\Command
 */
class IndexerReindex extends Command
{
    /**
     * @var State
     */
    protected $_state = null;

    /**
     * @var IndexerFactory
     */
    protected $_indexerHelperFactory = null;

    /**
     * @param State $state
     * @param IndexerFactory $indexerHelperFactory
     */
    public function __construct(
        State $state,
        IndexerFactory $indexerHelperFactory
    ) {
    
        $this->_state = $state;
        $this->_indexerHelperFactory = $indexerHelperFactory;
        parent::__construct();
    }

    /**
     * Configures the current command.
     */
    protected function configure()
    {
        $this->setName('wyomind:elasticsearchcore:indexer:reindex')
            ->setDescription(__('Reindexes Wyomind ElasticsearchCore Data'))
            ->setDefinition([
                new InputOption(
                    'index',
                    'i',
                    InputArgument::OPTIONAL | InputArgument::IS_ARRAY,
                    __('Space-separated list of index types or omit to apply to all indexes')
                ),
                new InputOption(
                    'store',
                    's',
                    InputOption::VALUE_OPTIONAL,
                    __('Code of the storeview for which to re-index data')
                )
                ,
                new InputOption(
                    'product',
                    'p',
                    InputOption::VALUE_OPTIONAL,
                    __('Id of a product to reindex')
                )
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
        InputInterface $input,
        OutputInterface $output
    ) {
    
        $returnValue = Cli::RETURN_SUCCESS;

        try {
            $this->_state->setAreaCode('adminhtml');
        } catch (\Exception $e) {
        }

        $indexers = $this->getIndexers($input);
        $storeCode = $input->getOption('store');
        $productId = $input->getOption('product');

        foreach ($indexers as $indexerType => $indexer) {
            try {
                $startTime = time();
                if ($indexer->getType() == "product" && $productId != null) {
                    $report = $indexer->execute([$productId]);
                } else {
                    $report = $indexer->reindex($indexerType, $storeCode);
                }
                $resultTime = time() - $startTime;
                $output->writeln($report);
                $output->writeln("\n" . $indexerType . " " . __("index has been rebuilt successfully in ") . gmdate('H:i:s', $resultTime));
            } catch (\Magento\Framework\Exception\LocalizedException $e) {
                $output->writeln($e->getMessage());
                $returnValue = Cli::RETURN_FAILURE;
                break;
            } catch (\Exception $e) {
                $output->writeln("\n" . $indexerType . __(' indexer process unknown error:'));
                $output->writeln($e->getMessage());
                break;
            }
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
        $allIndexers = $this->_indexerHelperFactory->create()->getAllIndexers();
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
