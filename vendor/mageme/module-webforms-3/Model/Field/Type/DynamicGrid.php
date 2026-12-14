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

namespace MageMe\WebForms\Model\Field\Type;

use Exception;
use InvalidArgumentException;
use MageMe\WebForms\Model\Field\AbstractField;

class DynamicGrid extends AbstractField
{
    const COLUMNS = 'columns';
    const OPTION_DELIMITER = 'option_delimiter';
    const START_ROWS = 'start_rows';
    const MIN_ROWS = 'min_rows';
    const MAX_ROWS = 'max_rows';
    const ADD_ITEM_BUTTON_TEXT = 'add_item_button_text';
    const POSITION = 'position';

    const COLUMN_CODE = 'code';
    const COLUMN_NAME = 'name';
    const COLUMN_TYPE = 'type';
    const COLUMN_OPTIONS = 'options';
    const COLUMN_REQUIRED = 'required';

    const COLUMN_TYPE_TEXT = 'text';
    const COLUMN_TYPE_SELECT = 'select';
    const COLUMN_TYPE_QUANTITY = 'quantity';
    const COLUMN_TYPE_RADIO = 'radio';
    const COLUMN_TYPE_CHECKBOX = 'checkbox';

    /**
     * Get input columns
     *
     * @return array[]
     */
    public function getColumns($parseOptions = false): array
    {
        $result = $this->getData(self::COLUMNS);
        if (empty($result) || !is_array($result)) {
            return [];
        }
        if (isset($result['dynamic_grid_columns'])) {
            $result = $result['dynamic_grid_columns'];
        }

        // Ensure each column has a position
        foreach ($result as &$column) {
            if (!isset($column[self::POSITION])) {
                $column[self::POSITION] = 0;
            }
        }

        // Sort columns by position
        usort($result, function($a, $b) {
            return $a[self::POSITION] <=> $b[self::POSITION];
        });

        if ($parseOptions) {
            foreach ($result as &$column) {
                if (isset($column[self::COLUMN_OPTIONS])) {
                    $column[self::COLUMN_OPTIONS] = explode($this->getOptionDelimiter(), $column[self::COLUMN_OPTIONS]);
                }
            }
        }
        return $result;
    }

    /**
     * @param array $columns
     * @return $this
     */
    public function setColumns(array $columns): DynamicGrid
    {
        return $this->setData(self::COLUMNS, $columns);
    }

    /**
     * @return string
     */
    public function getOptionDelimiter(): string
    {
        return (string)$this->getData(self::OPTION_DELIMITER);
    }

    /**
     * @param string $delimiter
     * @return $this
     */
    public function setOptionDelimiter(string $delimiter): DynamicGrid
    {
        return $this->setData(self::OPTION_DELIMITER, $delimiter);
    }

    /**
     * @return int
     */
    public function getStartRows(): int
    {
        return (int)$this->getData(self::START_ROWS);
    }

    /**
     * @param int $startRows
     * @return $this
     */
    public function setStartRows(int $startRows): DynamicGrid
    {
        return $this->setData(self::START_ROWS, $startRows);
    }

    /**
     * @return int
     */
    public function getMinRows(): int
    {
        return (int)$this->getData(self::MIN_ROWS);
    }

    /**
     * @param int $minRows
     * @return $this
     */
    public function setMinRows(int $minRows): DynamicGrid
    {
        return $this->setData(self::MIN_ROWS, $minRows);
    }

    /**
     * @return int
     */
    public function getMaxRows(): int
    {
        return (int)$this->getData(self::MAX_ROWS);
    }

    public function getAddItemButtonText(): string
    {
        return (string)$this->getData(self::ADD_ITEM_BUTTON_TEXT);
    }

    /**
     * @param int $maxRows
     * @return $this
     */
    public function setMaxRows(int $maxRows): DynamicGrid
    {
        return $this->setData(self::MAX_ROWS, $maxRows);
    }

    /**
     * @inheritDoc
     */
    public function getPostErrors(array $postData, bool $logicVisibility, array $config = []): array
    {
        $errors = parent::getPostErrors($postData, $logicVisibility, $config);
        if (!$this->validateJson($postData, $logicVisibility)) {
            $errors[] = __('Invalid grid value format.');
            return $errors;
        }
        if (!$this->validateRequiredColumns($postData, $logicVisibility)) {
            $errors[] = __('Please fill all required columns.');
        }
        return $errors;
    }

    /**
     * @param array $postData
     * @param bool $logicVisibility
     * @return bool
     */
    protected function validateJson(array $postData, bool $logicVisibility): bool
    {
        if (!$logicVisibility) {
            return true;
        }
        $fields = $postData['field'];
        if (!empty($fields[$this->getId()])) {
            try {
                $this->checkJson($fields[$this->getId()]);
            } catch (InvalidArgumentException $e) {
                return false;
            }
        }
        return true;
    }

    /**
     * @param array $postData
     * @param bool $logicVisibility
     * @return bool
     */
    protected function validateRequiredColumns(array $postData, bool $logicVisibility): bool
    {
        if (!$logicVisibility) {
            return true;
        }
        $requiredColumns = array_filter($this->getColumns(), function ($column) {
            return isset($column['required']) && $column['required'];
        });
        if (!$requiredColumns) {
            return true;
        }
        $fields = $postData['field'];
        if (!empty($fields[$this->getId()])) {
            try {
                $value = json_decode($fields[$this->getId()], true);
            } catch (Exception $e) {
                return false;
            }
            foreach ($value as $item) {
                foreach ($requiredColumns as $column) {
                    if (empty($item[$column[self::COLUMN_CODE]])) {
                        return false;
                    }
                }
            }
        }
        return true;
    }

    /**
     * Result value html representation
     *
     * @param mixed $value
     * @param array $options
     * @return string
     */
    public function getValueForResultHtml($value, array $options = [])
    {
        if (!$value) {
            return '';
        }
        try {
            $this->checkJson($value);
        } catch (InvalidArgumentException $e) {
            return '<span style="color: red">Invalid json</span>';
        }
        $value = json_decode($value, true);

        $html  = '<table class="data-grid dynamic-grid"><thead><tr>';
        foreach ($this->getColumns() as $column) {
            $html .= '<th class="data-grid-th">' . $column['name'] . '</th>';
        };
        $html .= '</tr></thead><tbody>';
        foreach ($value as $val) {
            $html .= '<tr>';
            foreach ($this->getColumns() as $column) {
                $colValue = $val[$column['code']] ?? '';
                $html .= '<td>' . htmlentities((string)$colValue) . '</td>';
            }
            $html .= '</tr>';
        }
        $html .= '</tbody></table>';

        return $html;
    }

    /**
     * @inheritDoc
     */
    public function getValueForResultDefaultTemplate($value, array $options = []): string
    {
        return $this->getValueForResultHtml($value, $options);
    }

    /**
     * @inheritDoc
     */
    public function getValueForResultTemplate($value, ?int $resultId = null, array $options = [])
    {
        return $this->getValueForResultHtml($value);
    }

    /**
     * @inheritDoc
     */
    public function getValueForExport($value, ?int $resultId = null)
    {
        if (!$value) {
            return nl2br((string)$value);
        }
        try {
            $this->checkJson($value);
        } catch (InvalidArgumentException $e) {
            return "Invalid json";
        }

        $items = json_decode($value, true);
        foreach ($items as &$item) {
            foreach ($item as &$column) {
                $column = htmlentities($column);
            }
        }
        $value = json_encode($items);
        return nl2br((string)$value);
    }

    /**
     * @param string $str
     * @return void
     * @throws InvalidArgumentException
     */
    public function checkJson(string $str) {
        json_decode($str);
        $msg = 'Unknown error';
        switch (json_last_error()) {
            case JSON_ERROR_NONE:
                return;
            case JSON_ERROR_DEPTH:
                $msg = 'Maximum stack depth exceeded';
                break;
            case JSON_ERROR_STATE_MISMATCH:
                $msg = 'State mismatch (invalid or malformed JSON)';
                break;
            case JSON_ERROR_CTRL_CHAR:
                $msg = 'Control character error, possibly incorrectly encoded';
                break;
            case JSON_ERROR_SYNTAX:
                $msg = 'Syntax error';
                break;
            case JSON_ERROR_UTF8:
                $msg = 'Malformed UTF-8 characters, possibly incorrectly encoded';
                break;
        }
        throw new InvalidArgumentException(__($msg));
    }
}
