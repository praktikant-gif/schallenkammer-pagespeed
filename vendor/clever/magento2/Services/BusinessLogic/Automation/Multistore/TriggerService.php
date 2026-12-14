<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\Automation\Multistore;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Group\Contracts\GroupService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Interfaces\AutomationRecordService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\DTO\AbandonedCart;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\DTO\CartItem;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\DTO\Trigger;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Interfaces\Required\CartAutomationTriggerService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Configuration\Configuration;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Automation\QuoteService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\ConfigService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Product\ProductService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Store\StoreService;
use Magento\Catalog\Model\Product;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Item;
use Magento\Store\Model\Store;

/**
 * Class CartAutomationTriggerService
 *
 * @package CleverReach\CleverReachIntegration\Services\BusinessLogic\Multistore
 */
class TriggerService implements CartAutomationTriggerService
{
    /**
     * @var QuoteService
     */
    private $quoteService;

    /**
     * @var StoreService
     */
    private $storeService;

    /**
     * @var ProductService
     */
    private $productService;

    /**
     * TriggerService constructor.
     *
     * @param QuoteService $quoteService
     * @param StoreService $storeService
     * @param ProductService $productService
     */
    public function __construct(
        QuoteService $quoteService,
        StoreService $storeService,
        ProductService $productService
    ) {
        $this->quoteService = $quoteService;
        $this->storeService = $storeService;
        $this->productService = $productService;
    }

    /**
     * @inheritdoc
     */
    public function getTrigger($cartId): ?Trigger
    {
        $quote = $this->quoteService->getQuoteData($cartId);
        if ($quote === null || $quote->getStoreId() === null || $quote->getItemsCount() == 0) {
            return null;
        }

        $store = $this->storeService->getStore($quote->getStoreId());
        if ($store === null) {
            return null;
        }

        $email = $this->getEmailFromQuote($quote);
        if (empty($email)) {
            return null;
        }

        $quoteItems = $quote->getAllVisibleItems();
        $cart = $this->prepareCart($quote, $store, $quoteItems);

        $cartItems = $this->prepareCartItems($quoteItems);
        $cart->setCartItems($cartItems);

        $trigger = new Trigger();
        $trigger->setCart($cart);
        $trigger->setGroupId($this->getGroupService()->getId());
        $trigger->setPoolId($email);

        return $trigger;
    }

    /**
     * Transforms raw articles to cart items.
     *
     * @param Item[] $articles
     *
     * @return CartItem[]
     */
    private function prepareCartItems(array $articles): array
    {
        $result = [];

        foreach ($articles as $article) {
            $item = new CartItem();
            $item->setId($article->getId());
            $item->setAmount((int)$article->getQty());
            $item->setDescription($article->getDescription());
            $item->setName($article->getName());
            $item->setSinglePrice((float)$article->getPriceInclTax());
            $item->setSku($article->getSku());

            /** @var Product $product */
            $product = $this->productService->getProduct($article->getStoreId(), $article->getSku());
            $item->setProductUrl($product->getUrlInStore());
            $item->setImage($this->productService->getResizedImageUrl($product));

            $result[] = $item;
        }

        return $result;
    }

    /**
     * Prepares abandoned cart dto.
     *
     * @param Quote $quota
     * @param Store $store
     * @param Item[] $quoteItems
     *
     * @return AbandonedCart
     */
    private function prepareCart(Quote $quota, Store $store, array $quoteItems): AbandonedCart
    {
        $cart = new AbandonedCart();

        $cart->setCurrency($quota->getQuoteCurrencyCode());
        $cart->setReturnUrl($this->quoteService->getRecoverLink($quota));
        $cart->setStoreId($this->getConfigService()->getIntegrationName() . ' - ' . $store->getStoreId());
        $cart->setTotal((float)$quota->getGrandTotal());

        $cart->setVat(
            array_reduce($quoteItems, static function ($cary, $item) {
                return $cary + (float)$item->getTaxAmount();
            }, 0)
        );

        return $cart;
    }

    /**
     * Returns email from quote
     *
     * @param Quote $quote
     *
     * @return string
     */
    private function getEmailFromQuote(Quote $quote): string
    {
        $email = $quote->getCustomerEmail();
        if ($email === null) {
            $address = $quote->getBillingAddress();
            if ($address) {
                $email = $address->getEmail();
            }

            if (empty($email)) {
                $address = $quote->getShippingAddress();
                if ($address) {
                    $email = $address->getEmail();
                }
            }

            if (empty($email)) {
                $automationRecords = $this->getAutomationRecordService()->findBy(['cartId' => $quote->getId()]);

                foreach ($automationRecords as $record) {
                    $email = $record->getEmail();
                }
            }
        }

        return $email;
    }

    /**
     * Provides group service.
     *
     * @return GroupService
     */
    private function getGroupService(): GroupService
    {
        /** @var GroupService $groupService */
        $groupService = ServiceRegister::getService(GroupService::CLASS_NAME);

        return $groupService;
    }

    /**
     * Returns Config Service
     *
     * @return ConfigService
     */
    private function getConfigService(): ConfigService
    {
        /** @var ConfigService $configService */
        $configService = ServiceRegister::getService(Configuration::CLASS_NAME);

        return $configService;
    }

    /**
     * Provides automation record service.
     *
     * @return AutomationRecordService
     */
    private function getAutomationRecordService(): AutomationRecordService
    {
        /** @var AutomationRecordService $automationRecordService */
        $automationRecordService = ServiceRegister::getService(AutomationRecordService::CLASS_NAME);

        return $automationRecordService;
    }
}
