<?php

namespace CleverReach\CleverReachIntegration\Model\Plugin\Checkout;

use Magento\Checkout\Api\Data\ShippingInformationInterface;
use Magento\Checkout\Model\Session;
use Magento\Checkout\Model\ShippingInformationManagement as ShippingManagement;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Quote\Model\QuoteRepository;

/**
 * Class ShippingInformationManagement
 *
 * @package CleverReach\CleverReachIntegration\Model\Plugin\Checkout
 */
class ShippingInformationManagement
{
    /**
     * @var QuoteRepository
     */
    protected $_quoteRepository;

    /**
     * @var Session
     */
    private $session;

    /**
     * @param Session $session
     * @param QuoteRepository $quoteRepository
     */
    public function __construct(
        Session $session,
        QuoteRepository $quoteRepository
    ) {
        $this->session = $session;
        $this->_quoteRepository = $quoteRepository;
    }

    /**
     * @param ShippingManagement $subject
     * @param int $cartId
     * @param ShippingInformationInterface $addressInformation
     *
     * @return void
     *
     * @throws NoSuchEntityException
     */
    public function beforeSaveAddressInformation(
        ShippingManagement $subject,
        int $cartId,
        ShippingInformationInterface $addressInformation
    ): void {
        $newsletterSubscribe = false;

        if (($extAttributes = $addressInformation->getExtensionAttributes())
            // @phpstan-ignore-next-line
            && $extAttributes->getNewsletterSubscribe()
        ) {
            // $extAttributes->getNewsletterSubscribe() if checked is '1', otherwise is ''
            $newsletterSubscribe = true;
        }

        $quote = $this->_quoteRepository->getActive($cartId);
        // @phpstan-ignore-next-line
        $this->session->setData($quote->getId(), $newsletterSubscribe);
    }
}
