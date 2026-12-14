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

namespace MageMe\WebForms\Controller\File;

use Exception;
use MageMe\WebForms\Api\Data\TmpFileDropzoneInterface;
use MageMe\WebForms\Api\TmpFileDropzoneRepositoryInterface;
use MageMe\WebForms\Controller\AbstractAction;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Response\HttpFactory;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\Result\PageFactory;
use Psr\Log\LoggerInterface;

class DropzoneCheck extends AbstractAction
{
    /**
     * @var HttpFactory
     */
    private $httpFactory;
    /**
     * @var TmpFileDropzoneRepositoryInterface
     */
    private $tmpFileDropzoneRepository;
    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * DropzoneCheck constructor.
     *
     * @param LoggerInterface $logger
     * @param TmpFileDropzoneRepositoryInterface $tmpFileDropzoneRepository
     * @param HttpFactory $httpFactory
     * @param Context $context
     * @param PageFactory $pageFactory
     */
    public function __construct(
        LoggerInterface                    $logger,
        TmpFileDropzoneRepositoryInterface $tmpFileDropzoneRepository,
        HttpFactory                        $httpFactory,
        Context                            $context,
        PageFactory                        $pageFactory
    ) {
        parent::__construct($context, $pageFactory);
        $this->httpFactory               = $httpFactory;
        $this->tmpFileDropzoneRepository = $tmpFileDropzoneRepository;
        $this->logger                    = $logger;
    }

    /**
     * @inheritDoc
     */
    public function execute()
    {
        $hash   = $this->request->getParam('hash');
        $result = [
            'success' => false,
        ];
        if ($hash) {

            /** @var TmpFileDropzoneInterface $file */
            try {
                $file              = $this->tmpFileDropzoneRepository->getByHash($hash);
                $result['success'] = (bool)$file->getId();
            } catch (NoSuchEntityException $e) {
                $result['success'] = false;
            } catch (Exception $e) {
                $result['success'] = false;
                $this->logger->error($e);
            }
        }
        $json       = json_encode($result);
        $resultHttp = $this->httpFactory->create();
        $resultHttp->setNoCacheHeaders();
        $resultHttp->setHeader('Content-Type', 'text/plain', true);
        $resultHttp->setHeader('X-Robots-Tag', 'noindex', true);
        return $resultHttp->setContent($json);
    }

}