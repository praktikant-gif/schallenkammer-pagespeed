<?php
/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */

namespace Wyomind\ElasticsearchCore\Console\Command;

use Magento\Framework\App\State;
use Magento\Framework\Console\Cli;
use Magento\Framework\Exception\LocalizedException;
use Magento\Store\Model\StoreManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Wyomind\ElasticsearchCore\Helper\JsonConfig;

/**
 * $ bin/magento help wyomind:elasticsearchcore:update:config
 * Usage:
 * wyomind:elasticsearchcore:update:config
 *
 * Options:
 * --help (-h)           Display this help message
 * --quiet (-q)          Do not output any message
 * --verbose (-v|vv|vvv) Increase the verbosity of messages: 1 for normal output, 2 for more verbose output and 3 for debug
 * --version (-V)        Display this application version
 * --ansi                Force ANSI output
 * --no-ansi             Disable ANSI output
 * --no-interaction (-n) Do not ask any interactive question
 */
class UpdateConfig extends Command
{
    /**
     * @var StoreManagerInterface|null
     */
    protected $_storeManager = null;

    /**
     * @var State
     */
    protected $_state = null;
    /**
     * @var JsonConfig
     */
    protected $jsonConfigHelper = null;


    /**
     * UpdateServerVersion constructor.
     * @param StoreManagerInterface $storeManager
     * @param State $state
     * @param JsonConfig $jsonConfigHelper
     */
    public function __construct(
        StoreManagerInterface $storeManager,
        State $state,
        JsonConfig $jsonConfigHelper
    ) {
    
        $this->_storeManager = $storeManager;
        $this->_state = $state;
        $this->jsonConfigHelper = $jsonConfigHelper;

        parent::__construct();
    }

    /**
     * @{inheritdoc}
     */
    protected function configure()
    {
        $this->setName('wyomind:elasticsearchcore:update:config')
            ->setDescription(__('Update the static config files'))
            ->setDefinition([]);
        parent::configure();
    }

    /**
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

        try {
            // Other scopes
            foreach ($this->_storeManager->getStores() as $store) {
                $output->writeln(sprintf(__("Store %s (%s)"), $store['name'], $store['code']));
                $storeCode = $store->getCode();
                $this->jsonConfigHelper->saveConfig($storeCode);
                $output->writeln(sprintf(__('<info>Generated</info>')));
            }
        } catch (LocalizedException $e) {
            $output->writeln($e->getMessage());
            $returnValue = Cli::RETURN_FAILURE;
        }

        return $returnValue;
    }
}
