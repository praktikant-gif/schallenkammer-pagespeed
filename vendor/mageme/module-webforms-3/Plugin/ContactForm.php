<?php
/**
 * MageMe
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the MageMe.com license that is
 * available through the world-wide-web at this URL:
 * https://mageme.com/license
 *
 * DISCLAIMER
 *
 * Do not edit or add to this file if you wish to upgrade this extension to a newer
 * version in the future.
 *
 * Copyright (c) MageMe (https://mageme.com)
 **/

namespace MageMe\WebForms\Plugin;

use MageMe\WebForms\Api\Data\FormInterface;
use MageMe\WebForms\Block\Form;
use MageMe\WebForms\Helper\ConfigHelper;
use Magento\Framework\Exception\LocalizedException;
use Magento\Store\Model\StoreManagerInterface;

class ContactForm
{
    /**
     * @var ConfigHelper
     */
    private $configHelper;
    /**
     * @var StoreManagerInterface
     */
    private $storeManager;

    /**
     * ContactForm constructor.
     *
     * @param StoreManagerInterface $storeManager
     * @param ConfigHelper $configHelper
     */
    public function __construct(
        StoreManagerInterface $storeManager,
        ConfigHelper          $configHelper
    ) {
        $this->configHelper = $configHelper;
        $this->storeManager = $storeManager;
    }

    /**
     * @param \Magento\Contact\Block\ContactForm $contactForm
     * @throws LocalizedException
     */
    public function beforeToHtml(\Magento\Contact\Block\ContactForm $contactForm)
    {
        $storeId = $this->storeManager->getStore()->getId();
        if ($this->configHelper->getContactsFormEnable($storeId)) {

            $contactForm->setTemplate('MageMe_WebForms::contact/form.phtml');

            $block = $contactForm->getLayout()->createBlock(Form::class, 'webforms.contact.form', [
                'data' => [
                    FormInterface::ID => $this->configHelper->getContactsFormWebform($storeId),
                ],
            ]);
            $contactForm->append($block);
        }
    }
}
