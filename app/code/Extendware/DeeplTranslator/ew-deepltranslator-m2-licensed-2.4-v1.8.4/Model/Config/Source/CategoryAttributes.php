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

use Magento\Catalog\Api\CategoryAttributeRepositoryInterface;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Option\ArrayInterface;

class CategoryAttributes implements ArrayInterface
{
    /**
     * @var CategoryAttributeRepositoryInterface
     */
    protected $_attributeRepository;
    /**
     * @var SearchCriteriaBuilder
     */
    protected $_searchCriteriaBuilder;

    /**
     * @param CategoryAttributeRepositoryInterface $attributeRepository
     * @param SearchCriteriaBuilder $searchCriteriaBuilder
     */
    public function __construct(
        CategoryAttributeRepositoryInterface $attributeRepository,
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
        $categoryFilter = $this->_searchCriteriaBuilder
            ->addFilter('frontend_input', ['text', 'textarea'], 'in')
            ->addFilter('is_global', 0)
            ->create();
        $catAttributes = $this->_attributeRepository->getList($categoryFilter)->getItems();

        foreach ($catAttributes as $catAttribute) {
            $options[] = [
                'value' => $catAttribute->getAttributeCode(),
                'label' => $catAttribute->getFrontendLabel(),
            ];
        }

        return $options;
    }
}
