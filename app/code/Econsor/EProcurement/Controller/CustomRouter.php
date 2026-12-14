<?php

namespace Econsor\EProcurement\Controller;

use Magento\Framework\App\Action\Forward;

class CustomRouter implements \Magento\Framework\App\RouterInterface
{
    protected $actionFactory;
    protected $_response;

    public function __construct(
        \Magento\Framework\App\ActionFactory $actionFactory,
        \Magento\Framework\App\ResponseInterface $response
    )
    {
        $this->actionFactory = $actionFactory;
        $this->_response = $response;
    }

    public function match(\Magento\Framework\App\RequestInterface $request)
    {
        $identifier = trim($request->getPathInfo(), '/');

        $programmData = $identifier;

        if (str_contains($identifier, 'eProcurement') !== false) {

            $request->setModuleName('eProcurement');
            $request->setControllerName('index');
            $request->setActionName('index');
            $request->setParams([
                'rest' => $programmData
            ]);
            return $this->actionFactory->create(Forward::class, ['request' => $request]);
        }
        else if (str_contains($identifier, 'redirection') !== false) {

            $request->setModuleName('eProcurement');
            $request->setControllerName('redirection');
            $request->setActionName('redirection');
            $request->setParams([
                'rest' => $programmData
            ]);
            return $this->actionFactory->create(Forward::class, ['request' => $request]);
        }
        return null;
    }
}
