<?php
/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */

namespace Wyomind\ElasticsearchCore\Setup;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\ProductMetadata;
use Magento\Framework\Setup\InstallSchemaInterface;
use Magento\Framework\Setup\ModuleContextInterface;
use Magento\Framework\Setup\SchemaSetupInterface;
use Symfony\Component\Console\Output\ConsoleOutput;
use Wyomind\Framework\Helper\Install;
use Wyomind\Framework\Helper\License\UpdateFactory;

/**
 * Class Recurring
 * @package Wyomind\ElasticsearchCore\Setup
 */
class Recurring implements InstallSchemaInterface
{
    /**
     * @var ConsoleOutput
     */
    public $output = null;
    /**
     * @var string
     */
    public $magentoVersion = '';
    /**
     * @var DirectoryList $directoryList
     */
    protected $_directoryList = null;
    /**
     * @var \Wyomind\Framework\Helper\Module
     */
    protected $framework;

    protected $license;

    /**
     * @param ConsoleOutput $output
     * @param DirectoryList $directoryList
     * @param ProductMetadata $productMetaData
     * @param Install $framework
     */
    public function __construct(
        ConsoleOutput $output,
        DirectoryList $directoryList,
        ProductMetadata $productMetaData,
        Install $framework,
        UpdateFactory $license
    ) {
    
        $this->output = $output;
        $this->_directoryList = $directoryList;
        $explodedVersion = explode('-', $productMetaData->getVersion()); // remove all after "-" (eg: 2.2.3-beta => 2.2.3)
        $this->magentoVersion = $explodedVersion[0];
        $this->framework = $framework;
        $this->license = $license;
    }

    /**
     * {@inheritdoc}
     */
    public function install(
        SchemaSetupInterface $setup,
        ModuleContextInterface $context
    ) {
    
        $this->copyFilesByMagentoVersion();
        $this->updateAutocompleteFile();
        $this->copyAutocompleteFile();


        if ($context->getVersion() != null) {
            $this->license->create()->update(__CLASS__, $context);
        }
    }

    public function copyFilesByMagentoVersion()
    {
        $files = [
            'Block/Product/Renderer/Configurable.php',
            'Elasticsearch/Common/EmptyLogger.php',
            'Model/Product/Type/Configurable.php',
            'Model/Adapter/Elasticsearch7.php',
            'Model/Adapter/OpenSearch.php',
            'Ui/Model/Manager.php',
            'etc/adminhtml/di.xml',
            'view/base/web/js/jquery.touch.min.js'
        ];


        $this->framework->copyFilesByMagentoVersion(__FILE__, $files);
    }

    public function updateAutocompleteFile()
    {
        $files = [
            "elastic.php" => [
                "from" => "// @require", "to" => "require"
            ],
            "pub/elastic.php" => [
                "from" => "// @include", "to" => "include"
            ]
        ];
        $this->framework->replaceInFiles(__FILE__, $files);
    }

    public function copyAutocompleteFile()
    {
        $this->output->writeln('');
        $this->output->writeln('<comment>Copying the elastic.php file</comment>');

        $path = str_replace('Setup' . DIRECTORY_SEPARATOR . 'Recurring.php', '', __FILE__);
        $file = 'elastic.php';
        $rootPath = $this->_directoryList->getRoot();

        try {
            copy($path . DIRECTORY_SEPARATOR . $file, $rootPath . DIRECTORY_SEPARATOR . $file);
            copy($path . DIRECTORY_SEPARATOR . 'pub' . DIRECTORY_SEPARATOR . $file, $rootPath . DIRECTORY_SEPARATOR . 'pub' . DIRECTORY_SEPARATOR . $file);
        } catch (\Exception $e) {
            return;
        }
    }
}
