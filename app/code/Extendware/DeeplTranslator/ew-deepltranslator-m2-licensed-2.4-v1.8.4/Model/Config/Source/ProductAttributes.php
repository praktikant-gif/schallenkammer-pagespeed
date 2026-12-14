<?php
/*
 * web-vision GmbH
 * Do not edit or add to this file if you wish to upgrade Magento to newer
 * versions in the future. If you wish to customize Magento for your
 * needs please refer to https://www.web-vision.de for more information.
 * @category    Extendware
 * @copyright   Copyright (c) 2001-2022 web-vision GmbH (https://www.web-vision.de)
 * @author      Parth Trivedi <parth@web-vision.de>
 */

namespace Extendware\DeeplTranslator\Model\Config\Source;

use Magento\Catalog\Api\ProductAttributeRepositoryInterface;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Option\ArrayInterface;

class ProductAttributes implements ArrayInterface
{
    /**
     * @var ProductAttributeRepositoryInterface
     */
    protected $_attributeRepository;
    /**
     * @var SearchCriteriaBuilder
     */
    protected $_searchCriteriaBuilder;

    /**
     * @param ProductAttributeRepositoryInterface $attributeRepository
     * @param SearchCriteriaBuilder $searchCriteriaBuilder
     */
    public function __construct(
        ProductAttributeRepositoryInterface $attributeRepository,
        SearchCriteriaBuilder $searchCriteriaBuilder
    ) {
        $this->_attributeRepository = $attributeRepository;
        $this->_searchCriteriaBuilder = $searchCriteriaBuilder;
    }

    /**
     * @return array
     */
    public function toOptionArray()
    {
        $options = [];
        $productFilter = $this->_searchCriteriaBuilder
            ->addFilter('frontend_input', ['text', 'textarea'], 'in')
            ->addFilter('is_global', 0)
            ->create();

        $productAttributes = $this->_attributeRepository->getList($productFilter)->getItems();
        foreach ($productAttributes as $productAttribute) {
            $options[] = [
                'value' => $productAttribute->getAttributeCode(),
                'label' => $productAttribute->getFrontendLabel(),
            ];
        }

        // Add the additional custom option
        $options[] = [
            'value' => 'ext_custom_option',
            'label' => 'Custom Option',
        ];

        return $options;
    }
}
