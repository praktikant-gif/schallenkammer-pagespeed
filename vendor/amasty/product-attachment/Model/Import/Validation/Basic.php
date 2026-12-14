<?php
/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Product Attachments Base for Magento 2
 */

namespace Amasty\ProductAttachment\Model\Import\Validation;

use Amasty\Base\Model\Import\Validation\Validator;
use Amasty\ProductAttachment\Api\Data\FileInterface;
use Amasty\ProductAttachment\Model\Import\Import as ImportModel;
use Amasty\ProductAttachment\Model\Import\Repository;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\ImportExport\Model\Import\ErrorProcessing\ProcessingError;

class Basic extends Validator
{
    public const ERROR_COL_IMPORT_FILE_ID = 'importFileIdEmpty';
    public const ERROR_COL_IMPORT_ID = 'importIdEmpty';
    public const ERROR_COL_FILENAME = 'filenameEmpty';
    public const ERROR_WRONG_CSV_FILE = 'wrongCsvFile';
    public const ERROR_COL_LABEL = 'labelEmpty';

    /**
     * @var array
     */
    protected $messageTemplates = [
        self::ERROR_COL_IMPORT_FILE_ID => '<b>Error!</b> Field Import File Id can not be empty',
        self::ERROR_COL_IMPORT_ID => '<b>Error!</b> Field Import Id can not be empty',
        self::ERROR_WRONG_CSV_FILE => '<b>Error!</b> Wrong Csv File',
        self::ERROR_COL_FILENAME => '<b>Error!</b> Field Filename can not be empty for store_id 0',
        self::ERROR_COL_LABEL => '<b>Error!</b> Field Label can not be empty for store_id 0',
    ];

    /**
     * @var bool
     */
    private $importChecked = false;

    public function __construct(
        DataObject $validationData,
        private readonly Repository $importRepository
    ) {
        parent::__construct($validationData);
    }

    public function validateRow(array $rowData, $behavior)
    {
        $this->errors = [];

        if (empty($rowData[ImportModel::IMPORT_FILE_ID])) {
            $this->errors[self::ERROR_COL_IMPORT_FILE_ID] = ProcessingError::ERROR_LEVEL_CRITICAL;
        }

        if (empty($rowData[ImportModel::IMPORT_ID])) {
            $this->errors[self::ERROR_COL_IMPORT_ID] = ProcessingError::ERROR_LEVEL_CRITICAL;
        } elseif (!$this->importChecked) {
            try {
                $this->importRepository->getById((int)$rowData[ImportModel::IMPORT_ID]);
            } catch (NoSuchEntityException $exception) {
                $this->errors[self::ERROR_WRONG_CSV_FILE] = ProcessingError::ERROR_LEVEL_CRITICAL;
            }
            $this->importChecked = true;
        }

        if ((empty($rowData['store_id'])) && empty($rowData[FileInterface::FILENAME])) {
            $this->errors[self::ERROR_COL_FILENAME] = ProcessingError::ERROR_LEVEL_CRITICAL;
        }

        if ((empty($rowData['store_id'])) && empty($rowData[FileInterface::LABEL])) {
            $this->errors[self::ERROR_COL_LABEL] = ProcessingError::ERROR_LEVEL_CRITICAL;
        }

        return $this->validateResult();
    }
}
