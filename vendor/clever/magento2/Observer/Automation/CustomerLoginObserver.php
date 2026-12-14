<?php

namespace CleverReach\CleverReachIntegration\Observer\Automation;

use CleverReach\CleverReachIntegration\Helper\StoreResolver;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Exceptions\FailedToUpdateAutomationRecordException;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Automation\QuoteService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Automation\StoreAutomationService;
use Magento\Checkout\Model\Session;
use Magento\Customer\Model\Customer;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\ActionFlag;
use Magento\Framework\App\Response\HttpInterface;
use Magento\Framework\App\ResponseFactory;
use Magento\Framework\Event\Observer;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\UrlInterface;
use Magento\Quote\Model\Quote;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Class CustomerLoginObserver
 *
 * @package CleverReach\CleverReachIntegration\Observer\Automation
 */
class CustomerLoginObserver extends BaseAutomationObserver
{
    /**
     * @var Session
     */
    private $session;

    /**
     * @var ResponseFactory
     */
    private $responseFactory;

    /**
     * @var UrlInterface
     */
    private $urlInterface;

    /**
     * @var ActionFlag
     */
    private $actionFlag;

    /**
     * @var StoreResolver
     */
    private $storeResolver;

    /**
     * CustomerLoginObserver constructor.
     *
     * @param QuoteService $quoteService
     * @param StoreAutomationService $storeAutomationService
     * @param Session $session
     * @param ResponseFactory $responseFactory
     * @param UrlInterface $url
     * @param ActionFlag $actionFlag
     * @param StoreResolver $storeResolver
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        QuoteService $quoteService,
        StoreAutomationService $storeAutomationService,
        Session $session,
        ResponseFactory $responseFactory,
        UrlInterface $url,
        ActionFlag $actionFlag,
        StoreResolver $storeResolver,
        StoreManagerInterface $storeManager
    ) {
        parent::__construct($quoteService, $storeAutomationService, $storeManager);
        $this->session = $session;
        $this->responseFactory = $responseFactory;
        $this->urlInterface = $url;
        $this->actionFlag = $actionFlag;
        $this->storeResolver = $storeResolver;
    }

    /**
     * If user is known and if user has a cart and if cart automation record is not created create it.
     *
     * @param Observer $observer
     *
     * @throws FailedToUpdateAutomationRecordException
     * @throws NoSuchEntityException
     */
    public function execute(Observer $observer)
    {
        if (!$this->isAbandonedCartFunctionsEnabled()) {
            return;
        }

        /** @var Customer $customer */
        // @phpstan-ignore-next-line
        $customer = $observer->getCustomer();

        // clear session data
        $this->session->getData(CheckoutObserver::CR_EMAL_SUFIX, true);

        //must be used data from database, not from session, because session can be empty
        /** @var Quote $quote */
        $quote = $this->quoteService->getActiveQuoteForCustomer($customer->getId());

        // If quote exist and has quote items
        if ($quote !== null && $quote->getItemsCount() > 0 && $quote->getIsActive()) {
            $this->createOrUpdateRecord($quote, $customer->getEmail());
        }

        $redirect = $this->session->getData('cr-redirect', true);

        if ($redirect) {
            $this->quoteService->setAutomationRecordRecovered($quote);

            $targetStore = $quote->getStore();
            $this->storeResolver->setCurrentStore($targetStore);

            $this->actionFlag->set('', Action::FLAG_NO_DISPATCH, '1');
            $this->actionFlag->set('', Action::FLAG_NO_POST_DISPATCH, '1');
            $redirectUrl = $this->urlInterface->getUrl('checkout/cart');
            /** @var HttpInterface $httpInterface */
            $httpInterface =  $this->responseFactory->create();
            $httpInterface->setRedirect($redirectUrl)->sendResponse();

            // There is no way to stop action processing.
            // The only option is to use die which is not allowed by Magento codding standard.
        }
    }
}
