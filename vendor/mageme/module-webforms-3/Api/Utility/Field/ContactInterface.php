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

namespace MageMe\WebForms\Api\Utility\Field;


use MageMe\WebForms\Api\Data\FieldInterface;
use MageMe\WebForms\Api\Data\ResultInterface;

interface ContactInterface
{
    /**
     * Get contact array
     *
     * @param string $value
     * @return array
     */
    public function getContactArray(string $value): array;

    /**
     * Send email notification
     *
     * @param ResultInterface $result
     * @return FieldInterface
     */
    public function sendContactNotification(ResultInterface $result): FieldInterface;
}
