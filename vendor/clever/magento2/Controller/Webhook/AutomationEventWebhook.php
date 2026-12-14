<?php

namespace CleverReach\CleverReachIntegration\Controller\Webhook;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Entities\CartAutomation;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Interfaces\CartAutomationService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Webhooks\Handler;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\WebHookEvent\DTO\WebHook;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Exceptions\BaseException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\Logger;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;

/**
 * Class AbandonedCartEventWebhook
 *
 * @package CleverReach\CleverReachIntegration\Controller\Webhook
 */
class AutomationEventWebhook extends Action
{
    /**
     * @return ResultInterface
     */
    public function execute(): ResultInterface
    {
        $response = $this->resultFactory->create(ResultFactory::TYPE_RAW);
        $id = $this->_request->getParam('crAutomationId');

        if (empty($id)) {
            $response->setHttpResponseCode(400);
            return $response;
        }

        $cart = $this->getCartAutomationService()->find((int)$id);

        if ($cart === null) {
            $response->setHttpResponseCode(400);
            return $response;
        }
        // @phpstan-ignore-next-line
        if ($this->_request->getMethod() === 'GET') {
            $response = $this->register($cart, $response);
        } else {
            $response = $this->handle($cart, $response);
        }

        return $response;
    }

    /**
     * @param CartAutomation $cart
     * @param ResultInterface $response
     *
     * @return ResultInterface
     */
    private function register(CartAutomation $cart, ResultInterface $response): ResultInterface
    {
        $secret = $this->_request->getParam('secret');

        if ($secret === null) {
            $response->setHttpResponseCode(400);
        } else {
            $token = $cart->getWebhookVerificationToken() . ' ' . $secret;
            // @phpstan-ignore-next-line
            $response
                ->setHeader('Content-Type', 'text/plain')
                ->setContents($token)
                ->setHttpResponseCode(200);
        }

        return $response;
    }

    /**
     * @param CartAutomation $cart
     * @param ResultInterface $response
     *
     * @return ResultInterface
     */
    private function handle(CartAutomation $cart, ResultInterface $response): ResultInterface
    {
        // @phpstan-ignore-next-line
        $token = $this->_request->getHeader('x-cr-calltoken');
        if (empty($token) || $token !== $cart->getWebhookCallToken()) {
            return $response->setHttpResponseCode(400);
        }
        // @phpstan-ignore-next-line
        $params = json_decode($this->_request->getContent(), true);

        if (!$this->validate($params)) {
            return $response->setHttpResponseCode(400);
        }

        $webhook = new WebHook($params['condition'], $params['event'], $params['payload']);
        $handler = new Handler();

        try {
            $handler->handle($webhook);
        } catch (BaseException $e) {
            Logger::logError(
                'Unable to handle webhook because ' . $e->getMessage() . ', trace: ' . $e->getTraceAsString(),
                'Integration'
            );

            return $response->setHttpResponseCode(400);
        }

        return $response->setHttpResponseCode(200);
    }

    /**
     * Provides cart automation service.
     *
     * @return CartAutomationService
     */
    private function getCartAutomationService(): CartAutomationService
    {
        /** @var CartAutomationService $cartAutomationService */
        $cartAutomationService = ServiceRegister::getService(CartAutomationService::CLASS_NAME);

        return $cartAutomationService;
    }

    /**
     * Validates webhook params
     *
     * @param mixed $params
     *
     * @return bool
     */
    private function validate($params): bool
    {
        return !empty($params['payload'])
            && !empty($params['event'])
            && !empty($params['condition']);
    }
}
