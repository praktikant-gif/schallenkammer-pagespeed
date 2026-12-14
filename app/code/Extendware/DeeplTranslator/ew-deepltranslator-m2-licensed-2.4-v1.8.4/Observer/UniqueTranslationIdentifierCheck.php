<?php
/*
 * web-vision GmbH
 * Do not edit or add to this file if you wish to upgrade Magento to newer
 * versions in the future. If you wish to customize Magento for your
 * needs please refer to https://www.web-vision.de for more information.
 * @category    Extendware
 * @copyright   Copyright (c) 2001-2023 web-vision GmbH (https://www.web-vision.de)
 * @author      Mahesh Makwana <mmakwana@web-vision.de>
 */
namespace Extendware\DeeplTranslator\Observer;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Cms\Model\ResourceModel\Page\CollectionFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Message\ManagerInterface as MessageManagerInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\App\ActionFlag;

class UniqueTranslationIdentifierCheck implements ObserverInterface
{
    /**
     * @var StoreManagerInterface
     */
    protected $storeManager;

    /**
     * @var RequestInterface
     */
    protected $request;

    /**
     * @var UrlInterface
     */
    protected $_urlInterface;

    /**
     * @var ActionFlag
     */
    protected $actionFlag;

    /**
     * @var MessageManagerInterface
     */
    private $messageManager;

    /**
     * @var CollectionFactory
     */
    private $pageCollectionFactory;

    /**
     * @param StoreManagerInterface $storeManager
     * @param RequestInterface $request
     * @param CollectionFactory $pageCollectionFactory
     * @param UrlInterface $urlInterface
     * @param ActionFlag $actionFlag
     * @param MessageManagerInterface $messageManager
     */
    public function __construct(
        StoreManagerInterface $storeManager,
        RequestInterface      $request,
        CollectionFactory     $pageCollectionFactory,
        UrlInterface $urlInterface,
        ActionFlag $actionFlag,
        MessageManagerInterface $messageManager
    ) {
        $this->storeManager = $storeManager;
        $this->request = $request;
        $this->pageCollectionFactory = $pageCollectionFactory;
        $this->_urlInterface = $urlInterface;
        $this->actionFlag = $actionFlag;
        $this->messageManager = $messageManager;
    }

    /**
     * Observer to check translation identifier when saved
     *
     * @param Observer $observer
     * @return void
     * @throws \Magento\Framework\Exception\LocalizedException
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function execute(Observer $observer)
    {
        $postData = $this->request->getPostValue();
        $message  = (__('This Translation Identifier is already reserved.'));
        $customRedirectionUrl = $this->_urlInterface->getUrl('cms/page/index');

        try{
            if ($postData['unique_identifier'])    {
                $allStore = count($this->storeManager->getStores());
                $checkIdemtifire = "main_table.page_id = cms_store.page_id";
                $pageColl = $this->pageCollectionFactory->create();
                $pageColl->addFieldToFilter('unique_identifier', $postData['unique_identifier']);
                $pageColl->getSelect()->join(
                    ['cms_store' => 'cms_page_store'],
                    $checkIdemtifire,
                    ["store_id"]
                );
                $pageCount = count($pageColl->getData());
                if (($allStore <= $pageCount)||((array_search(0, array_column($pageColl->getData(), 'store_id')) !== FALSE))) {
                    // Checking existing page ids for all store
                    if($postData['page_id']) {
                        if (array_search($postData['page_id'], array_column($pageColl->getData(), 'page_id')) !== FALSE) {
                            return $this;
                        }
                    }

                    $this->messageManager->addErrorMessage($message);
                    $this->actionFlag->set('', \Magento\Framework\App\Action\Action::FLAG_NO_DISPATCH, true);
                    $controller = $observer->getControllerAction();
                    $response = $controller->getResponse();
                    return $response->setRedirect($customRedirectionUrl);
                } elseif (($pageCount)&&((array_search(0, $postData['store_id']) !== FALSE))) {
                    // Checking new page ids for all store
                        if($postData['page_id']) {
                            if (array_search($postData['page_id'], array_column($pageColl->getData(), 'page_id')) !== FALSE) {
                                return $this;
                            }
                        }

                        $this->messageManager->addErrorMessage($message);
                        $this->actionFlag->set('', \Magento\Framework\App\Action\Action::FLAG_NO_DISPATCH, true);
                        $controller = $observer->getControllerAction();
                        $response = $controller->getResponse();
                        return $response->setRedirect($customRedirectionUrl);
                } elseif ($pageCount) {
                    // Checking Already added page store ids
                    $pageStoreArray = array_column($pageColl->getData(), 'store_id');
                    $diffArray = array_intersect($pageStoreArray, $postData['store_id']);
                    if($postData['page_id']) {
                        if (array_search($postData['page_id'], array_column($pageColl->getData(), 'page_id')) !== FALSE) {
                            return $this;
                        }
                    }

                    if (count($diffArray)) {
                        $this->messageManager->addErrorMessage($message);
                        $this->actionFlag->set('', \Magento\Framework\App\Action\Action::FLAG_NO_DISPATCH, true);
                        $controller = $observer->getControllerAction();
                        $response = $controller->getResponse();
                        return $response->setRedirect($customRedirectionUrl);
                    }
                }
            }
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (CouldNotSaveException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        }

        return $this;
    }
}
