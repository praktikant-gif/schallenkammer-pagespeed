<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\Tag;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Tag\Special\Buyer;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Tag\Special\Contact;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Tag\Special\Subscriber;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Tag\Tag;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Tag\Contracts\TagService as TagServiceInterface;
use Magento\Customer\Model\Group;
use Magento\Customer\Model\ResourceModel\Group\CollectionFactory as CustomerGroupFactory;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use Magento\Store\Model\Group as StoreGroup;
use Magento\Store\Model\ResourceModel\Group\CollectionFactory as StoreGroupFactory;
use Magento\Store\Model\ResourceModel\Store\CollectionFactory as StoreFactory;
use Magento\Store\Model\ResourceModel\Website\CollectionFactory as WebsiteFactory;
use Magento\Store\Model\Store;
use Magento\Store\Model\Website;

/**
 * Class TagService
 *
 * @package CleverReach\CleverReachIntegration\Services\BusinessLogic
 */
class TagService implements TagServiceInterface
{
    public const CLASS_NAME = __CLASS__;
    public const SOURCE = 'Magento';
    public const WEBSITE_TAG = 'Website';
    public const STORE_TAG = 'StoreView';
    public const STORE_GROUP_TAG = 'Store';
    public const CUSTOMER_GROUP_TAG = 'Group';

    /**
     * @var WebsiteFactory $websiteFactory
     */
    private $websiteFactory;

    /**
     * @var StoreGroupFactory $storeGroupFactory
     */
    private $storeGroupFactory;

    /**
     * @var StoreFactory $storeFactory
     */
    private $storeFactory;

    /**
     * @var CustomerGroupFactory $customerGroupFactory
     */
    private $customerGroupFactory;

    /**
     * TagService constructor.
     *
     * @param WebsiteFactory $websiteFactory
     * @param StoreGroupFactory $storeGroupFactory
     * @param StoreFactory $storeFactory
     * @param CustomerGroupFactory $customerGroupFactory
     */
    public function __construct(
        WebsiteFactory $websiteFactory,
        StoreGroupFactory $storeGroupFactory,
        StoreFactory $storeFactory,
        CustomerGroupFactory $customerGroupFactory
    ) {
        $this->websiteFactory = $websiteFactory;
        $this->storeGroupFactory = $storeGroupFactory;
        $this->storeFactory = $storeFactory;
        $this->customerGroupFactory = $customerGroupFactory;
    }

    /**
     * @inheridoc
     */
    public function getTags(): array
    {
        return array_merge($this->getSpecialTags(), $this->getOriginTags());
    }

    /**
     * @inheridoc
     */
    public function getSpecialTags(): array
    {
        return [
            new Buyer(self::SOURCE),
            new Contact(self::SOURCE),
            new Subscriber(self::SOURCE),
        ];
    }

    /**
     * @inheridoc
     */
    public function getOriginTags(): array
    {
        $customerGroups = $this->formatTags($this->customerGroupFactory->create(), self::CUSTOMER_GROUP_TAG);
        $websites = $this->formatTags($this->websiteFactory->create(), self::WEBSITE_TAG);
        $stores = $this->formatTags($this->storeFactory->create(), self::STORE_TAG);
        $storeGroups = $this->formatTags($this->storeGroupFactory->create(), self::STORE_GROUP_TAG);

        return array_merge($customerGroups, $websites, $stores, $storeGroups);
    }

    /**
     * @inheridoc
     *
     * @param mixed $storeId
     * @param mixed $groupId
     *
     * @return mixed[]
     */
    public function getCommonTags($storeId, $groupId = null): array
    {
        $storeFactory = $this->storeFactory->create()
            ->addFieldToFilter('store_id', $storeId);

        /** @var Store $store */
        $store = $storeFactory->getFirstItem();

        $stores = $this->getTagsByStore($storeId);
        $storeGroups = $this->getTagsByStoreGroup($store->getGroupId());
        $websites = $this->getTagsByWebsite($store->getWebsiteId());

        if ($groupId !== null) {
            $customerGroupFactory = $this->customerGroupFactory->create()
                ->addFieldToFilter('customer_group_id', $groupId);

            $customerGroups = $this->formatTags($customerGroupFactory, self::CUSTOMER_GROUP_TAG);

            return array_merge($customerGroups, $stores, $storeGroups, $websites);
        }

        return array_merge($stores, $storeGroups, $websites);
    }

    /**
     * Repacks entities into core Tag objects
     *
     * @param AbstractCollection $sourceTags
     * @param string $tagType
     *
     * @return Tag[]
     */
    private function formatTags(AbstractCollection $sourceTags, string $tagType): array
    {
        $tagCollection = [];
        /** @var Website|Group|StoreGroup|Store $sourceTag */
        foreach ($sourceTags as $sourceTag) {
            $tagName = $this->getTagName($sourceTag);

            if (!empty($tagName)) {
                $tag = new Tag(self::SOURCE, $tagName);
                $tag->setType($tagType);
                $tagCollection[] = $tag;
            }
        }

        return $tagCollection;
    }

    /**
     * @inheridoc
     *
     * @param mixed $websiteId
     *
     * @return mixed[]
     */
    public function getTagsByWebsite($websiteId): array
    {
        $websiteCollection = $this->websiteFactory->create()
            ->addFieldToFilter('website_id', $websiteId);

        return $this->formatTags($websiteCollection, self::WEBSITE_TAG);
    }

    /**
     * @inheridoc
     *
     * @param mixed $storeGroupId
     *
     * @return mixed[]
     */
    public function getTagsByStoreGroup($storeGroupId): array
    {
        $storeGroupCollection = $this->storeGroupFactory->create()
            ->addFieldToFilter('group_id', $storeGroupId);

        return $this->formatTags($storeGroupCollection, self::STORE_GROUP_TAG);
    }

    /**
     * @inheridoc
     *
     * @param mixed $storeGroupId
     *
     * @return mixed[]
     */
    public function getStoreTagsByStoreGroup($storeGroupId): array
    {
        $storeCollection = $this->storeFactory->create()
            ->addFieldToFilter('group_id', $storeGroupId);

        return $this->formatTags($storeCollection, self::STORE_TAG);
    }

    /**
     * @inheridoc
     *
     * @param mixed $storeId
     *
     * @return mixed[]
     */
    public function getTagsByStore($storeId): array
    {
        $storeCollection = $this->storeFactory->create()
            ->addFieldToFilter('store_id', $storeId);

        return $this->formatTags($storeCollection, self::STORE_TAG);
    }

    /**
     * @inheridoc
     *
     * @param mixed $customerGroupId
     *
     * @return mixed[]
     */
    public function getTagsByCustomerGroup($customerGroupId): array
    {
        $customerGroupFactory = $this->customerGroupFactory->create()->addFieldToFilter(
            'customer_group_id',
            $customerGroupId
        );
        return $this->formatTags($customerGroupFactory, self::CUSTOMER_GROUP_TAG);
    }

    /**
     * @inheridoc
     *
     * @param mixed $websiteId
     *
     * @return mixed[]
     */
    public function getUnderlyingWebsiteTags($websiteId): array
    {
        $storeGroupCollection = $this->storeGroupFactory->create()->addFieldToFilter('website_id', $websiteId);
        $storeCollection = $this->storeFactory->create()->addFieldToFilter('website_id', $websiteId);

        $storeGroupsTags = $this->formatTags($storeGroupCollection, self::STORE_GROUP_TAG);
        $storeTags = $this->formatTags($storeCollection, self::STORE_TAG);

        return array_merge($storeGroupsTags, $storeTags);
    }

    /**
     * Returns tag name
     *
     * @param Website|Group|StoreGroup|Store $tag
     *
     * @return string
     */
    private function getTagName($tag): string
    {
        return $tag instanceof Group ? $tag->getCode() : $tag->getName();
    }
}
