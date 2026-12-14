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

namespace MageMe\WebForms\Model\Captcha;

use MageMe\WebForms\Helper\ConfigHelper;
use Magento\Framework\HTTP\Client\Curl;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Magento\Store\Model\StoreManagerInterface;

class Context
{
    /**
     * @var Curl
     */
    protected $curl;
    /**
     * @var RemoteAddress
     */
    protected $remoteAddress;
    /**
     * @var ConfigHelper
     */
    protected $configHelper;
    /**
     * @var StoreManagerInterface
     */
    protected $storeManager;

    /**
     * @param StoreManagerInterface $storeManager
     * @param ConfigHelper $configHelper
     * @param RemoteAddress $remoteAddress
     * @param Curl $curl
     */
    public function __construct(
        StoreManagerInterface $storeManager,
        ConfigHelper          $configHelper,
        RemoteAddress         $remoteAddress,
        Curl                  $curl
    ) {
        $this->configHelper  = $configHelper;
        $this->remoteAddress = $remoteAddress;
        $this->curl          = $curl;
        $this->storeManager  = $storeManager;
    }

    /**
     * @return Curl
     */
    public function getCurl(): Curl
    {
        return $this->curl;
    }

    /**
     * @return RemoteAddress
     */
    public function getRemoteAddress(): RemoteAddress
    {
        return $this->remoteAddress;
    }

    /**
     * @return ConfigHelper
     */
    public function getConfigHelper(): ConfigHelper
    {
        return $this->configHelper;
    }

    /**
     * @return StoreManagerInterface
     */
    public function getStoreManager(): StoreManagerInterface
    {
        return $this->storeManager;
    }
}