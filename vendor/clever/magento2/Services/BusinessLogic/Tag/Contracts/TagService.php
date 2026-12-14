<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\Tag\Contracts;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Tag\Tag;

interface TagService
{
    /**
     * Get tags.
     *
     * @return Tag[]
     */
    public function getTags(): array;

    /**
     * Get list of special tags.
     *
     * @return mixed[]
     */
    public function getSpecialTags(): array;

    /**
     * Get list of origin tags.
     *
     * @return mixed[]
     */
    public function getOriginTags(): array;

    /**
     * Returns buyer tags for given storeId and groupId
     *
     * @param mixed $storeId
     * @param mixed $groupId
     *
     * @return mixed[]
     */
    public function getCommonTags($storeId, $groupId = null): array;

    /**
     * Returns tags by website id
     *
     * @param mixed $websiteId
     *
     * @return Tag[]
     */
    public function getTagsByWebsite($websiteId): array;

    /**
     * Returns tags by store group
     *
     * @param mixed $storeGroupId
     *
     * @return Tag[]
     */
    public function getTagsByStoreGroup($storeGroupId): array;

    /**
     * Returns store tags by store group
     *
     * @param mixed $storeGroupId
     *
     * @return Tag[]
     */
    public function getStoreTagsByStoreGroup($storeGroupId): array;

    /**
     * Returns tags by store
     *
     * @param mixed $storeId
     *
     * @return Tag[]
     */
    public function getTagsByStore($storeId): array;

    /**
     * Returns tags by customer group
     *
     * @param mixed $customerGroupId
     *
     * @return Tag[]
     */
    public function getTagsByCustomerGroup($customerGroupId): array;

    /**
     * Returns website underlying tags (storeGroup and store tags)
     *
     * @param mixed $websiteId
     *
     * @return Tag[]
     */
    public function getUnderlyingWebsiteTags($websiteId): array;
}
