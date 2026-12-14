<?php

declare(strict_types=1);

/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Product Attachments Base for Magento 2
 */

namespace Amasty\ProductAttachment\Model\Customer;

use Magento\Authorization\Model\UserContextInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Model\Group;
use Magento\Customer\Model\Session;
use Magento\Framework\App\State;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Psr\Log\LoggerInterface;

class CustomerGroupIdProvider
{
    private const WEB_API_AREAS = ['webapi_rest', 'webapi_soap'];

    /**
     * @var int|null
     */
    private ?int $customerGroupId = null;

    public function __construct(
        private readonly Session $customerSession,
        private readonly UserContextInterface $userContext,
        private readonly CustomerRepositoryInterface $customerRepository,
        private readonly State $appState,
        private readonly LoggerInterface $logger
    ) {
    }

    public function getGroupId(): int
    {
        if ($this->customerGroupId === null) {
            $this->customerGroupId = $this->resolveGroupId();
        }

        return $this->customerGroupId;
    }

    private function resolveGroupId(): int
    {
        try {
            if (in_array($this->appState->getAreaCode(), self::WEB_API_AREAS, true)) {
                return $this->getWebApiCustomerGroupId();
            }

            return $this->getSessionCustomerGroupId();
        } catch (\Exception $e) {
            $this->logger->critical($e->getMessage());
        }

        return Group::NOT_LOGGED_IN_ID;
    }

    private function getWebApiCustomerGroupId(): int
    {
        try {
            if ($this->userContext->getUserType() === UserContextInterface::USER_TYPE_CUSTOMER) {
                $customerId = $this->userContext->getUserId();
                if ($customerId) {
                    return (int)$this->customerRepository->getById($customerId)->getGroupId();
                }
            }
        } catch (NoSuchEntityException $e) {
            return Group::NOT_LOGGED_IN_ID;
        }

        return Group::NOT_LOGGED_IN_ID;
    }

    private function getSessionCustomerGroupId(): int
    {
        try {
            //can't use getCustomerGroupId directly because of 2.4.9 plugin
            //@see \Magento\Customer\Plugin\Model\SessionPlugin::aroundGetCustomerGroupId
            $customerData = $this->customerSession->getCustomerData();
            if ($customerData) {
                return (int)$customerData->getGroupId();
            }

            return (int)$this->customerSession->getCustomerGroupId();
        } catch (LocalizedException $e) {
            return Group::NOT_LOGGED_IN_ID;
        }

        return Group::NOT_LOGGED_IN_ID;
    }
}
