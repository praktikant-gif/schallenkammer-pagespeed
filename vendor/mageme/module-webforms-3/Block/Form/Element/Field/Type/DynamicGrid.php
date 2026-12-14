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

namespace MageMe\WebForms\Block\Form\Element\Field\Type;

use MageMe\WebForms\Block\Form\Element\Field\AbstractField;

class DynamicGrid extends AbstractField
{
    /**
     * @inheritdoc
     */
    protected $_template = self::TEMPLATE_PATH . 'dynamic_grid.phtml';

    /**
     * @return array
     */
    public function getColumns(): array
    {
        return $this->getField()->getColumns(true);
    }

    /**
     * @return int
     */
    public function getStartRows(): int
    {
        return $this->getField()->getMinRows();
    }

    /**
     * @return int
     */
    public function getMinRows(): int
    {
        return $this->getField()->getMinRows();
    }

    /**
     * @return int
     */
    public function getMaxRows(): int
    {
        return $this->getField()->getMaxRows();
    }

    /**
     * @return string
     */
    public function getAddItemButtonText(): string
    {
        return $this->getField()->getAddItemButtonText();
    }
}
