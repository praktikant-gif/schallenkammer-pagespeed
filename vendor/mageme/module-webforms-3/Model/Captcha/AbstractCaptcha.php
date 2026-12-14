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

use MageMe\WebForms\Api\Utility\Captcha\CaptchaBlockInterface;
use MageMe\WebForms\Api\Utility\Captcha\CaptchaInterface;
use MageMe\WebForms\Api\Utility\Captcha\CaptchaRendererInterface;
use MageMe\WebForms\Helper\ConfigHelper;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\HTTP\Client\Curl;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Magento\Store\Model\StoreManagerInterface;

abstract class AbstractCaptcha extends DataObject implements CaptchaInterface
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
     * @var CaptchaRendererInterface
     */
    protected $captchaRenderer;
    /**
     * @var CaptchaBlockInterface
     */
    protected $captchaBlock;

    /**
     * @param CaptchaBlockInterface $captchaBlock
     * @param CaptchaRendererInterface $captchaRenderer
     * @param Context $context
     * @param array $data
     */
    public function __construct(
        CaptchaBlockInterface    $captchaBlock,
        CaptchaRendererInterface $captchaRenderer,
        Context                  $context,
        array $data = []
    )
    {
        parent::__construct($data);
        $this->curl            = $context->getCurl();
        $this->remoteAddress   = $context->getRemoteAddress();
        $this->configHelper    = $context->getConfigHelper();
        $this->storeManager    = $context->getStoreManager();
        $this->captchaRenderer = $captchaRenderer;
        $this->captchaBlock    = $captchaBlock;
    }

    /**
     * @inheritDoc
     */
    public function getValidationFailureMessage(): string
    {
        return 'Captcha verification failed.';
    }

    /**
     * @inheritDoc
     */
    public function getTechnicalFailureMessage(): string
    {
        return 'Something went wrong with captcha. Please contact the store owner.';
    }

    /**
     * @inheritDoc
     */
    public function getCaptchaRenderer(): CaptchaRendererInterface
    {
        return $this->captchaRenderer->setCaptcha($this);
    }

    /**
     * @inheritDoc
     */
    public function getCaptchaBlock(): CaptchaBlockInterface
    {
        return $this->captchaBlock->setCaptcha($this);
    }

    /**
     * @param string $url
     * @return string
     */
    protected function getCurlData(string $url): string
    {
        $this->curl->setOption(CURLOPT_URL, $url);
        $this->curl->setOption(CURLOPT_RETURNTRANSFER, 1);
        $this->curl->setOption(CURLOPT_TIMEOUT, 10);
        $this->curl->setOption(CURLOPT_SSL_VERIFYPEER, 0);
        $this->curl->setOption(CURLOPT_SSL_VERIFYHOST, 0);
        $this->curl->setOption(CURLOPT_USERAGENT,
            "Mozilla/5.0 (Windows; U; Windows NT 6.1; en-US; rv:1.9.2.16) Gecko/20110319 Firefox/3.6.16");
        $this->curl->get($url);
        return $this->curl->getBody();
    }

    /**
     * @param string $url
     * @param string|array $params
     * @param array $headers
     * @return string
     */
    protected function postCurlData(string $url, $params, $headers = []): string
    {
        $this->curl->setHeaders($headers);
        $this->curl->setOption(CURLOPT_URL, $url);
        $this->curl->setOption(CURLOPT_RETURNTRANSFER, 1);
        $this->curl->setOption(CURLOPT_TIMEOUT, 10);
        $this->curl->setOption(CURLOPT_SSL_VERIFYPEER, 0);
        $this->curl->setOption(CURLOPT_SSL_VERIFYHOST, 0);
        $this->curl->setOption(CURLOPT_USERAGENT,
            "Mozilla/5.0 (Windows; U; Windows NT 6.1; en-US; rv:1.9.2.16) Gecko/20110319 Firefox/3.6.16");
        $this->curl->post($url, $params);
        return $this->curl->getBody();
    }

    /**
     * @return int|null
     */
    protected function getStoreId(): ?int
    {
        try {
            return $this->storeManager->getStore()->getId();
        } catch (NoSuchEntityException $e) {
            return null;
        }
    }
}