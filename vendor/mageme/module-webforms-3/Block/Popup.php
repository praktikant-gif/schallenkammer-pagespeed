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

namespace MageMe\WebForms\Block;

use Magento\Framework\View\Element\Template;

class Popup extends Template
{
    protected $_template = 'popup.phtml';

    public function setContainerId(string $containerId): self
    {
        $this->setData('container_id', $containerId);
        return $this;
    }

    public function getContainerId(): string
    {
        return (string)$this->getData('container_id');
    }

    public function setCssClass(string $cssClass): self
    {
        $this->setData('css_class', $cssClass);
        return $this;
    }

    public function getCssClass(): string
    {
        return (string)$this->getData('css_class');
    }

    public function setTitle(string $title): self
    {
        $this->setData('title', $title);
        return $this;
    }

    public function getTitle(): string
    {
        return (string)$this->getData('title');
    }
}