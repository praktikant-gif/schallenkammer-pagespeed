<?php

namespace CleverReach\CleverReachIntegration\Model\ResourceModel\AutomationEntity;

use CleverReach\CleverReachIntegration\Model\AutomationEntity;
use CleverReach\CleverReachIntegration\Model\ResourceModel\AutomationEntity as AutomationEntityResourceModel;
use Magento\Framework\Api\Search\AggregationInterface;
use Magento\Framework\Api\Search\SearchResultInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

/**
 * Class Collection
 *
 * @package CleverReach\CleverReachIntegration\Model\ResourceModel\AutomationEntity
 */
class Collection extends AbstractCollection implements SearchResultInterface
{
    /**
     * @var AggregationInterface
     */
    protected $aggregations;

    /**
     * Define resource model
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(
            AutomationEntity::class,
            AutomationEntityResourceModel::class
        );
    }

    /**
     * @inheritDoc
     *
     * @return void
     */

    protected function _initSelect()
    {
        $this->join('quote', 'entity_id=index_3', ['grand_total', 'quote_currency_code']);
        $this->addFieldToFilter('type', ['eq' => 'AutomationRecord']);

        parent::_initSelect();
    }

    /**
     * @inheritDoc
     *
     * @return AggregationInterface
     */
    public function getAggregations(): AggregationInterface
    {
        return $this->aggregations;
    }

    /**
     * @inheritDoc
     *
     * @param AggregationInterface $aggregations
     *
     * @return $this|Collection
     */
    public function setAggregations($aggregations): Collection
    {
        $this->aggregations = $aggregations;

        return $this;
    }

    /**
     * @inheritDoc
     */
    public function getSearchCriteria(): ?\Magento\Framework\Api\Search\SearchCriteriaInterface
    {
        return null;
    }

    /**
     * @inheritDoc
     *
     * @param SearchCriteriaInterface $searchCriteria
     *
     * @return $this|Collection
     */
    public function setSearchCriteria(SearchCriteriaInterface $searchCriteria): Collection
    {
        return $this;
    }

    /**
     * @inheritDoc
     *
     * @return int
     */
    public function getTotalCount(): int
    {
        return $this->getSize();
    }

    /**
     * @inheirtDoc
     *
     * @param int $totalCount
     *
     * @return Collection
     */
    public function setTotalCount($totalCount): Collection
    {
        return $this;
    }

    /**
     * @inheritDoc
     *
     * @param mixed[]|null $items
     *
     * @return $this|Collection
     */
    public function setItems(array $items = null): Collection
    {
        return $this;
    }
}
