<?php

namespace Econsor\Schallenkammer\Preference\Scommerce\TrackingBase\Observer;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\App\Request\Http;
use Magento\Framework\App\Response\RedirectInterface;
use Magento\Framework\Event\Observer as EventObserver;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Registry;
use Magento\Framework\Session\SessionManagerInterface;
use Magento\Payment\Model\MethodList;
use Magento\Quote\Model\QuoteManagement;
use Magento\Quote\Model\QuoteRepository;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;
use Scommerce\TrackingBase\Helper\Data;
use Scommerce\TrackingBase\Model\GetBrand;
use Scommerce\TrackingBase\Model\GetProductCategory;
use Scommerce\TrackingBase\Model\GetProductId;
use Scommerce\TrackingBase\Model\GetProductPrice;
use Scommerce\TrackingBase\Model\GetProductVariant;

class CheckoutCartAddAfter implements ObserverInterface
{
    protected $_request;
    protected $_helper;
    protected $_coreSession;
    protected $_productRepository;
    protected $_getBrand;
    protected $_getProductCategory;
    protected $_getProductPrice;
    private $_registry;
    private $_getProductId;
    private $_getProductVariant;
    protected $methodList;
    protected $logger;
    protected $quoteRepository;
    protected $quoteManagement;
    protected $customerSession;
    protected $checkoutSession;
    protected $storeManager;
    protected $redirect;

    public function __construct(
        SessionManagerInterface $coreSession,
        Http $request,
        Data $helper,
        ProductRepositoryInterface $productRepository,
        GetBrand $getBrand,
        GetProductCategory $getProductCategory,
        GetProductPrice $getProductPrice,
        Registry $registry,
        GetProductId $getProductId,
        GetProductVariant $getProductVariant,
        MethodList $methodList,
        LoggerInterface $logger,
        QuoteRepository $quoteRepository,
        QuoteManagement $quoteManagement,
        CustomerSession $customerSession,
        CheckoutSession $checkoutSession,
        StoreManagerInterface $storeManager,
        RedirectInterface $redirect
    ) {
        $this->_coreSession = $coreSession;
        $this->_request = $request;
        $this->_helper = $helper;
        $this->_productRepository = $productRepository;
        $this->_getBrand = $getBrand;
        $this->_getProductCategory = $getProductCategory;
        $this->_getProductPrice = $getProductPrice;
        $this->_registry = $registry;
        $this->_getProductId = $getProductId;
        $this->_getProductVariant = $getProductVariant;
        $this->methodList = $methodList;
        $this->logger = $logger;
        $this->quoteRepository = $quoteRepository;
        $this->quoteManagement = $quoteManagement;
        $this->customerSession = $customerSession;
        $this->checkoutSession = $checkoutSession;
        $this->storeManager = $storeManager;
        $this->redirect = $redirect;
    }

    public function execute(EventObserver $observer)
    {
        // Programmatically place the order if customer is logged in and method is checkmo
        $quote = $this->checkoutSession->getQuote();
        $paymentMethod = $quote->getPayment()->getMethod();



        

register_shutdown_function(function () {
    file_put_contents(BP . '/var/log/scommerce.log', '[ForceOrder-SHUTDOWN] ⚠️ Shutdown started' . PHP_EOL, FILE_APPEND);

    try {
        $objectManager = \Magento\Framework\App\ObjectManager::getInstance();

          // ... rest of your logic ...

        $logger = $objectManager->get(\Psr\Log\LoggerInterface::class);
        $customerSession = $objectManager->get(\Magento\Customer\Model\Session::class);
        $quoteRepository = $objectManager->get(\Magento\Quote\Model\QuoteRepository::class);
        $addressRepository = $objectManager->get(\Magento\Customer\Api\AddressRepositoryInterface::class);

        //$checkoutSession = $objectManager->get(\Magento\Checkout\Model\Session::class);

//** @var \Magento\Checkout\Model\Session $checkoutSession */
$checkoutSession = $objectManager->get(\Magento\Checkout\Model\Session::class);
/** @var \Magento\Quote\Api\CartRepositoryInterface $quoteRepository */
$quoteRepository = $objectManager->get(\Magento\Quote\Api\CartRepositoryInterface::class);

$quoteId = $checkoutSession->getQuoteId();

if (!$quoteId) {
    file_put_contents(BP . '/var/log/scommerce.log', '[ForceOrder-SHUTDOWN] ❌ No quote ID in checkout session.' . PHP_EOL, FILE_APPEND);
    return;
}

try {
    $quote = $quoteRepository->get($quoteId);

    file_put_contents(BP . '/var/log/scommerce.log', '[ForceOrder-SHUTDOWN] ✅ Quote ID loaded: ' . $quote->getId() . PHP_EOL, FILE_APPEND);
    file_put_contents(BP . '/var/log/scommerce.log', '[ForceOrder-SHUTDOWN] force_order_fallback flag: ' . (int)$quote->getData('force_order_fallback') . PHP_EOL, FILE_APPEND);

    if ((int)$quote->getData('force_order_fallback') !== 1) {
        file_put_contents(BP . '/var/log/scommerce.log', '[ForceOrder-SHUTDOWN] ❌ No force_order_fallback flag in freshly loaded quote.' . PHP_EOL, FILE_APPEND);
        return;
    }

    // Optional: Unset for one-time use
    $quote->setData('force_order_fallback', 0);
    $quoteRepository->save($quote);

    file_put_contents(BP . '/var/log/scommerce.log', '[ForceOrder-SHUTDOWN] ✅ force_order_fallback flag found. Proceeding.' . PHP_EOL, FILE_APPEND);

} catch (\Exception $e) {
    file_put_contents(BP . '/var/log/scommerce.log', '[ForceOrder-SHUTDOWN ❌ EXCEPTION] ' . $e->getMessage() . PHP_EOL, FILE_APPEND);
    return;
}
// Continue with your order placing logic...



        // ✅ Log that we are going ahead
        file_put_contents(BP . '/var/log/scommerce.log', '[ForceOrder-SHUTDOWN] ✅ Session flag found. Proceeding with force order.' . PHP_EOL, FILE_APPEND);


        file_put_contents(BP . '/var/log/scommerce.log', '[ForceOrder-SHUTDOWN] ✅ ObjectManager fetched' . PHP_EOL, FILE_APPEND);

//        $currentUri = $_SERVER['REQUEST_URI'] ?? '';
// file_put_contents(BP . '/var/log/scommerce.log', '[ForceOrder-SHUTDOWN] 🔍 URI: ' . $currentUri . PHP_EOL, FILE_APPEND);

// if (!str_contains($currentUri, 'saveOrder')) {
//     file_put_contents(BP . '/var/log/scommerce.log', '[ForceOrder-SHUTDOWN] ⛔ Skipped: URI does not contain saveOrder' . PHP_EOL, FILE_APPEND);
//     //return; ab humain yeh check ni chahie kion k ab hum controller se seesion set ker rhe
// }



        

        file_put_contents(BP . '/var/log/scommerce.log', '[ForceOrder-SHUTDOWN] ✅ All dependencies resolved' . PHP_EOL, FILE_APPEND);

//         if ($request->getMethod() !== 'POST' || $fullActionName !== 'checkout_onepage_saveOrder') {
//     file_put_contents(BP . '/var/log/scommerce.log', '[ForceOrder-SHUTDOWN] ⛔ Skipping: Not a valid submit action' . PHP_EOL, FILE_APPEND);
//     //return; ab humain yeh check ni chahie kion k ab hum controller se seesion set ker rhe
// }


        if (!$customerSession->isLoggedIn()) {
            file_put_contents(BP . '/var/log/scommerce.log', '[ForceOrder-SHUTDOWN] ❌ User not logged in, skipping order.' . PHP_EOL, FILE_APPEND);
            return;
        }

        $quote = $checkoutSession->getQuote();
        $quote = $quoteRepository->get($quote->getId());

        $shipping = $quote->getShippingAddress();
        $billing = $quote->getBillingAddress();

        $customer = $customerSession->getCustomer();
        $billingId = $customer->getDefaultBilling();
        $shippingId = $customer->getDefaultShipping();

        if ($billingId) {
            try {
                $billingData = $addressRepository->getById($billingId)->__toArray();
                $billing->addData($billingData);
                file_put_contents(BP . '/var/log/scommerce.log', '[ForceOrder-SHUTDOWN] ✅ Hydrated billing from customer address' . PHP_EOL, FILE_APPEND);
            } catch (\Exception $e) {
                file_put_contents(BP . '/var/log/scommerce.log', '[ForceOrder-SHUTDOWN ❌ Failed to load billing address] ' . $e->getMessage() . PHP_EOL, FILE_APPEND);
            }
        }

        if ($shippingId) {
            try {
                $shippingData = $addressRepository->getById($shippingId)->__toArray();
                $shipping->addData($shippingData);
                file_put_contents(BP . '/var/log/scommerce.log', '[ForceOrder-SHUTDOWN] ✅ Hydrated shipping from customer address' . PHP_EOL, FILE_APPEND);
            } catch (\Exception $e) {
                file_put_contents(BP . '/var/log/scommerce.log', '[ForceOrder-SHUTDOWN ❌ Failed to load shipping address] ' . $e->getMessage() . PHP_EOL, FILE_APPEND);
            }
        }

        file_put_contents(BP . '/var/log/scommerce.log', '[ForceOrder-SHUTDOWN] isLoggedIn=yes' . PHP_EOL, FILE_APPEND);
        file_put_contents(BP . '/var/log/scommerce.log', '[ForceOrder-SHUTDOWN] Quote ID=' . $quote->getId() . PHP_EOL, FILE_APPEND);
        file_put_contents(BP . '/var/log/scommerce.log', '[ForceOrder-SHUTDOWN] Items Count=' . $quote->getItemsCount() . PHP_EOL, FILE_APPEND);

        $paymentMethod2 = $quote->getPayment()->getMethod();
        file_put_contents(BP . '/var/log/scommerce.log', '[ForceOrder-SHUTDOWN] Payment Method=' . ($paymentMethod2 ?: 'null') . PHP_EOL, FILE_APPEND);

        file_put_contents(BP . '/var/log/scommerce.log', '[ForceOrder-SHUTDOWN] Shipping firstname: ' . $shipping->getFirstname() . PHP_EOL, FILE_APPEND);
        file_put_contents(BP . '/var/log/scommerce.log', '[ForceOrder-SHUTDOWN] Billing firstname: ' . $billing->getFirstname() . PHP_EOL, FILE_APPEND);

        if (!$paymentMethod2) {
            $quote->getPayment()->setMethod('checkmo');
            $paymentMethod2 = 'checkmo';
            file_put_contents(BP . '/var/log/scommerce.log', '[ForceOrder-SHUTDOWN] 💡 Forced payment method to checkmo' . PHP_EOL, FILE_APPEND);
        }

        if ($quote->getItemsCount() > 0 && $paymentMethod2 === 'checkmo') {
            $requiredFields = ['firstname', 'lastname', 'street', 'city', 'postcode', 'region_id', 'country_id', 'telephone'];
            foreach ($requiredFields as $field) {
                if (!$shipping->getData($field) && $billing->getData($field)) {
                    $shipping->setData($field, $billing->getData($field));
                    file_put_contents(BP . '/var/log/scommerce.log', "[ForceOrder-SHUTDOWN] Copied $field from billing to shipping" . PHP_EOL, FILE_APPEND);
                }
                if (!$billing->getData($field) && $shipping->getData($field)) {
                    $billing->setData($field, $shipping->getData($field));
                    file_put_contents(BP . '/var/log/scommerce.log', "[ForceOrder-SHUTDOWN] Copied $field from shipping to billing" . PHP_EOL, FILE_APPEND);
                }
            }

           $quote->setBillingAddress($billing);
$quote->setShippingAddress($shipping);

$shipping->setCollectShippingRates(true);
$shipping->collectShippingRates();

$rates = $shipping->getAllShippingRates();
foreach ($rates as $rate) {
    file_put_contents(BP . '/var/log/scommerce.log', '[ForceOrder-SHUTDOWN] 📦 Available Rate: ' . $rate->getCode() . ' - ' . $rate->getPrice() . PHP_EOL, FILE_APPEND);
}

file_put_contents(BP . '/var/log/scommerce.log', '[ForceOrder-SHUTDOWN] 🔄 Shipping rates collected' . PHP_EOL, FILE_APPEND);


// $shipping->setShippingMethod('tablerate_bestway');
// $shipping->setShippingDescription('Standardversand - Deutschland bis 30 kg');

// Collect shipping rates before setting the method
$shipping->setCollectShippingRates(true);
$shipping->collectShippingRates();

// OPTIONAL: Log available rates
foreach ($shipping->getAllShippingRates() as $rate) {
    file_put_contents(BP . '/var/log/scommerce.log', '[ForceOrder-SHUTDOWN] 📦 Available Rate: ' . $rate->getCode() . ' - ' . $rate->getPrice() . PHP_EOL, FILE_APPEND);
}

// Choose correct method (either hardcoded or first available)

// ✅ Hardcoded (if you want tablerate_bestway)
$shipping->setShippingMethod('tablerate_bestway');
$shipping->setShippingDescription('Standardversand - Deutschland bis 30 kg');
$quote->getShippingAddress()->setShippingMethod('tablerate_bestway')->setShippingDescription('Standardversand');
file_put_contents(BP . '/var/log/scommerce.log', '[ForceOrder-SHUTDOWN] 🚚 Set default shipping method: tablerate_bestway' . PHP_EOL, FILE_APPEND);

// OR ✅ Dynamic first-available rate (optional alternative)
/*
$rates = $shipping->getAllShippingRates();
if (count($rates)) {
    $rate = reset($rates);
    $code = $rate->getCode();
    $shipping->setShippingMethod($code);
    $shipping->setShippingDescription($rate->getCarrierTitle() . ' - ' . $rate->getMethodTitle());
    $quote->getShippingAddress()->setShippingMethod($code)->setShippingDescription($rate->getCarrierTitle() . ' - ' . $rate->getMethodTitle());

    file_put_contents(BP . '/var/log/scommerce.log', '[ForceOrder-SHUTDOWN] ✅ Auto-selected shipping method: ' . $code . PHP_EOL, FILE_APPEND);
}
*/



file_put_contents(BP . '/var/log/scommerce.log', '[ForceOrder-SHUTDOWN] 🚚 Set default shipping method: flatrate_flatrate' . PHP_EOL, FILE_APPEND);

$quote->collectTotals();
$quoteRepository->save($quote);


            file_put_contents(BP . '/var/log/scommerce.log', '[ForceOrder-SHUTDOWN] ✅ Address set and totals collected' . PHP_EOL, FILE_APPEND);

            $orderManagement = $objectManager->get(\Magento\Quote\Model\QuoteManagement::class);
            $order = $orderManagement->submit($quote);

            if ($order && $order->getId()) {
                $checkoutSession->setLastQuoteId($quote->getId())
                    ->setLastSuccessQuoteId($quote->getId())
                    ->setLastOrderId($order->getId())
                    ->setLastRealOrderId($order->getIncrementId())
                    ->setLastOrderStatus($order->getStatus());

                file_put_contents(BP . '/var/log/scommerce.log', '[ForceOrder-SHUTDOWN] 🎉 Order placed successfully! ID: ' . $order->getIncrementId() . PHP_EOL, FILE_APPEND);
                header('Location: /checkout/onepage/success');
                exit;
            } else {
                file_put_contents(BP . '/var/log/scommerce.log', '[ForceOrder-SHUTDOWN ❌ ERROR] Order object invalid or no ID.' . PHP_EOL, FILE_APPEND);
            }
        } else {
            file_put_contents(BP . '/var/log/scommerce.log', '[ForceOrder-SHUTDOWN] ⚠️ Skipped: Conditions not met for force placement' . PHP_EOL, FILE_APPEND);
        }

    } catch (\Throwable $e) {
        file_put_contents(BP . '/var/log/scommerce.log', '[ForceOrder-SHUTDOWN ❌ EXCEPTION] ' . $e->getMessage() . PHP_EOL, FILE_APPEND);
    }
});







        // Track added product for analytics — original logic preserved
        if ($this->_helper->isEnhancedEcommerceEnabled() && $this->_helper->isEnabled()) {
            $qty = $this->_request->getParam('qty', 1);
            $product = $observer->getEvent()->getProduct();
            $isWishlist = $this->_request->getParam('wishlist_id') || $this->_registry->registry(Data::WISHLIST_REGISTRY) ? 1 : 0;
            if (!($product && $product->getId())) {
                return;
            }

            $_realId = $product->getId();
            $group = $this->_request->getParam('super_group');
            $configurable = $this->_request->getParam('super_attribute');
            $quoteItem = $observer->getEvent()->getQuoteItem();
            if (!$qty) {
                $qty = $quoteItem->getData('qty_to_add');
            }

            list($id, $allSkus, $_realId) = $this->_getProductId->getIdsForItem($quoteItem);
            $list = $this->_request->getParam('sc_list');
            if (!$list) {
                $list = $this->_helper->getDefaultList();
            }

            $this->_helper->setQuoteItemTrackingData($quoteItem, 'list', $list);
            $brand = $this->_getBrand->execute($product, true);
            $currency = $this->_helper->sendBaseData()
                ? $quoteItem->getQuote()->getBaseCurrencyCode()
                : $quoteItem->getQuote()->getQuoteCurrencyCode();
            if (!$currency) {
                $currency = $this->_helper->getCurrency();
            }

            if (!$quoteItem->getPrice() || !$quoteItem->getPriceInclTax()) {
                $quoteItem->setData('sc_need_price_update', true);
            }

            if ($group) {
                $additionalItems = $this->getGroupedItems($group, $quoteItem, $id, $currency, $isWishlist);
                if ($additionalItems) {
                    $productToBasket = $additionalItems;
                }
            } elseif ($configurable) {
                $additionalItems = $this->getConfiguredItems($qty, $allSkus, $quoteItem, $id, $currency, $isWishlist);
                if ($additionalItems) {
                    $productToBasket = $additionalItems;
                }
            } else {
                $price = $this->_getProductPrice->execute($product, true);
                $productToBasket = [
                    'id' => $this->_helper->escapeJsQuote($id),
                    'name' => $this->_helper->escapeJsQuote(trim($product->getName())),
                    'category' => $this->_helper->escapeJsQuote($this->_getProductCategory->execute($product)),
                    'brand' => $this->_helper->escapeJsQuote($brand),
                    'price' => $price,
                    'qty'=> $qty,
                    'allSkus' => $allSkus,
                    'currency' => $currency,
                    '_realProductId' => $_realId,
                    '_isWishlist' => $isWishlist,
                    'variant' => $this->_getProductVariant->execute($product, $quoteItem)
                ];
                $productToBasket = [$productToBasket];
            }

            $this->setProductToBasket($productToBasket);
        }
    }

    protected function getGroupedItems($group, $quoteItem, $mainSku, $currency, $isWishlist): array
    {
        $products = [];
        foreach ($group as $id => $qty) {
            if (!$qty) continue;

            $_pr = $this->_productRepository->getById($id);
            $cat = $this->_getProductCategory->execute($_pr);
            $brand = $this->_getBrand->execute($_pr);
            $id = $this->_getProductId->execute($_pr);
            $price = $this->_getProductPrice->execute($_pr);
            $products[] = [
                'id' => $id,
                'name' => trim($_pr->getName()),
                'category' => $cat,
                'brand' => $brand,
                'price' => $price,
                'qty'=> $qty,
                'currency' => $currency,
                'allSkus' => [$id, $mainSku],
                '_realProductId' => $_pr->getId(),
                '_isWishlist' => $isWishlist,
                'variant' => ''
            ];
        }
        return $products;
    }

    protected function getConfiguredItems($qty, $allSkus, $quoteItem, $mainSku, $currency, $isWishlist): array
    {
        $products = [];
        foreach ($allSkus as $sku) {
            $_pr = $this->_productRepository->get($sku);
            $cat = $this->_getProductCategory->execute($_pr);
            $brand = $this->_getBrand->execute($_pr);
            $id = $this->_getProductId->execute($_pr);
            $tierPrices = $_pr->getTierPrices();
            $price = $this->_getProductPrice->execute($_pr);

            foreach ($tierPrices as $tierPrice) {
                if ($_pr->getTierPrices() && $qty >= $tierPrice->getQty()) {
                    $price = $tierPrice->getValue();
                }
            }

            $products[] = [
                'id' => $id,
                'name' => trim($_pr->getName()),
                'category' => $cat,
                'brand' => $brand,
                'price' => $price,
                'qty'=> $qty,
                'currency' => $currency,
                'allSkus' => [$id, $mainSku],
                '_realProductId' => $_pr->getId(),
                '_isWishlist' => $isWishlist,
                'variant' => ''
            ];
        }
        return $products;
    }

    protected function setProductToBasket($product)
    {
        $existingData = $this->_coreSession->getProductToBasket();
        if ($existingData) {
            $existingData = json_decode($existingData, true);
            $existingData = array_merge($existingData, $product);
        } else {
            $existingData = $product;
        }
        $this->_coreSession->setProductToBasket(json_encode($existingData));
    }
}
