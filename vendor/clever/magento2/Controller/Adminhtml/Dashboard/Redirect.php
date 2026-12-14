<?php

namespace CleverReach\CleverReachIntegration\Controller\Adminhtml\Dashboard;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Utility\SingleSignOn\SingleSignOnProvider;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Exceptions\BaseException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\Logger;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;

/**
 * Class Redirect
 *
 * @package CleverReach\CleverReachIntegration\Controller\Adminhtml\Dashboard
 */
class Redirect extends Action
{
    /**
     * @var JsonFactory $resultJsonFactory
     */
    private $resultJsonFactory;

    /**
     * CheckSecondarySyncStatus constructor.
     *
     * @param Context $context
     * @param JsonFactory $resultJsonFactory
     */
    public function __construct(Context $context, JsonFactory $resultJsonFactory)
    {
        parent::__construct($context);
        $this->resultJsonFactory = $resultJsonFactory;
    }

    /**
     * @return Json
     */
    public function execute(): Json
    {
        $response = $this->resultJsonFactory->create();
        $redirectUrl = SingleSignOnProvider::FALLBACK_URL;

        try {
            $param = $this->_request->getParam('param');
            $redirectUrl = SingleSignOnProvider::getUrl($param);
        } catch (BaseException $e) {
            Logger::logError($e->getMessage(), 'Integration');
        }

        return $response->setData(['success' => true, 'url' => $redirectUrl]);
    }
}
