<?php

namespace CleverReach\CleverReachIntegration\Controller\Adminhtml\Support;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\SupportConsole\Contracts\SupportService as SupportServiceInterface;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\RepositoryNotRegisteredException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\SupportService;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;

class Modify extends Action
{
    /**
     * @var JsonFactory
     */
    private $resultJsonFactory;

    /**
     * @var SupportService
     */
    private $supportService;

    /**
     * CheckStatus constructor.
     *
     * @param Context $context
     * @param JsonFactory $resultJsonFactory
     */
    public function __construct(Context $context, JsonFactory $resultJsonFactory)
    {
        parent::__construct($context);
        $this->resultJsonFactory = $resultJsonFactory;
    }

    /***
     * @return Json
     *
     * @throws QueryFilterInvalidParamException
     * @throws RepositoryNotRegisteredException
     */
    public function execute(): Json
    {
        // @phpstan-ignore-next-line
        $params = json_decode($this->_request->getContent(), true);
        $response = $this->resultJsonFactory->create();

        return $response->setData($this->getSupportService()->update($params));
    }

    /**
     * @return SupportService
     */
    private function getSupportService(): SupportService
    {
        if ($this->supportService === null) {
            /** @var SupportService $supportService */
            $supportService = ServiceRegister::getService(SupportServiceInterface::CLASS_NAME);
            $this->supportService = $supportService;
        }

        return $this->supportService;
    }
}
