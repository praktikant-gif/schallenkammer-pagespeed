<?php
/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */

namespace Wyomind\ElasticsearchCore\Helper;

use Magento\Backend\App\Area\FrontNameResolver;
use Magento\Customer\Model\ResourceModel\Group\Collection;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\Data\Form\FormKey;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Module\Manager;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Utilities
 * 
 */
class Data extends AbstractHelper
{

    /**
     * @var StoreManagerInterface|null
     */
    protected $_storeManager = null;

    /**
     * @var FormKey
     */
    protected $_formKey = null;

    /**
     * @var Manager|null
     */
    protected $_moduleManager = null;

    /**
     * @var Session|null
     */
    protected $_customerSession = null;
    /**
     * @var Collection
     */
    protected $groupCollection;

    /**
     * Constructor.
     * @param Context $context
     * @param StoreManagerInterface $storeManager
     * @param FormKey $formKey
     * @param Session $customerSession
     * @param Collection $groupCollection
     */
    public function __construct(
        Context $context,
        StoreManagerInterface $storeManager,
        FormKey $formKey,
        Session $customerSession,
        Collection $groupCollection
    ) {
    
        $this->_storeManager = $storeManager;
        $this->_formKey = $formKey;
        $this->_moduleManager = $context->getModuleManager();
        $this->_customerSession = $customerSession;
        $this->groupCollection = $groupCollection;
        parent::__construct($context);
    }

    /**
     * @return string
     * @throws NoSuchEntityException
     */
    public function getCurrentStoreCode()
    {
        return $this->_storeManager->getStore()->getCode();
    }

    /**
     * @return int
     * @throws NoSuchEntityException
     */
    public function getCurrentStoreId()
    {
        return $this->_storeManager->getStore()->getId();
    }

    /**
     * Get the elastic.php url for ajax requests
     * @param mixed $store
     * @return string
     * @throws NoSuchEntityException
     */
    public function getElasticsearchUrl($store = null)
    {
        /** @var \Magento\Store\Model\Store $store */
        $store = $this->_storeManager->getStore($store);
        $url = sprintf(
            '%selastic.php',
            $store->getBaseUrl(UrlInterface::URL_TYPE_WEB, $store->isCurrentlySecure())
        );

        return $url;
    }

    /**
     * Get the form key
     * @return string
     */
    public function getFormKey()
    {
        return $this->_formKey->getFormKey();
    }


    /**
     * In the admin ?
     * @return boolean
     */
    public function isAdmin()
    {
        $om = ObjectManager::getInstance();
        $appState = $om->get('\Magento\Framework\App\State');
        $areaCode = $appState->getAreaCode();
        return $areaCode == FrontNameResolver::AREA_CODE ? true : false;
    }


    /**
     * Camelcapsize string
     * @param string $string
     * @return string
     */
    public function camelize($string)
    {
        return str_replace(" ", "", ucwords(str_replace("_", " ", $string)));
    }

    /**
     * @return int
     */
    public function getCustomerGroupId()
    {
        if ($this->_customerSession->isLoggedIn()) {
            return $this->_customerSession->getCustomer()->getGroupId();
        } else {
            return 0;
        }
    }

    /**
     * @return string
     */
    public function getNotificationMessage()
    {
        $message = __("Get the most of Elasticsearch!") . "<br/>";
        $message .= __("Upgrade to ");
        $tmpMessage = "";
        if (!$this->_moduleManager->isEnabled('Wyomind_ElasticsearchMultifacetedAutocomplete')) {
            $tmpMessage .= "<a href='https://www.wyomind.com/magento2/elasticsearch-multifaceted-autocomplete-magento-2.html'>Elasticsearch Multifaceted Autocomplete</a>";
        }
        if (!$this->_moduleManager->isEnabled('Wyomind_ElasticsearchLayeredNavigation')) {
            if (!$this->_moduleManager->isEnabled('Wyomind_ElasticsearchMultifacetedAutocomplete')) {
                $tmpMessage .= __(" and ");
            }
            $tmpMessage .= "<a href='https://www.wyomind.com/magento2/elasticsearch-layered-navigation-magento-2.html'>Elasticsearch Layered Navigation</a>";
        }
        if ($tmpMessage != "") {
            $tmpMessage .= ".";
            return $message . $tmpMessage;
        } else {
            return "";
        }
    }


    /**
     * @return array
     */
    public function getAllStoreviews()
    {
        $stores = $this->_storeManager->getStores();
        $storesData = [];
        foreach ($stores as $key => $value) {
            $storesData[] = ['label' => $value['name'], 'code' => $value['code']];
        }
        return $storesData;
    }

    /**
     * @return array
     */
    public function getCustomerGroups()
    {
        $customerGroups = $this->groupCollection->toOptionArray();
        return $customerGroups;
    }
}
