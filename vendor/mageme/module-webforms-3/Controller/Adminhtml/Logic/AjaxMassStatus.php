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

namespace MageMe\WebForms\Controller\Adminhtml\Logic;


use MageMe\WebForms\Api\Data\FormInterface;
use MageMe\WebForms\Api\Data\LogicInterface;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Phrase;

class AjaxMassStatus extends AbstractAjaxLogicMassAction
{
    const ACTION = 'update';

    /**
     * @inheritDoc
     * @throws NoSuchEntityException
     * @throws CouldNotSaveException
     */
    protected function action(AbstractDb $collection): Phrase
    {
        $newStatus = (bool)$this->getRequest()->getParam('status');
        $defaultFilter = $this->getDefaultFilter(LogicInterface::FIELD_ID);
        if ($defaultFilter) {
            $collection->addFieldToFilter(LogicInterface::FIELD_ID, $defaultFilter);
        } else {
            $defaultFilter = $this->getDefaultFilter(FormInterface::ID);
            if ($defaultFilter) {
                $collection->addFieldToFilter(FormInterface::ID, $defaultFilter);
            }
        }
        foreach ($collection as $item) {
            $model = $this->repository->getById($item->getId());
            $model->setIsActive($newStatus);
            $this->repository->save($model);
        }
        return __('A total of %1 record(s) have been updated.', $collection->getSize());
    }
}
