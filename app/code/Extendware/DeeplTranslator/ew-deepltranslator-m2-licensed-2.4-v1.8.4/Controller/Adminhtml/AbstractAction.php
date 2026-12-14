<?php
/*
 * web-vision GmbH
 * Do not edit or add to this file if you wish to upgrade Magento to newer
 * versions in the future. If you wish to customize Magento for your
 * needs please refer to https://www.web-vision.de for more information.
 * @category    Extendware
 * @copyright   Copyright (c) 2001-2022 web-vision GmbH (https://www.web-vision.de)
 * @author      Parth Trivedi <parth@web-vision.de>
 */
namespace Extendware\DeeplTranslator\Controller\Adminhtml;

use Magento\Backend\App\Action;

class AbstractAction extends Action
{
    public function __construct(\Magento\Backend\App\Action\Context $context)
    {
        $this->_backendUrl = $context->getBackendUrl();
        parent::__construct($context);
    }

    public function dispatch(\Magento\Framework\App\RequestInterface $request)
    {
        $helper = $this->_objectManager->create('Extendware\DeeplTranslator\Helper\Data');

        if (!$helper->isModuleEnabled()) {
            $this->messageManager->addErrorMessage(__('Extendware DeeplTranslator License Check Fail'));
            $urlBuilder = $this->_objectManager->create('Magento\Backend\Model\UrlInterface');
            $url = $urlBuilder->getRouteUrl(
                'adminhtml/system_config/edit',
                [
                'section' => 'extendware_core',
                'key' => $urlBuilder->getSecretKey('adminhtml', 'system_config', 'edit'),
                ]
            );

            return $this->_redirect($url);
        }

        return parent::dispatch($request);
    }

    public function execute()
    {
    }
}
