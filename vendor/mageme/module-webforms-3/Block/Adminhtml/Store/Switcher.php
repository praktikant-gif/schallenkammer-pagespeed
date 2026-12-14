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

namespace MageMe\WebForms\Block\Adminhtml\Store;

use MageMe\WebForms\Api\Data\LogicInterface;

class Switcher extends \Magento\Backend\Block\Store\Switcher
{
    /**
     * @inheritDoc
     */
    public function getWebsites()
    {
        if (!$this->getRequest()->getParam(LogicInterface::ID)) {
            return [];
        }
        return parent::getWebsites();
    }
}