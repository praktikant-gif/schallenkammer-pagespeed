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

use Exception;
use MageMe\WebForms\Block\Form\Element\Script\Validation as ValidationScript;
use MageMe\WebForms\Controller\AbstractAction;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Response\HttpFactory;
use Magento\Framework\View\Result\PageFactory;

class Validation extends AbstractAction
{
    /**
     * @var HttpFactory
     */
    private $httpFactory;

    /**
     * @var ValidationScript
     */
    private $validationBlock;

    /**
     * @param HttpFactory $httpFactory
     * @param Context $context
     * @param PageFactory $pageFactory
     * @param ValidationScript $validationBlock
     */
    public function __construct(
        HttpFactory      $httpFactory,
        Context          $context,
        PageFactory      $pageFactory,
        ValidationScript $validationBlock
    )
    {
        parent::__construct($context, $pageFactory);
        $this->httpFactory     = $httpFactory;
        $this->validationBlock = $validationBlock;
    }

    /**
     * @inheritDoc
     * @throws Exception
     */
    public function execute()
    {
        $resultHttp = $this->httpFactory->create();
        $resultHttp->setNoCacheHeaders();
        $resultHttp->setHeader('Content-Type', 'text/html', true);
        return $resultHttp->setContent($this->validationBlock->toHtml());
    }
}