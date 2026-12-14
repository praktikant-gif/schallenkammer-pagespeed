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

namespace MageMe\WebForms\Controller\Form;

use MageMe\WebForms\Api\Data\FormInterface;
use MageMe\WebForms\Api\FormRepositoryInterface;
use MageMe\WebForms\Controller\AbstractAction;
use MageMe\WebForms\Helper\Result\PostHelper;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Result\PageFactory;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManager;

class Review extends AbstractAction
{

    /**
     * @var StoreManager
     */
    private $storeManager;
    /**
     * @var FormRepositoryInterface
     */
    private $formRepository;

    /**
     * @var PostHelper
     */
    private $resultPostHelper;

    /**
     * @var \MageMe\WebForms\Block\Result\Review
     */
    private $review;
    /**
     * @var UrlInterface
     */
    private $urlBuilder;
    /**
     * @var ScopeConfigInterface
     */
    private $scopeConfig;

    /**
     * @param \MageMe\WebForms\Block\Result\Review $review
     * @param PostHelper $resultPostHelper
     * @param FormRepositoryInterface $formRepository
     * @param StoreManager $storeManager
     * @param UrlInterface $urlBuilder
     * @param ScopeConfigInterface $scopeConfig
     * @param Context $context
     * @param PageFactory $pageFactory
     */
    public function __construct(
        \MageMe\WebForms\Block\Result\Review $review,
        PostHelper                           $resultPostHelper,
        FormRepositoryInterface              $formRepository,
        StoreManager                         $storeManager,
        UrlInterface                         $urlBuilder,
        ScopeConfigInterface                 $scopeConfig,
        Context                              $context,
        PageFactory                          $pageFactory
    )
    {
        parent::__construct($context, $pageFactory);
        $this->storeManager     = $storeManager;
        $this->formRepository   = $formRepository;
        $this->resultPostHelper = $resultPostHelper;
        $this->review           = $review;
        $this->urlBuilder       = $urlBuilder;
        $this->scopeConfig      = $scopeConfig;
    }

    /**
     * @inheritDoc
     */
    public function execute()
    {
        if ($this->request->getHeader('User-Agent') &&
            preg_match('/(bot|spider|crawler)/i', $this->request->getHeader('User-Agent'))) {
            $resultJson = $this->resultFactory->create(ResultFactory::TYPE_JSON);
            $resultJson->setHttpResponseCode(403);
            $resultJson->setHeader('X-Robots-Tag', 'noindex, nofollow');
            return $resultJson;
        }

        $data   = ["success" => false, "html" => '', "errors" => []];
        $formId = (int)$this->request->getParam(FormInterface::ID);
        $uid    = (string)$this->request->getParam('uid');
        if (!$formId || !$uid || !$this->getRequest()->getParam('form_key')) return $this->response->setRedirect($this->getNoRouteUrl());
        try {
            $form = $this->formRepository->getById($formId, $this->storeManager->getStore()->getId());
            if (!$form->getIsActive()) {
                $data["errors"][] = __('Web-form is not active.');
                return $this->resultJson($data)->setHeader('X-Robots-Tag', 'noindex');
            }
        } catch (NoSuchEntityException $e) {
            return $this->response->setRedirect($this->getNoRouteUrl());
        }

        $reviewData     = $this->resultPostHelper->getReviewData($form);
        $data["errors"] = array_merge($data["errors"], $reviewData["errors"]);
        if (!$reviewData['success']) {
            $htmlErrors = "";
            if (!empty($data["errors"])) {
                if (count($reviewData["errors"]) > 1) {
                    foreach ($reviewData["errors"] as $err) {
                        $htmlErrors .= '<p>' . $err . '</p>';
                    }
                    $data["errors"] = $htmlErrors;
                } else {
                    $data["errors"] = $reviewData["errors"][0];
                }
            } else {
                $data["errors"] = __("Undefined error");
            }
            return $this->resultJson($data)->setHeader('X-Robots-Tag', 'noindex');
        }
        $data['html']    = $this->review
            ->setUid($uid)
            ->setResult($reviewData['model'])
            ->toHtml();
        $data['success'] = true;

        return $this->resultJson($data)->setHeader('X-Robots-Tag', 'noindex');
    }

    /**
     * @param array $data
     * @return Json|(Json&ResultInterface)|ResultInterface
     */
    private function resultJson(array $data)
    {
        $resultJson = $this->resultFactory->create(ResultFactory::TYPE_JSON);
        $resultJson->setData($data);
        return $resultJson;
    }

    /**
     * No Route url
     *
     * @return string
     */
    public function getNoRouteUrl(): string
    {
        $defaultNoRouteUrl = $this->scopeConfig->getValue(
            'web/default/no_route',
            ScopeInterface::SCOPE_STORE
        );
        return $this->urlBuilder->getUrl($defaultNoRouteUrl);
    }
}