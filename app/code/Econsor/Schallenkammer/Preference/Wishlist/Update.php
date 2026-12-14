<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
namespace Econsor\Schallenkammer\Preference\Wishlist;

use Magento\Framework\App\Action;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Exception\NotFoundException;
use Magento\Framework\Controller\ResultFactory;


use Magento\Captcha\Helper\Data as CaptchaHelper;
use Magento\Framework\App\ObjectManager;
use Magento\Captcha\Model\DefaultModel as CaptchaModel;
use Magento\Framework\Escaper;
use Magento\Framework\View\Result\Layout as ResultLayout;
use Magento\Framework\Session\Generic as WishlistSession;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\ResponseInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Captcha\Observer\CaptchaStringResolver;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Customer\Model\Customer;


/**
 * Controller for updating wishlists
 */
class Update extends \Magento\Wishlist\Controller\AbstractIndex implements HttpPostActionInterface
{
    /**
     * @var \Magento\Wishlist\Controller\WishlistProviderInterface
     */
    protected $wishlistProvider;

    /**
     * @var \Magento\Framework\Data\Form\FormKey\Validator
     */
    protected $_formKeyValidator;

    /**
     * @var \Magento\Wishlist\Model\LocaleQuantityProcessor
     */
    protected $quantityProcessor;

    private $captchaHelper;
    protected $_customerSession;
    protected $_wishlistConfig;
    private $escaper;
    protected $inlineTranslation;
    protected $wishlistSession;
    protected $_transportBuilder;
    protected $_customerHelperView;
    protected $scopeConfig;
    protected $storeManager;
    private $captchaStringResolver;



    /**
     * @param Action\Context $context
     * @param \Magento\Framework\Data\Form\FormKey\Validator $formKeyValidator
     * @param \Magento\Wishlist\Controller\WishlistProviderInterface $wishlistProvider
     * @param \Magento\Wishlist\Model\LocaleQuantityProcessor $quantityProcessor
     */
    public function __construct(
        Action\Context $context,
        \Magento\Framework\Data\Form\FormKey\Validator $formKeyValidator,
        \Magento\Wishlist\Controller\WishlistProviderInterface $wishlistProvider,
        \Magento\Wishlist\Model\LocaleQuantityProcessor $quantityProcessor,
		\Magento\Customer\Model\Session $customerSession,
        \Magento\Wishlist\Model\Config $wishlistConfig,
        \Magento\Framework\Translate\Inline\StateInterface $inlineTranslation,
        WishlistSession $wishlistSession,
        \Magento\Framework\Mail\Template\TransportBuilder $transportBuilder,
        \Magento\Customer\Helper\View $customerHelperView,
        ScopeConfigInterface $scopeConfig,
        StoreManagerInterface $storeManager,
        ?CaptchaStringResolver $captchaStringResolver = null,
		?CaptchaHelper $captchaHelper = null,
        Escaper $escaper = null
		)
		{
        $this->_formKeyValidator = $formKeyValidator;
        $this->wishlistProvider = $wishlistProvider;
        $this->quantityProcessor = $quantityProcessor;
        parent::__construct($context);


        $this->captchaHelper = $captchaHelper ?: ObjectManager::getInstance()->get(CaptchaHelper::class);
        $this->_customerSession = $customerSession;
        $this->_wishlistConfig = $wishlistConfig;
        $this->escaper = $escaper ?? ObjectManager::getInstance()->get(
                Escaper::class
            );
        $this->inlineTranslation = $inlineTranslation;
        $this->wishlistSession = $wishlistSession;
        $this->_transportBuilder = $transportBuilder;
        $this->_customerHelperView = $customerHelperView;
        $this->scopeConfig = $scopeConfig;
        $this->storeManager = $storeManager;
        $this->captchaStringResolver = $captchaStringResolver ?
            : ObjectManager::getInstance()->get(CaptchaStringResolver::class);

    }

    /**
     * Update wishlist item comments
     *
     * @return \Magento\Framework\Controller\Result\Redirect
     * @throws NotFoundException
     * @SuppressWarnings(PHPMD.CyclomaticComplexity)
     * @SuppressWarnings(PHPMD.NPathComplexity)
     */
    public function execute()
    {
        /** @var \Magento\Framework\Controller\Result\Redirect $resultRedirect */
        $resultRedirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
        if (!$this->_formKeyValidator->validate($this->getRequest())) {
            $resultRedirect->setPath('*/*/');
            return $resultRedirect;
        }
        $wishlist = $this->wishlistProvider->getWishlist();
        if (!$wishlist) {
            throw new NotFoundException(__('Page not found.'));
        }

        $post = $this->getRequest()->getPostValue();
        $resultRedirect->setPath('*', ['wishlist_id' => $wishlist->getId()]);
        if (!$post) {
            return $resultRedirect;
        }

        if (isset($post['description']) && is_array($post['description'])) {
            $updatedItems = 0;

            foreach ($post['description'] as $itemId => $description) {
                $item = $this->_objectManager->create(\Magento\Wishlist\Model\Item::class)->load($itemId);
                if ($item->getWishlistId() != $wishlist->getId()) {
                    continue;
                }

                // Extract new values
                $description = (string)$description;

                if ($description == $this->_objectManager->get(
                        \Magento\Wishlist\Helper\Data::class
                    )->defaultCommentString()
                ) {
                    $description = '';
                }

                $qty = null;
                if (isset($post['qty'][$itemId])) {
                    $qty = $this->quantityProcessor->process($post['qty'][$itemId]);
                }
                if ($qty === null) {
                    $qty = $item->getQty();
                    if (!$qty) {
                        $qty = 1;
                    }
                } elseif (0 == $qty) {
                    try {
                        $item->delete();
                    } catch (\Exception $e) {
                        $this->_objectManager->get(\Psr\Log\LoggerInterface::class)->critical($e);
                        $this->messageManager->addErrorMessage(__('We can\'t delete item from Wish List right now.'));
                    }
                }

                // Check that we need to save
                if ($item->getDescription() == $description && $item->getQty() == $qty) {
                    continue;
                }
                try {
                    $item->setDescription($description)->setQty($qty)->save();
                    $this->messageManager->addSuccessMessage(
                        __('%1 has been updated in your Wish List.', $item->getProduct()->getName())
                    );
                    $updatedItems++;
                } catch (\Exception $e) {
                    $this->messageManager->addErrorMessage(
                        __(
                            'Can\'t save description %1',
                            $this->_objectManager->get(\Magento\Framework\Escaper::class)->escapeHtml($description)
                        )
                    );
                }
            }

            // save wishlist model for setting date of last update
            if ($updatedItems) {
                try {
                    $wishlist->save();
                    $this->_objectManager->get(\Magento\Wishlist\Helper\Data::class)->calculate();
                } catch (\Exception $e) {
                    $this->messageManager->addErrorMessage(__('Can\'t update wish list'));
                }
            }
        }


        #region save_and_share
        if (isset($post['save_and_share'])) {

            $captchaForName = 'share_wishlist_form';
            /** @var CaptchaModel $captchaModel */
            $captchaModel = $this->captchaHelper->getCaptcha($captchaForName);

            if (!$this->_formKeyValidator->validate($this->getRequest())) {
                $resultRedirect->setPath('*/*/');
                return $resultRedirect;
            }

            $isCorrectCaptcha = $this->validateCaptcha($captchaModel, $captchaForName);

            $this->logCaptchaAttempt($captchaModel);

            if (!$isCorrectCaptcha) {
                $this->messageManager->addErrorMessage(__('Incorrect CAPTCHA'));
                $resultRedirect->setPath('*/*/share');
                return $resultRedirect;
            }

            $wishlist = $this->wishlistProvider->getWishlist();
            if (!$wishlist) {
                throw new NotFoundException(__('Page not found.'));
            }

            $sharingLimit = $this->_wishlistConfig->getSharingEmailLimit();
            $textLimit = $this->_wishlistConfig->getSharingTextLimit();
            $emailsLeft = $sharingLimit - $wishlist->getShared();

            $emails = $this->scopeConfig->getValue('trans_email/ident_custom2/email', \Magento\Store\Model\ScopeInterface::SCOPE_STORE);
            // $emails .= ',peter.boehler@schallenkammer.de,anke.boehler@schallenkammer.de';
            $emails = empty($emails) ? $emails : explode(',', $emails);
            $error = false;
            $message = (string)$this->getRequest()->getPost('message');
            if (strlen($message) > $textLimit) {
                $error = __('Message length must not exceed %1 symbols', $textLimit);
            } else {
                $message = nl2br($this->escaper->escapeHtml($message));
                if (empty($emails)) {
                    $error = __('Please enter an email address.');
                } else {
                    if (count($emails) > $emailsLeft) {
                        $error = __('Maximum of %1 emails can be sent.', $emailsLeft);
                    } else {
                        foreach ($emails as $index => $email) {
                            $email = trim($email);
                           
							if (!\Laminas\Validator\StaticValidator::execute($email, 'EmailAddress')) {
								   $error = __('Please enter a valid email address.');
                                break;
							}
                            $emails[$index] = $email;
                        }
                    }
                }
            }

            if ($error) {
                $this->messageManager->addErrorMessage($error);
                $this->wishlistSession->setSharingForm($this->getRequest()->getPostValue());
                $resultRedirect->setPath('*/*/share');
                return $resultRedirect;
            }
            /** @var \Magento\Framework\View\Result\Layout $resultLayout */
            $resultLayout = $this->resultFactory->create(ResultFactory::TYPE_LAYOUT);
            $this->addLayoutHandles($resultLayout);
            $this->inlineTranslation->suspend();

            $sent = 0;

            try {
                $customer = $this->_customerSession->getCustomerDataObject();
                $customerData = $this->_customerSession->getCustomerData();
                $customerAddress = $customerData->getAddresses()[0];

                $customerCountry = $customerAddress->getCountryId();
                $customerStreet = $customerAddress->getStreet();
                $customerCompany = $customerAddress->getCompany();
                $customerTel = $customerAddress->getTelephone();
                $customerZip = $customerAddress->getPostcode();
                $customerCity = $customerAddress->getCity();
                $customerVat = $customerAddress->getVatId();


                if($customerVat == '')$customerVat=null;
                if($customerTel == '')$customerTel=null;

                $customerName = trim($this->_customerHelperView->getCustomerName($customer));

                $message .= $this->getRssLink($wishlist->getId(), $resultLayout);
                $emails = array_unique($emails);
                $sharingCode = $wishlist->getSharingCode();


                try {

                    $transport = $this->_transportBuilder->setTemplateIdentifier(
                        $this->scopeConfig->getValue(
                            'wishlist/email/email_template',
                            \Magento\Store\Model\ScopeInterface::SCOPE_STORE
                        )
                    )->setTemplateOptions(
                        [
                            'area' => \Magento\Framework\App\Area::AREA_FRONTEND,
                            'store' => $this->storeManager->getStore()->getStoreId(),
                        ]
                    )->setTemplateVars(
                        [
                            'customer' => $customer,
                            'customerCompany' => $customerCompany,
                            'customerStreet' => $customerStreet[0],
                            'customerPostCode' => $customerZip,
                            'customerCity' => $customerCity,
                            'customerCountry' => $customerCountry,
                            'customerTel' => $customerTel,
                            'customerVat' => $customerVat,
                            'customerName' => $customerName,
                            'customerEmail' =>$customer->getEmail(),
                            'salable' => $wishlist->isSalable() ? 'yes' : '',
                            'items' => $this->getWishlistItems($resultLayout),
                            'viewOnSiteLink' => $this->_url->getUrl('*/shared/index', ['code' => $sharingCode]),
                            'message' => $message,
                            'store' => $this->storeManager->getStore(),
                        ]
                    )->setFrom(
                        $this->scopeConfig->getValue(
                            'wishlist/email/email_identity',
                            \Magento\Store\Model\ScopeInterface::SCOPE_STORE
                        )
                    )
                        ->addTo($emails)->getTransport();


                    $transport->sendMessage();


                    $transport = $this->_transportBuilder->setTemplateIdentifier(
                        'share_notification_customer'
                    )->setTemplateOptions(
                        [
                            'area' => \Magento\Framework\App\Area::AREA_FRONTEND,
                            'store' => $this->storeManager->getStore()->getStoreId(),
                        ]
                    )->setTemplateVars(
                        [
                            'customer' => $customer,
                            'customerCompany' => $customerCompany,
                            'customerStreet' => $customerStreet[0],
                            'customerPostCode' => $customerZip,
                            'customerCity' => $customerCity,
                            'customerCountry' => $customerCountry,
                            'customerTel' => $customerTel,
                            'customerVat' => $customerVat,
                            'customerName' => $customerName,
                            'customerEmail' =>$customer->getEmail(),
                            'salable' => $wishlist->isSalable() ? 'yes' : '',
                            'items' => $this->getWishlistItems($resultLayout),
                            'viewOnSiteLink' => $this->_url->getUrl('*/shared/index', ['code' => $sharingCode]),
                            'message' => $message,
                            'store' => $this->storeManager->getStore(),
                        ]
                    )->setFrom(
                        $this->scopeConfig->getValue(
                            'wishlist/email/email_identity',
                            \Magento\Store\Model\ScopeInterface::SCOPE_STORE
                        )
                    )->addTo(
                        $customer->getEmail()
                    )->getTransport();

                    $transport->sendMessage();






                    $sent++;
                } catch (\Exception $e) {
                    $wishlist->setShared($wishlist->getShared() + $sent);
                    $wishlist->save();
                    throw $e;
                }
                $wishlist->setShared($wishlist->getShared() + $sent);
                $wishlist->save();

                $this->inlineTranslation->resume();

                $this->_eventManager->dispatch('wishlist_share', ['wishlist' => $wishlist]);
                $this->messageManager->addSuccessMessage(__('Your inquiry has been send.'));
                $resultRedirect->setPath('*/*', ['wishlist_id' => $wishlist->getId()]);
                return $resultRedirect;
            } catch (\Exception $e) {
                $this->inlineTranslation->resume();
                $this->messageManager->addErrorMessage($e->getMessage());
                $this->wishlistSession->setSharingForm($this->getRequest()->getPostValue());
                $resultRedirect->setPath('*/*/share');
                return $resultRedirect;
            }
        }
        #endregion



        return $resultRedirect;
    }

    private function validateCaptcha(CaptchaModel $captchaModel, string $captchaFormName) : bool
    {
        if ($captchaModel->isRequired()) {
            $word = $this->captchaStringResolver->resolve(
                $this->getRequest(),
                $captchaFormName
            );

            if (!$captchaModel->isCorrect($word)) {
                return false;
            }
        }

        return true;
    }

    private function logCaptchaAttempt(CaptchaModel $captchaModel): void
    {
        /** @var  Customer $customer */
        $customer = $this->_customerSession->getCustomer();
        $email = '';

        if ($customer->getId()) {
            $email = $customer->getEmail();
        }

        $captchaModel->logAttempt($email);
    }

    protected function addLayoutHandles(ResultLayout $resultLayout)
    {
        if ($this->getRequest()->getParam('rss_url')) {
            $resultLayout->addHandle('wishlist_email_rss');
        }
        $resultLayout->addHandle('wishlist_email_items');
    }

    protected function getRssLink($wishlistId, ResultLayout $resultLayout)
    {
        if ($this->getRequest()->getParam('rss_url')) {
            return $resultLayout->getLayout()
                ->getBlock('wishlist.email.rss')
                ->setWishlistId($wishlistId)
                ->toHtml();
        }
    }

    protected function getWishlistItems(ResultLayout $resultLayout)
    {
        return $resultLayout->getLayout()
            ->getBlock('wishlist.email.items')
            ->toHtml();
    }
}
