<?php
/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */

namespace Wyomind\ElasticsearchCore\Plugin\Config\Model\Config\Structure\Element;

use Magento\Config\Model\Config\Structure\Element\Section as ElementSection;
use Wyomind\ElasticsearchCore\Helper\IndexerFactory;

/**
 * Class Section
 * @package Wyomind\ElasticsearchCore\Plugin\Config\Model\Config\Structure\Element
 * 
 */
class Section
{
    /**
     * @var IndexerFactory
     */
    protected $_indexerHelperFactory = null;

    /**
     * @param IndexerFactory $indexerHelperFactory
     */
    public function __construct(
        IndexerFactory $indexerHelperFactory
    ) {
    
        $this->_indexerHelperFactory = $indexerHelperFactory;
    }

    /**
     * Add dynamic types settings group
     *
     * @param ElementSection $subject
     * @param callable $proceed
     * @param array $data
     * @param $scope
     * @return mixed
     */
    public function aroundSetData(ElementSection $subject, callable $proceed, array $data, $scope)
    {
        // This method runs for every section. Add a condition to check for the one to which we are interested in adding groups
        if ($data['id'] == 'wyomind_elasticsearchcore') {
            $data['children']['types'] = $this->_indexerHelperFactory->create()->getDynamicTypes();
        }


        return $proceed($data, $scope);
    }
}
