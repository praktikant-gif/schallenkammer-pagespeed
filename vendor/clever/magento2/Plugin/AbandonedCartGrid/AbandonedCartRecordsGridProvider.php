<?php

namespace CleverReach\CleverReachIntegration\Plugin\AbandonedCartGrid;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Entities\AutomationRecord;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Interfaces\CartAutomationService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Configuration\Configuration;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Utility\IndexHelper;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Ui\DataProvider\AbandonedCartRecordsProvider;
use Magento\Framework\Api\Filter;
use Magento\Framework\Api\Search\FilterGroup;
use Magento\Framework\Api\SortOrder;
use Magento\Framework\Exception\InputException;

/**
 * Class AbandonedCartRecordsGridProvider
 *
 * @package CleverReach\CleverReachIntegration\Plugin\AbandonedCartGrid
 */
class AbandonedCartRecordsGridProvider
{
    /**
     * @param AbandonedCartRecordsProvider $subject
     *
     * @return AbandonedCartRecordsProvider
     *
     * @throws InputException
     */
    public function beforeGetSearchResult(AbandonedCartRecordsProvider $subject): AbandonedCartRecordsProvider
    {
        $indexMap = IndexHelper::mapFieldsToIndexes(new AutomationRecord());
        $criteria = $subject->getSearchCriteria();
        if ($sortOrders = $criteria->getSortOrders()) {
            $this->transformOrderBy($sortOrders, $indexMap);
        }

        if ($filterGroups = $criteria->getFilterGroups()) {
            $this->transformFilters($filterGroups, $indexMap);
        }

        return $subject;
    }

    /**
     * @param SortOrder[] $sortOrders
     * @param mixed[] $indexMap
     *
     * @return void
     *
     * @throws InputException
     */
    private function transformOrderBy(array $sortOrders, array $indexMap): void
    {
        foreach ($sortOrders as $sortOrder) {
            $field = $sortOrder->getField();
            if ($field && array_key_exists($field, $indexMap)) {
                $sortOrder->setField('index_' . $indexMap[$sortOrder->getField()]);
            }

            if ($field === 'amount') {
                $sortOrder->setField('grand_total');
            }
        }
    }

    /**
     * @param FilterGroup[] $filtersGroups
     *
     * @param mixed[] $indexMap
     */
    private function transformFilters(array $filtersGroups, array $indexMap): void
    {
        foreach ($filtersGroups as $filterGroup) {
            $filters = $filterGroup->getFilters();
            foreach ($filters as $filter) {
                $field = $filter->getField();
                if ($field === 'store_id') {
                    $filter->setField('automationId');
                }

                if (!array_key_exists($filter->getField(), $indexMap)) {
                    continue;
                }

                $this->transformFilter($filter, $indexMap);
            }
        }
    }

    /**
     * @param Filter $filter
     *
     * @param mixed[] $indexMap
     */
    private function transformFilter(Filter $filter, array $indexMap): void
    {
        $field = $filter->getField();
        $value = $filter->getValue();
        if (in_array($field, ['scheduledTime', 'sentTime'])) {
            /** @var \DateTime $dateTime */
            $dateTime = \DateTime::createFromFormat('Y-m-d H:i:s', $value);
            $filter->setValue((string)$dateTime->getTimestamp());
        }

        if ($field === 'email') {
            $filter->setValue('%' . $value . '%');
            $filter->setConditionType('like');
        }

        if ($field === 'automationId' && $automationId = $this->getCartAutomationFilter($value)) {
            $filter->setValue((string)$automationId);
        }

        $filter->setField('index_' . $indexMap[$field]);
    }

    /**
     * @param mixed $storeId
     *
     * @return int|null
     */
    private function getCartAutomationFilter($storeId): ?int
    {
        /** @var Configuration $configService */
        $configService = ServiceRegister::getService(Configuration::CLASS_NAME);
        $storeId = $configService->getIntegrationName() . ' - ' . $storeId;
        /** @var CartAutomationService $cartAutomationService */
        $cartAutomationService = ServiceRegister::getService(CartAutomationService::CLASS_NAME);
        $automations = $cartAutomationService->findBy(['storeId' => $storeId]);

        return !empty($automations[0]) ? $automations[0]->getId() : null;
    }
}
