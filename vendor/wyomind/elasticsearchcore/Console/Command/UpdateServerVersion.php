<?php
/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */

namespace Wyomind\ElasticsearchCore\Console\Command;

use Magento\Framework\App\State;
use Magento\Framework\Console\Cli;
use Magento\Store\Model\StoreManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Wyomind\ElasticsearchCore\Helper\Config;
use Wyomind\ElasticsearchCore\Helper\Server;

/**
 * $ bin/magento help wyomind:elasticsearchcore:update:server:version
 * Usage:
 * wyomind:elasticsearchcore:update:server:version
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
class UpdateServerVersion extends Command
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
     * @var Server
     */
    protected $_serverHelper = null;

    /**
     * @var null|Config
     */
    protected $_configHelper = null;

    /**
     * UpdateServerVersion constructor.
     * @param StoreManagerInterface $storeManager
     * @param State $state
     * @param Server $serverHelper
     * @param Config $_configHelper
     */
    public function __construct(
        StoreManagerInterface $storeManager,
        State $state,
        Server $serverHelper,
        Config $_configHelper
    ) {
    
        $this->_storeManager = $storeManager;
        $this->_state = $state;
        $this->_serverHelper = $serverHelper;
        $this->_configHelper = $_configHelper;
        parent::__construct();
    }

    /**
     * @{inheritdoc}
     */
    protected function configure()
    {
        $this->setName('wyomind:elasticsearchcore:update:server:version')
            ->setDescription(__('Update the compatibility mode according to the ES server version'))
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

        // Global scope
        $message = $this->_serverHelper->updateServer();
        $output->writeln("Default Scope\n" . $message . "\n");

        // Other scopes
        foreach ($this->_storeManager->getStores() as $store) {
            $output->writeln(sprintf("Store %s (%s)", $store['name'], $store['code']));
            $storeId = $store->getStoreId();
            $storeCode = $store->getCode();
            $message = $this->_serverHelper->updateServer($storeId, $storeCode);
            $output->writeln($message . "\n");
        }

        $this->_configHelper->cleanCache();


        return $returnValue;
    }
}
