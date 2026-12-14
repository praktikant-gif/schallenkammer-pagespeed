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

namespace MageMe\WebForms\Cron;

use MageMe\WebForms\Api\Data\ResultInterface;
use MageMe\WebForms\Api\ResultRepositoryInterface;
use MageMe\WebForms\Api\Utility\Field\ContactInterface;
use MageMe\WebForms\Helper\ConfigHelper;
use MageMe\WebForms\Mail\AdminNotification;
use MageMe\WebForms\Mail\CustomerNotification;
use MageMe\WebForms\Model\ResourceModel\Result\CollectionFactory;
use Magento\Framework\App\Area;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\MailException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\App\Emulation;

class Notification
{
    /**
     * @var CollectionFactory
     */
    private $collectionFactory;
    /**
     * @var AdminNotification
     */
    private $adminNotification;
    /**
     * @var CustomerNotification
     */
    private $customerNotification;
    /**
     * @var ConfigHelper
     */
    private $configHelper;
    /**
     * @var ResultRepositoryInterface
     */
    private $resultRepository;
    /**
     * @var Emulation
     */
    private $emulation;

    /**
     * @param CollectionFactory $collectionFactory
     * @param ResultRepositoryInterface $resultRepository
     * @param AdminNotification $adminNotification
     * @param CustomerNotification $customerNotification
     * @param ConfigHelper $configHelper
     * @param Emulation $emulation
     */
    public function __construct(
        CollectionFactory         $collectionFactory,
        ResultRepositoryInterface $resultRepository,
        AdminNotification         $adminNotification,
        CustomerNotification      $customerNotification,
        ConfigHelper              $configHelper,
        Emulation                 $emulation
    ) {
        $this->collectionFactory    = $collectionFactory;
        $this->resultRepository     = $resultRepository;
        $this->adminNotification    = $adminNotification;
        $this->customerNotification = $customerNotification;
        $this->configHelper         = $configHelper;
        $this->emulation            = $emulation;
    }

    /**
     * @throws NoSuchEntityException
     * @throws MailException
     * @throws LocalizedException
     */
    public function execute()
    {
        $collection = $this->collectionFactory->create()
            ->addFilter(ResultInterface::IS_NEED_NOTIFICATION, 1)
            ->setPageSize($this->configHelper->getEmailSendingLimit());

        foreach ($collection as $resultObj) {
            $result = $this->resultRepository->getById($resultObj->getId());

            $this->emulation->startEnvironmentEmulation($result->getStoreId(), Area::AREA_FRONTEND, true);

            $result->addFieldArray();
            $form                = $result->getForm();
            $fields_to_fieldsets = $result->getFieldsToFieldsets();

            // send admin notification
            if ($form->getIsAdminNotificationEnabled()) {
                $this->adminNotification->sendEmail($result);
            }

            // send customer notification
            if ($form->getIsCustomerNotificationEnabled()) {
                $this->customerNotification->sendEmail($result);
            }

            // send contact notification
            foreach ($fields_to_fieldsets as $fieldset) {

                foreach ($fieldset['fields'] as $field) {
                    if ($field instanceof ContactInterface) {
                        $field->sendContactNotification($result);
                    }
                }
            }
            $result->setIsNeedNotification(false);
            $this->resultRepository->save($result);

            $this->emulation->stopEnvironmentEmulation();
        }
    }
}
