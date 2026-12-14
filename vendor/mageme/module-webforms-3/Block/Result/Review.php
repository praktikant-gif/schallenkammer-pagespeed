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

namespace MageMe\WebForms\Block\Result;

use MageMe\WebForms\Api\Data\ResultInterface;
use MageMe\WebForms\Helper\TranslationHelper;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\Element\Template;

class Review extends Template
{
    /**
     * @var string
     */
    protected $_template = 'MageMe_WebForms::result/review.phtml';

    /**
     * @var ResultInterface|null
     */
    protected $result;

    /**
     * @var array
     */
    protected $options = [
        'skip_fields' => []
    ];

    /**
     * @var string|null
     */
    protected $uid;

    /**
     * @var TranslationHelper
     */
    protected $translationHelper;

    public function __construct(
        TranslationHelper $translationHelper,
        Template\Context  $context,
        array             $options = [])
    {
        parent::__construct($context, $options);
        $this->translationHelper = $translationHelper;
    }

    /**
     * @return string|null
     */
    public function getUid(): ?string
    {
        return $this->uid;
    }

    /**
     * @param string|null $uid
     * @return $this
     */
    public function setUid(?string $uid): Review
    {
        $this->uid = $uid;
        return $this;
    }

    /**
     * @return array
     */
    public function getOptions(): array
    {
        return $this->options;
    }

    /**
     * @param array $options
     * @return Review
     */
    public function setOptions(array $options): Review
    {
        $this->options = $options;
        return $this;
    }

    /**
     * @return ResultInterface|null
     */
    public function getResult(): ?ResultInterface
    {
        return $this->result;
    }

    /**
     * @param ResultInterface $result
     * @return Review
     */
    public function setResult(ResultInterface $result): Review
    {
        $this->result = $result;
        return $this;
    }

    /**
     * @throws NoSuchEntityException
     */
    public function applyTranslation(?string $str): ?string
    {
        return $this->translationHelper->applyTranslation($str);
    }
}