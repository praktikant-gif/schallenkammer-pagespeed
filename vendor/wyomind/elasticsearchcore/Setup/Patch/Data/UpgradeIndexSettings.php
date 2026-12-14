<?php

namespace Wyomind\ElasticsearchCore\Setup\Patch\Data;

use Magento\Framework\Module\ModuleResource;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Framework\Setup\Patch\PatchRevertableInterface;
use Magento\Eav\Setup\EavSetupFactory;
use Wyomind\Framework\Helper\Module;

class UpgradeIndexSettings implements DataPatchInterface, PatchRevertableInterface
{
    /**
     * @var ModuleDataSetupInterface
     */
    protected $moduleDataSetup;
    /**
     * @var Module
     */
    protected $framework;


    const version = '4.1.17';
    protected $dataVersion = 0;

    /**
     * InstallData constructor.
     * @param ModuleDataSetupInterface $moduleDataSetup
     */
    public function __construct(
        ModuleDataSetupInterface $moduleDataSetup,
        Module                   $framework,
        ModuleResource           $moduleResource
    ) {
        $this->moduleDataSetup = $moduleDataSetup;
        $this->framework = $framework;
        $this->dataVersion = $moduleResource->getDataVersion("Wyomind_ElasticsearchCore");
    }

    /**
     * @return string[]
     */
    public static function getDependencies()
    {
        return [
            Install::class,
            UpgradeAttributeElasticsearchcoreIgnore::class
        ];
    }

    /**
     * @return string[]
     */
    public function getAliases()
    {
        return [];
    }

    public function apply()
    {
        if (version_compare($this->dataVersion, self::version) >= 0) {
            $this->moduleDataSetup->getConnection()->startSetup();

            $oldIndexSettings = <<< CONFG
{"number_of_shards":1,"number_of_replicas":0,"analysis":{"analyzer":{"std":{"tokenizer":"standard","char_filter":"html_strip","filter":["standard","elision","asciifolding","lowercase","length"]},"keyword":{"tokenizer":"keyword","filter":["asciifolding","lowercase","length"]},"keyword_prefix":{"tokenizer":"keyword","filter":["asciifolding","lowercase","edge_ngram_front"]},"text_prefix":{"tokenizer":"standard","char_filter":"html_strip","filter":["standard","elision","asciifolding","lowercase","edge_ngram_front"]},"text_suffix":{"tokenizer":"standard","char_filter":"html_strip","filter":["standard","elision","asciifolding","lowercase","edge_ngram_back"]}},"filter":{"edge_ngram_front":{"type":"edgeNGram","min_gram":1,"max_gram":20,"side":"front"},"edge_ngram_back":{"type":"edgeNGram","min_gram":1,"max_gram":20,"side":"back"},"length":{"type":"length","min":1,"min_subword_size":1}}}}
CONFG;

            $newIndexSettings = <<< CONFIG
{
   "number_of_shards": 1,
   "number_of_replicas": 0,
   "analysis": {
       "analyzer": {
           "std": {
               "tokenizer": "standard",
               "char_filter": "html_strip",
               "filter": ["standard", "elision", "asciifolding", "lowercase", "length"]
           },
           "keyword": {
               "tokenizer": "keyword",
               "filter": ["asciifolding", "lowercase", "length"]
           },
           "keyword_prefix": {
               "tokenizer": "keyword",
               "filter": ["asciifolding", "lowercase", "edge_ngram_front"]
           },
           "text_prefix": {
               "tokenizer": "standard",
               "char_filter": "html_strip",
               "filter": ["standard", "elision", "asciifolding", "lowercase", "edge_ngram_front"]
           },
           "text_suffix": {
               "tokenizer": "standard",
               "char_filter": "html_strip",
               "filter": ["reverse","standard", "elision", "asciifolding", "lowercase", "edge_ngram_front","reverse"]
           },
           "sku_prefix": {
               "tokenizer": "whitespace",
               "filter": ["lowercase", "edge_ngram_front"]
           },
           "sku_suffix": {
               "tokenizer": "whitespace",
               "filter": ["reverse","lowercase", "edge_ngram_front","reverse"]
           },
           "name_prefix": {
               "tokenizer": "whitespace",
               "filter": ["lowercase", "edge_ngram_front"]
           },
           "name_suffix": {
               "tokenizer": "whitespace",
               "filter": ["reverse","lowercase", "edge_ngram_front","reverse"]
           }
       },
       "filter": {
           "edge_ngram_front": {
               "type": "edge_ngram",
               "min_gram": 3,
               "max_gram": 20,
               "side": "front"
           },
           "edge_ngram_back": {
               "type": "edge_ngram",
               "min_gram": 3,
               "max_gram": 20,
               "side": "back"
           },
           "length": {
               "type": "length",
               "min": 1,
               "min_subword_size": 1
           }
       }
   }
}
CONFIG;

            $currentIndexSettings = $this->framework->getStoreConfig("wyomind_elasticsearchcore/configuration/index_settings");
            $currentIndexSettings = preg_replace("/\s+/", "", (string)$currentIndexSettings);
            if ($oldIndexSettings == $currentIndexSettings) {
                $this->framework->setStoreConfig("wyomind_elasticsearchcore/configuration/index_settings", $newIndexSettings);
            }

            $this->moduleDataSetup->getConnection()->endSetup();
        }
    }


    /**
     * @return void
     */
    public function revert()
    {
        return;
    }
}
