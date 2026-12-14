<?php
/**
 * MageMe
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the MageMe.com license that is
 * available through the world-wide-web at this URL:
 * https://mageme.com/license
 *
 * DISCLAIMER
 *
 * Do not edit or add to this file if you wish to upgrade this extension to a newer
 * version in the future.
 *
 * Copyright (c) MageMe (https://mageme.com)
 **/

namespace MageMe\WebForms\Observer;

use MageMe\WebForms\Api\Data\ResultInterface;
use MageMe\WebForms\Api\ResultRepositoryInterface;
use MageMe\WebForms\Helper\ConfigHelper;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Exception\LocalizedException;

class CustomerDeleteBeforeObserver implements ObserverInterface
{
    /**
     * @var ConfigHelper
     */
    protected $configHelper;

    /**
     * @var ResultRepositoryInterface
     */
    protected $resultRepository;

    /**
     * @param ResultRepositoryInterface $resultRepository
     * @param ConfigHelper $configHelper
     */
    public function __construct(
        ResultRepositoryInterface $resultRepository,
        ConfigHelper $configHelper
    )
    {
        $this->configHelper     = $configHelper;
        $this->resultRepository = $resultRepository;
    }

    /**
     * @inheritDoc
     * @throws LocalizedException
     */
    public function execute(Observer $observer)
    {
        /** @noinspection PhpUndefinedMethodInspection */
        $customer = $observer->getCustomer();

        /** @var ResultInterface[] $results */
        $results  = $this->resultRepository->getListByCustomerId($customer->getId())->getItems();
        $isPurged = $this->configHelper->getCleanupPurgeDataOnAccountDelete();
        if ($isPurged) {
            foreach ($results as $result) {
                $this->resultRepository->delete($result);
            }
        } else {
            foreach ($results as $result) {
                $result->setCustomerId(null);
                $this->resultRepository->save($result);
            }
        }
    }
}