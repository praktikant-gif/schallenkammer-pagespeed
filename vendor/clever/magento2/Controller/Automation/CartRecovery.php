<?php

namespace CleverReach\CleverReachIntegration\Controller\Automation;

use CleverReach\CleverReachIntegration\Helper\StoreResolver;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Exceptions\FailedToUpdateAutomationRecordException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\Logger;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Automation\QuoteService;
use Magento\Checkout\Model\Session;
use Magento\Catalog\Model\Session as CatalogSession;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Quote\Model\Quote;

class CartRecovery extends Action
{
    /**
     * @var Session
     */
    private $session;

    /**
     * @var QuoteService
     */
    private $quoteService;

    /**
     * @var StoreResolver
     */
    private $storeResolver;
    /**
     * @var CatalogSession
     */
    private $catalogSession;

    /**
     * CartRecovery constructor.
     *
     * @param Context $context
     * @param Session $session
     * @param QuoteService $quoteService
     * @param StoreResolver $storeResolver
     * @param CatalogSession $catalogSession
     */
    public function __construct(
        Context $context,
        Session $session,
        QuoteService $quoteService,
        StoreResolver $storeResolver,
        CatalogSession $catalogSession
    ) {
        parent::__construct($context);
        $this->session = $session;
        $this->quoteService = $quoteService;
        $this->storeResolver = $storeResolver;
        $this->catalogSession = $catalogSession;
    }

    /**
     * @return ResponseInterface
     *
     * @throws LocalizedException
     * @throws NoSuchEntityException
     * @throws FailedToUpdateAutomationRecordException
     */
    public function execute(): ResponseInterface
    {
        $maskParam = $this->getRequest()->getParam('mask');
        $crMailing = $this->getRequest()->getParam('crmailing');

        Logger::logInfo("Mask: $maskParam, CrMailing: $crMailing");

        if ($crMailing) {
            // @phpstan-ignore-next-line
            $this->catalogSession->setData('mailingId', $crMailing);
        }

        /** @var Quote|null $abandonedCart */
        $abandonedCart = null;
        /** @var Quote $cart */
        $cart = $this->session->getQuote();

        // If not guest buyer
        if ($maskParam === null) {
            $this->quoteService->setAutomationRecordRecovered($cart);
        } else {
            $abandonedCart = $this->quoteService->getQuoteByMaskId($maskParam);
            $this->quoteService->setAutomationRecordRecovered($abandonedCart);
        }

        if ($abandonedCart !== null && !$abandonedCart->getCustomerId()) {
            $targetStore = $abandonedCart->getStore();

            try {
                $this->quoteService->mergeQuotes($abandonedCart, $cart);
                $this->session->replaceQuote($cart);

            } catch (NoSuchEntityException $e) {
                $this->session->replaceQuote($abandonedCart);
            } catch (LocalizedException $e) {
                // Nothing to handle
            }

            $this->storeResolver->setCurrentStore($targetStore);

            return $this->_redirect('checkout/cart');
        }

        // Redirect to login page
        // @phpstan-ignore-next-line
        $this->session->setData('cr-redirect', true);

        return $this->_redirect('customer/account/login');
    }
}
