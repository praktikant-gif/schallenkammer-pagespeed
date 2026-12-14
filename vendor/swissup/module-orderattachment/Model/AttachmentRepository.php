<?php

namespace Swissup\Orderattachment\Model;

use Swissup\Orderattachment\Api\AttachmentRepositoryInterface;
use Swissup\Orderattachment\Api\Data\AttachmentInterface;
use Swissup\Orderattachment\Api\Data\AttachmentInterfaceFactory;
use Swissup\Orderattachment\Api\Data\AttachmentSearchResultsInterfaceFactory;
use Magento\Framework\Api\DataObjectHelper;
use Magento\Framework\Api\SortOrder;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Reflection\DataObjectProcessor;
use Swissup\Orderattachment\Model\ResourceModel\Attachment as ResourceAttachment;
use Swissup\Orderattachment\Model\ResourceModel\Attachment\CollectionFactory as AttachmentCollectionFactory;
use Magento\Store\Model\StoreManagerInterface;

class AttachmentRepository implements AttachmentRepositoryInterface
{
    private ResourceAttachment $resource;

    private AttachmentFactory $attachmentFactory;

    private AttachmentInterfaceFactory $dataAttachmentFactory;

    private AttachmentCollectionFactory $attachmentCollectionFactory;

    private AttachmentSearchResultsInterfaceFactory $searchResultsFactory;

    private DataObjectHelper $dataObjectHelper;

    private DataObjectProcessor $dataObjectProcessor;

    private StoreManagerInterface $storeManager;

    public function __construct(
        ResourceAttachment $resource,
        AttachmentFactory $attachmentFactory,
        AttachmentInterfaceFactory $dataAttachmentFactory,
        AttachmentCollectionFactory $attachmentCollectionFactory,
        AttachmentSearchResultsInterfaceFactory $searchResultsFactory,
        DataObjectHelper $dataObjectHelper,
        DataObjectProcessor $dataObjectProcessor,
        StoreManagerInterface $storeManager
    ) {
        $this->resource = $resource;
        $this->attachmentFactory = $attachmentFactory;
        $this->dataAttachmentFactory = $dataAttachmentFactory;
        $this->attachmentCollectionFactory = $attachmentCollectionFactory;
        $this->searchResultsFactory = $searchResultsFactory;
        $this->dataObjectHelper = $dataObjectHelper;
        $this->dataObjectProcessor = $dataObjectProcessor;
        $this->storeManager = $storeManager;
    }

    public function save(AttachmentInterface $attachment)
    {
        $storeId = $this->storeManager->getStore()->getId();
        $attachment->setStoreId($storeId);
        try {
            $this->resource->save($attachment);
        } catch (\Exception $exception) {
            throw new CouldNotSaveException(__($exception->getMessage()));
        }
        return $attachment;
    }

    public function getById($attachmentId)
    {
        $attachment = $this->attachmentFactory->create();
        $this->resource->load($attachment, $attachmentId);
        if (!$attachment->getId()) {
            throw new NoSuchEntityException(__('Attachment with id "%1" does not exist.', $attachmentId));
        }
        return $attachment;
    }

    public function getList(\Magento\Framework\Api\SearchCriteriaInterface $criteria)
    {
        $searchResults = $this->searchResultsFactory->create();
        $searchResults->setSearchCriteria($criteria);

        $collection = $this->attachmentCollectionFactory->create();
        foreach ($criteria->getFilterGroups() as $filterGroup) {
            foreach ($filterGroup->getFilters() as $filter) {
                if ($filter->getField() === 'store_id') {
                    $collection->addStoreFilter($filter->getValue(), false);
                    continue;
                }
                $condition = $filter->getConditionType() ?: 'eq';
                $collection->addFieldToFilter($filter->getField(), [$condition => $filter->getValue()]);
            }
        }

        $searchResults->setTotalCount($collection->getSize());
        $sortOrders = $criteria->getSortOrders();
        if ($sortOrders) {
            foreach ($sortOrders as $sortOrder) {
                $collection->addOrder(
                    $sortOrder->getField(),
                    ($sortOrder->getDirection() == SortOrder::SORT_ASC) ? 'ASC' : 'DESC'
                );
            }
        }

        $collection->setCurPage($criteria->getCurrentPage());
        $collection->setPageSize($criteria->getPageSize());
        $items = [];

        foreach ($collection as $itemModel) {
            $itemData = $this->dataAttachmentFactory->create();
            $this->dataObjectHelper->populateWithArray(
                $itemData,
                $itemModel->getData(),
                AttachmentInterface::class
            );
            $items[] = $this->dataObjectProcessor->buildOutputDataArray(
                $itemData,
                AttachmentInterface::class
            );
        }
        $searchResults->setItems($items);
        return $searchResults;
    }

    public function delete(AttachmentInterface $attachment)
    {
        try {
            $this->resource->delete($attachment);
        } catch (\Exception $exception) {
            throw new CouldNotDeleteException(__($exception->getMessage()));
        }
        return true;
    }

    public function deleteById($attachmentId)
    {
        return $this->delete($this->getById($attachmentId));
    }
}
