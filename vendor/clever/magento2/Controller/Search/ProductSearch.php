<?php

namespace CleverReach\CleverReachIntegration\Controller\Search;

use CleverReach\CleverReachIntegration\Handlers\ProductSearchHandler;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\Logger;
use Exception;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Controller\ResultInterface;

/**
 * Class ProductSearch
 *
 * @package CleverReach\CleverReachIntegration\Controller\Search
 */
class ProductSearch extends Action
{
    /**
     * @var JsonFactory
     */
    private $resultJsonFactory;

    /**
     * @var ProductSearchHandler
     */
    private $productSearchHandler;

    /**
     * ProductSearch constructor.
     *
     * @param Context $context
     * @param JsonFactory $jsonFactory
     * @param ProductSearchHandler $productSearchHandler
     */
    public function __construct(
        Context $context,
        JsonFactory $jsonFactory,
        ProductSearchHandler $productSearchHandler
    ) {
        parent::__construct($context);
        $this->resultJsonFactory = $jsonFactory;
        $this->productSearchHandler = $productSearchHandler;
    }

    /**
     * @return ResponseInterface|Json|ResultInterface
     */
    public function execute()
    {
        try {
            $result = $this->productSearchHandler->processDynamicContentRequest($this->_request);
        } catch (Exception $e) {
            Logger::logError($e->getMessage(), 'Integration');
            return $this->resultJsonFactory->create()->setData([
                'status' => false,
                'message' => __($e->getMessage()) ?: __('Unsuccessful connection.'),
                'referer' => $this->_request->getParam('referer'),
            ])->setHttpResponseCode(400);
        }

        return $this->resultJsonFactory->create()->setData($result);
    }
}
