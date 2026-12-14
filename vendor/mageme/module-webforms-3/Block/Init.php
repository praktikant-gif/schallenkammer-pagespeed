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

class Init extends \MageMe\Core\Block\Init
{
    /**
     * @var string
     */
    protected $_template = 'MageMe_WebForms::init.phtml';

    /**
     * @var string
     */
    protected $registryBlockName = 'webforms_init_block';
}