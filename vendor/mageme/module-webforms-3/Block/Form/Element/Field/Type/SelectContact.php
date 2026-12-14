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


class SelectContact extends Select
{
    /**
     * Block's template
     * @var string
     */
    protected $_template = self::TEMPLATE_PATH . 'select_contact.phtml';

    /**
     * @param $value
     * @return array
     */
    public function getContactArray($value): array
    {
        return $this->field->getContactArray($value);
    }

    /**
     * @return bool
     */
    public function getIsShowSelectedValues(): bool
    {
        return $this->field->getIsShowSelectedValues();
    }
}
