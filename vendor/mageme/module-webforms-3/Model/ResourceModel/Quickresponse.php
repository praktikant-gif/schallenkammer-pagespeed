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

namespace MageMe\WebForms\Model\ResourceModel;

use MageMe\WebForms\Api\Data\QuickresponseInterface;

/**
 * Quickresponse resource model
 *
 */
class Quickresponse extends AbstractDb
{
    const DB_TABLE = 'mm_webforms_quickresponse';
    const ID_FIELD = QuickresponseInterface::ID;

    /**
     * @inheritdoc
     */
    protected $nullableFK = [
        QuickresponseInterface::QUICKRESPONSE_CATEGORY_ID
    ];
}
