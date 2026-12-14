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

namespace MageMe\WebForms\Block\Widget;

use MageMe\WebForms\Api\Data\FieldInterface;
use MageMe\WebForms\Api\Data\FormInterface;
use MageMe\WebForms\Api\Data\ResultInterface;
use MageMe\WebForms\Api\FormRepositoryInterface;
use MageMe\WebForms\Block\Result\Rating;
use MageMe\WebForms\Model;
use MageMe\WebForms\Model\ResourceModel;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\Element\Template;
use Magento\Theme\Block\Html\Pager;
use Magento\Widget\Block\BlockInterface;

/**
 *
 */
class Result extends Template implements BlockInterface
{
    /**
     * @var
     */
    protected $resultsCollection;

    /**
     * @var ResourceModel\Result\CollectionFactory
     */
    protected $resultCollectionFactory;

    /**
     * @var Pager
     */
    protected $htmlPagerBlock;

    /**
     * @var FormInterface
     */
    protected $form;

    /**
     * @var ResourceModel\FileDropzone\CollectionFactory
     */
    protected $fileCollectionFactory;

    /**
     * @var FormRepositoryInterface
     */
    protected $formRepository;

    /**
     * @param FormRepositoryInterface $formRepository
     * @param ResourceModel\FileDropzone\CollectionFactory $fileCollectionFactory
     * @param ResourceModel\Result\CollectionFactory $resultCollectionFactory
     * @param Pager $htmlPagerBlock
     * @param Template\Context $context
     * @param array $data
     */
    public function __construct(
        FormRepositoryInterface $formRepository,
        Model\ResourceModel\FileDropzone\CollectionFactory $fileCollectionFactory,
        ResourceModel\Result\CollectionFactory             $resultCollectionFactory,
        Pager                                              $htmlPagerBlock,
        Template\Context $context,
        array $data = [])
    {
        parent::__construct($context, $data);
        $this->htmlPagerBlock          = $htmlPagerBlock;
        $this->resultCollectionFactory = $resultCollectionFactory;
        $this->fileCollectionFactory   = $fileCollectionFactory;
        $this->formRepository   = $formRepository;
    }

    /**
     * @return ResourceModel\FileDropzone\Collection
     */
    public function getFileCollection(): ResourceModel\FileDropzone\Collection
    {
        return $this->fileCollectionFactory->create();
    }

    public function getFormId(): int
    {
        return (int)$this->getData(ResultInterface::FORM_ID);
    }

    /**
     * @return int
     */
    public function getImageWidth(): int
    {
        return (int)$this->getData('image_width') ?: 200;
    }

    /**
     * @return int
     */
    public function getImageHeight(): int
    {
        return (int)$this->getData('image_height') ?: 200;
    }

    /**
     * @return bool
     */
    public function getImageLink(): bool
    {
        return (bool)$this->getData('image_link');
    }

    /**
     * @return bool
     */
    public function getAllowUrlFilter(): bool
    {
        return (bool)$this->getData('allow_url_filter');
    }

    /**
     * @return array
     * @throws NoSuchEntityException
     */
    public function getStoreId(): array
    {
        $storeId = $this->getData('store_id') ?? $this->_storeManager->getStore()->getId();
        return explode(',', $storeId);
    }

    /**
     * @return $this
     * @throws LocalizedException
     */
    protected function _prepareLayout(): Result
    {
        parent::_prepareLayout();

        if ($toolbar = $this->htmlPagerBlock) {
            $pSize = $this->getData('page_size');
            $toolbar->setAvailableLimit([$pSize => $pSize, $pSize * 2 => $pSize * 2, $pSize * 3 => $pSize * 3]);
            $toolbar->setCollection($this->getResultsCollection());
            /** @noinspection PhpParamsInspection */
            $this->addChild('toolbar', $toolbar);
        }
        if ($rating = $this->getLayout()->createBlock(Rating::class)) {
            $rating->setData(ResultInterface::FORM_ID, $this->getForm()->getId());
            $this->setChild('rating', $rating);
        }

        return $this;
    }

    /**
     * Get a collection of approved submissions for the current store view
     *
     * @return ResourceModel\Result\Collection
     * @throws NoSuchEntityException
     * @throws LocalizedException
     */
    public function getResultsCollection(): ResourceModel\Result\Collection
    {
        $form = $this->getForm();
        if (null === $this->resultsCollection) {
            $this->resultsCollection = $this->resultCollectionFactory->create()->setLoadValues(true)
                ->addFilter(ResultInterface::STORE_ID, ['in' => $this->getStoreId()], 'public')
                ->addFilter(ResultInterface::FORM_ID, $form->getId())
                ->addFilter(ResultInterface::APPROVED, 1)
                ->addOrder(ResultInterface::CREATED_AT, 'desc');

            if($this->getAllowUrlFilter()) {
                $fields = $form->getFields();
                $this->applySecureFieldFilters($this->resultsCollection, $fields);
            }
        }

        return $this->resultsCollection;
    }

    /**
     * @return FormInterface
     * @throws NoSuchEntityException
     */
    public function getForm(): FormInterface
    {
        if (null === $this->form) {
            $this->form = $this->formRepository->getById($this->getFormId());
        }
        return $this->form;
    }

    /**
     * Validate field code to prevent injection attacks
     *
     * @param string $fieldCode
     * @return bool
     */
    protected function isValidFieldCode(string $fieldCode): bool
    {
        // Alphanumeric, underscore, hyphen only
        return preg_match('/^[a-zA-Z0-9_-]+$/', $fieldCode) === 1;
    }

    /**
     * Get the maximum allowed length for field input
     *
     * @return int
     */
    protected function getMaxLengthForField(): int
    {
        return 255;
    }

    /**
     * Sanitize input value
     *
     * @param mixed $value
     * @return string
     */
    protected function sanitizeFieldValue(string $value): string
    {
        // General sanitization for text/other fields
        // First escapes special characters
        $value = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');

        // Remove common SQL injection patterns
        $sqlPatterns = [
            '/(\s|;|--)/i',               // SQL comments
            '/\b(UNION|SELECT|INSERT|UPDATE|DELETE|DROP|ALTER)\b/i', // SQL commands
            '/[\'"\\\\]/'                 // Quote characters
        ];

        foreach ($sqlPatterns as $pattern) {
            $value = preg_replace($pattern, '', $value);
        }

        return $value;
    }


    /**
     * Apply secure field filtering based on request parameters
     *
     * @param ResourceModel\Result\Collection $collection
     * @param array $fields
     * @return ResourceModel\Result\Collection
     * @throws LocalizedException
     */
    protected function applySecureFieldFilters(ResourceModel\Result\Collection $collection, array $fields): ResourceModel\Result\Collection
    {
        // Maximum number of filters to apply
        $maxFiltersAllowed = 5;
        $filterCount = 0;

        foreach ($fields as $field) {
            // Skip if we've reached the maximum filter limit
            if ($filterCount >= $maxFiltersAllowed) {
                break;
            }

            $fieldCode = $field->getCode();

            // Skip if field code is not valid
            if (!$this->isValidFieldCode($fieldCode)) {
                continue;
            }

            // Get parameter value from request
            $paramValue = $this->_request->getParam($fieldCode);

            // Skip empty values but allow explicit zeros
            if ($paramValue === null || $paramValue === '') {
                continue;
            }

            // Apply length limits
            $maxLength = $this->getMaxLengthForField();
            if (is_string($paramValue) && strlen($paramValue) > $maxLength) {
                $paramValue = substr($paramValue, 0, $maxLength);
            }

            $sanitizedValue = $this->sanitizeFieldValue($paramValue);

            // Apply the filter
            $collection->addFieldFilter(
                $field->getId(),
                $sanitizedValue,
                true
            );

            $filterCount++;

        }

        return $collection;
    }

}
