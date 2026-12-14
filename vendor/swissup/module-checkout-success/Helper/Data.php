<?php

namespace Swissup\CheckoutSuccess\Helper;

use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;

class Data extends AbstractHelper
{
    /**
     * @var array
     */
    private $modules = ['checkout' => 'onepage/success'];

    /**
     * @var \Magento\Framework\App\Config\ValueInterface
     */
    private $configModel;

    /**
     * @param \Magento\Framework\App\Config\ValueInterface $configModel
     * @param Context                                      $context
     */
    public function __construct(
        \Magento\Framework\App\Config\ValueInterface $configModel,
        Context $context
    ) {
        $this->configModel = $configModel;
        parent::__construct($context);
    }

    /**
     * Get value of Swissup Success Page configuration
     *
     * @param  string $key
     * @return string
     */
    public function getConfigValue($key)
    {
        return $this->scopeConfig->getValue(
            "success_page/" . $key,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * Check is it success page
     *
     * @return boolean
     */
    public function isOnSuccessPage()
    {
        $request = $this->_getRequest();
        $name = $request->getModuleName();
        if (isset($this->modules[$name])) {
            $controllerAction = $request->getControllerName()
                . '/'
                . $request->getActionName();
            return $this->modules[$name] == $controllerAction;
        }

        return false;
    }

    public function getRequest()
    {
        return $this->_getRequest();
    }

    /**
     * Check hash and time if success preview is allowed
     *
     * @return boolean
     */
    public function canLoadOrder()
    {
        // read config values directly from table to ignore cache (just in case)
        $config = $this->configModel->getCollection()->addFieldToFilter(
            'path',
            ['in' => [
                    'success_page/layout/preview_hash',
                    'success_page/layout/preview_expires'
                ]
            ]
        );
        $hash = $this->getRequest()->getParam('hash');

        // find row with hash
        foreach ($config->getData() as $row) {
            if ($row['value'] == $hash) {
                $previewHash = $row;
                break;
            }
        }
        if (isset($previewHash)) {
            // find related row with expire time
            foreach ($config->getData() as $row) {
                if ($row['path'] == 'success_page/layout/preview_expires'
                    && $row['scope'] == $previewHash['scope']
                    && $row['scope_id'] == $previewHash['scope_id']
                ) {
                    $previewExpires = $row;
                    $currentTime = time();
                    break;
                }
            }
        }

        return isset($previewExpires)
            ? ($previewExpires['value'] >= $currentTime)
            : false;
    }
}
