<?php

namespace Wyomind\ElasticsearchLayeredNavigation\Plugin\ElasticsearchCore\Model\Indexer;

use Wyomind\ElasticsearchLayeredNavigation\Helper\Config;
class Product
{
	public $configHelper;
	
    public function __construct(\Wyomind\ElasticsearchLayeredNavigation\Helper\Delegate $wyomind)
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
    }
    public function afterGetIndexableAttributes($subject, $result)
    {
        $fromELSLN = $this->configHelper->getFilterableAttributesSimple();
        $fromELSLN = array_unique($fromELSLN);
        foreach ($fromELSLN as $attribute) {
            //if (isset($result[$attribute])/* && !isset($result[$attribute]['comment'])*/) {
            $result[$attribute]['comment'][] = __('Used with Advanced Layered Navigation');
            //}
        }
        return $result;
    }
}