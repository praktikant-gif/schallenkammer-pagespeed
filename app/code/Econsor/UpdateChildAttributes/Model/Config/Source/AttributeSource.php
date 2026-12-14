<?php

namespace Econsor\UpdateChildAttributes\Model\Config\Source;

use Magento\Catalog\Model\Product;
use Magento\Eav\Api\AttributeRepositoryInterface;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Data\OptionSourceInterface;

class AttributeSource implements OptionSourceInterface
{
    /**
     * @var AttributeRepositoryInterface
     */
    protected $attributeRepository;
    /**
     * @var SearchCriteriaBuilder
     */
    protected $searchCriteriaBuilder;

    /**
     * AppointmentAttributes constructor.
     * @param AttributeRepositoryInterface $attributeRepository
     * @param SearchCriteriaBuilder $searchCriteriaBuilder
     */
    public function __construct(
        AttributeRepositoryInterface $attributeRepository,
        SearchCriteriaBuilder $searchCriteriaBuilder
    )
    {
        $this->attributeRepository = $attributeRepository;
        $this->searchCriteriaBuilder = $searchCriteriaBuilder;
    }

    /**
     * @return SearchCriteriaBuilder
     */
    public function getSearchCriteria()
    {
        return $this->searchCriteriaBuilder;
    }

    /**
     * @inheritDoc
     */
    public function toOptionArray()
    {
        $result = [];
        $attributes = $this->attributeRepository->getList(Product::ENTITY, $this->getSearchCriteria()->create());

        foreach ($attributes->getItems() as $item) {
            $result[] = [
                'value' => $item->getAttributeCode(),
                'label' => $item->getDefaultFrontendLabel()
            ];
        }

        return $result;
    }
}
