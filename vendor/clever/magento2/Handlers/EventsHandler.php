<?php

namespace CleverReach\CleverReachIntegration\Handlers;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\WebHooks\Handler as FormsHandler;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Group\WebHooks\Handler as GroupHandler;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Webhooks\Handler as AbandonedCartHandler;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\WebHooks\Handler as ReceiverHandler;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\WebHookEvent\Contracts\EventsService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\WebHookEvent\DTO\WebHook;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Exceptions\BaseException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\Logger;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultInterface;

/**
 * Class EventsHandler
 *
 * @package CleverReach\CleverReachIntegration\Handlers
 */
class EventsHandler
{
    /**
     * @var EventsService
     */
    private $eventsService;
    /**
     * @var ReceiverHandler|FormsHandler|AbandonedCartHandler|GroupHandler
     */
    private $handler;

    /**
     * EventsHandler constructor.
     *
     * @param EventsService $eventsService
     * @param ReceiverHandler|FormsHandler|AbandonedCartHandler|GroupHandler $handler
     */
    public function __construct(EventsService $eventsService, $handler)
    {
        $this->eventsService = $eventsService;
        $this->handler = $handler;
    }

    /**
     * Handles request from CleverReach.
     *
     * @param RequestInterface $request
     * @param ResultInterface $response
     *
     * @return ResultInterface
     */
    public function handleRequest(RequestInterface $request, ResultInterface $response): ResultInterface
    {
        // @phpstan-ignore-next-line
        if ($request->getMethod() === 'GET') {
            $response = $this->register($request, $response);
        } else {
            $response = $this->handle($request, $response);
        }

        return $response;
    }

    /**
     * Registers webhook route
     *
     * @param RequestInterface $request
     * @param ResultInterface $response
     * @return ResultInterface
     */
    private function register(RequestInterface $request, ResultInterface $response): ResultInterface
    {
        $secret = $request->getParam('secret');

        if ($secret === null) {
            $response->setHttpResponseCode(400);
        } else {
            $token = $this->eventsService->getVerificationToken() . ' ' . $secret;
            // @phpstan-ignore-next-line
            $response
                ->setHeader('Content-Type', 'text/plain')
                ->setContents($token)
                ->setHttpResponseCode(200);
        }

        return $response;
    }

    /**
     * Handles webhook
     *
     * @param RequestInterface $request
     * @param ResultInterface $response
     *
     * @return ResultInterface
     */
    private function handle(RequestInterface $request, ResultInterface $response): ResultInterface
    {
        // @phpstan-ignore-next-line
        if (($token = $request->getHeader('x-cr-calltoken')) === null
            || $this->eventsService->getCallToken() !== $token) {
            return $response->setHttpResponseCode(401);
        }
        // @phpstan-ignore-next-line
        $params = json_decode($request->getContent(), true);

        if (!$this->validate($params)) {
            return $response->setHttpResponseCode(400);
        }

        $webHook = new WebHook($params['condition'], $params['event'], $params['payload']);

        try {
            $this->handler->handle($webHook);
        } catch (BaseException $e) {
            Logger::logError($e->getMessage(), 'Integration');
        }

        return $response->setHttpResponseCode(200);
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
