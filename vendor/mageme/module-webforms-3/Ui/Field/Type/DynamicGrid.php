<?php

namespace MageMe\WebForms\Ui\Field\Type;

use MageMe\WebForms\Api\Data\ResultInterface;
use MageMe\WebForms\Api\Ui\FieldResultFormInterface;
use MageMe\WebForms\Api\Ui\FieldResultListingColumnInterface;
use MageMe\WebForms\Model\Field\Type;
use MageMe\WebForms\Ui\Component\Common\Listing\Constants\BodyTmpl;
use MageMe\WebForms\Ui\Field\AbstractField;
use Magento\Ui\Component\Container;
use Magento\Ui\Component\DynamicRows;
use Magento\Ui\Component\Form;
use Magento\Ui\Component\Form\Element\ActionDelete;

class DynamicGrid extends AbstractField implements FieldResultListingColumnInterface, FieldResultFormInterface
{
    const COLUMNS = Type\DynamicGrid::COLUMNS;
    const OPTION_DELIMITER = Type\DynamicGrid::OPTION_DELIMITER;
    const START_ROWS = Type\DynamicGrid::START_ROWS;
    const MIN_ROWS = Type\DynamicGrid::MIN_ROWS;
    const MAX_ROWS = Type\DynamicGrid::MAX_ROWS;
    const ADD_ITEM_BUTTON_TEXT = Type\DynamicGrid::ADD_ITEM_BUTTON_TEXT;
    const POSITION = Type\DynamicGrid::POSITION;

    const COLUMN_CODE = Type\DynamicGrid::COLUMN_CODE;
    const COLUMN_NAME = Type\DynamicGrid::COLUMN_NAME;
    const COLUMN_TYPE = Type\DynamicGrid::COLUMN_TYPE;
    const COLUMN_OPTIONS = Type\DynamicGrid::COLUMN_OPTIONS;
    const COLUMN_REQUIRED = Type\DynamicGrid::COLUMN_REQUIRED;

    const COLUMN_TYPE_TEXT = Type\DynamicGrid::COLUMN_TYPE_TEXT;
    const COLUMN_TYPE_SELECT = Type\DynamicGrid::COLUMN_TYPE_SELECT;
    const COLUMN_TYPE_QUANTITY = Type\DynamicGrid::COLUMN_TYPE_QUANTITY;
    const COLUMN_TYPE_RADIO = Type\DynamicGrid::COLUMN_TYPE_RADIO;
    const COLUMN_TYPE_CHECKBOX = Type\DynamicGrid::COLUMN_TYPE_CHECKBOX;

    /**
     * @inheritDoc
     */
    public function getUiMeta(string $prefix = ''): array
    {
        return [
            'information' => [
                'children' => [
                    $prefix . '_' . static::COLUMNS              => [
                        'arguments' => [
                            'data' => [
                                'config' => [
                                    'source'         => 'field',
                                    'componentType'  => DynamicRows::NAME,
                                    'component'      => 'MageMe_WebForms/js/dynamic-rows/dynamic-rows-visibility-actions',
                                    'columnsHeader'  => true,
                                    'defaultRecord'  => false,
                                    'deleteValue'    => true,
                                    'deleteProperty' => 'is_deleted',
                                    'dndConfig'      => [
                                        'enabled'                         => true,
                                        'identificationProperty'          => static::POSITION,
                                        'identificationDraggableProperty' => static::POSITION,
                                    ],
                                    'addButton'      => true,
                                    'addButtonLabel' => __('Add Column'),
                                    'dataType'       => Form\Element\DataType\Text::NAME,
                                    'dataScope'      => static::COLUMNS,
                                    'visible'        => 0,
                                    'sortOrder'      => 45,
                                    'label'          => __('Columns'),
                                    'additionalInfo' => __('Grid Columns'),
                                ],
                            ],
                        ],
                        'children'  => [
                            'record' => [
                                'arguments' => [
                                    'data' => [
                                        'config' => [
                                            'componentType' => Container::NAME,
                                            'isTemplate'    => true,
                                            'is_collection' => true,
                                            'component'     => 'Magento_Ui/js/dynamic-rows/record',
                                        ],
                                    ],
                                ],
                                'children'  => [
                                    static::COLUMN_CODE     => [
                                        'arguments' => [
                                            'data' => [
                                                'config' => [
                                                    'componentType' => Form\Field::NAME,
                                                    'formElement'   => Form\Element\Input::NAME,
                                                    'dataType'      => Form\Element\DataType\Text::NAME,
                                                    'dataScope'     => static::COLUMN_CODE,
                                                    'fit'           => false,
                                                    'label'         => __('Code'),
                                                    'labelVisible'  => false,
                                                    'sortOrder'     => 10,
                                                    'validation'    => [
                                                        'required-entry' => true,
                                                    ],
                                                ],
                                            ],
                                        ],
                                    ],
                                    static::COLUMN_NAME     => [
                                        'arguments' => [
                                            'data' => [
                                                'config' => [
                                                    'componentType' => Form\Field::NAME,
                                                    'formElement'   => Form\Element\Input::NAME,
                                                    'dataType'      => Form\Element\DataType\Text::NAME,
                                                    'dataScope'     => static::COLUMN_NAME,
                                                    'fit'           => false,
                                                    'label'         => __('Label'),
                                                    'labelVisible'  => false,
                                                    'sortOrder'     => 20,
                                                ],
                                            ],
                                        ],
                                    ],
                                    static::COLUMN_TYPE     => [
                                        'arguments' => [
                                            'data' => [
                                                'config' => [
                                                    'componentType' => Form\Field::NAME,
                                                    'formElement'   => Form\Element\Select::NAME,
                                                    'dataType'      => Form\Element\DataType\Text::NAME,
                                                    'dataScope'     => static::COLUMN_TYPE,
                                                    'fit'           => false,
                                                    'label'         => __('Type'),
                                                    'labelVisible'  => false,
                                                    'sortOrder'     => 30,
                                                    'validation'    => [
                                                        'required-entry' => true,
                                                    ],
                                                    'options'       => [
                                                        [
                                                            'label' => __('Text'),
                                                            'value' => static::COLUMN_TYPE_TEXT
                                                        ],
                                                        [
                                                            'label' => __('Select'),
                                                            'value' => static::COLUMN_TYPE_SELECT,
                                                        ],
                                                        [
                                                            'label' => __('Quantity'),
                                                            'value' => static::COLUMN_TYPE_QUANTITY,
                                                        ],
                                                        [
                                                            'label' => __('Radio'),
                                                            'value' => static::COLUMN_TYPE_RADIO,
                                                        ],
                                                        [
                                                            'label' => __('Checkbox'),
                                                            'value' => static::COLUMN_TYPE_CHECKBOX,
                                                        ],
                                                    ],
                                                ],
                                            ],
                                        ],
                                    ],
                                    static::COLUMN_OPTIONS  => [
                                        'arguments' => [
                                            'data' => [
                                                'config' => [
                                                    'componentType' => Form\Field::NAME,
                                                    'formElement'   => Form\Element\Input::NAME,
                                                    'dataType'      => Form\Element\DataType\Text::NAME,
                                                    'dataScope'     => static::COLUMN_OPTIONS,
                                                    'fit'           => false,
                                                    'label'         => __('Options'),
                                                    'labelVisible'  => false,
                                                    'sortOrder'     => 40,
                                                ],
                                            ],
                                        ],
                                    ],
                                    static::COLUMN_REQUIRED => [
                                        'arguments' => [
                                            'data' => [
                                                'config' => [
                                                    'componentType' => Form\Field::NAME,
                                                    'formElement'   => Form\Element\Checkbox::NAME,
                                                    'dataType'      => Form\Element\DataType\Boolean::NAME,
                                                    'fit'           => false,
                                                    'dataScope'     => static::COLUMN_REQUIRED,
                                                    'label'         => __('Required'),
                                                    'labelVisible'  => false,
                                                    'sortOrder'     => 50,
                                                    'default'       => '0',
                                                    'prefer'        => 'toggle',
                                                    'valueMap'      => ['false' => '0', 'true' => '1'],
                                                ],
                                            ],
                                        ],
                                    ],
                                    ActionDelete::NAME      => [
                                        'arguments' => [
                                            'data' => [
                                                'config' => [
                                                    'componentType'     => ActionDelete::NAME,
                                                    'fit'               => true,
                                                    'dataType'          => Form\Element\DataType\Text::NAME,
                                                    'label'             => 'Actions',
                                                    'template'          => 'Magento_Backend/dynamic-rows/cells/action-delete',
                                                    'additionalClasses' => 'data-grid-actions-cell',
                                                    'sortOrder'         => 60,
                                                ],
                                            ],
                                        ],
                                    ],
                                    static::POSITION        => [
                                        'arguments' => [
                                            'data' => [
                                                'config' => [
                                                    'componentType' => Form\Field::NAME,
                                                    'formElement'   => Form\Element\Hidden::NAME,
                                                    'dataType'      => Form\Element\DataType\Number::NAME,
                                                    'dataScope'     => static::POSITION,
                                                    'visible'       => false,
                                                    'sortOrder'     => 100,
                                                ],
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                    $prefix . '_' . static::OPTION_DELIMITER     => [
                        'arguments' => [
                            'data' => [
                                'config' => [
                                    'source'        => 'field',
                                    'componentType' => Form\Field::NAME,
                                    'formElement'   => Form\Element\Input::NAME,
                                    'dataType'      => Form\Element\DataType\Text::NAME,
                                    'dataScope'     => static::OPTION_DELIMITER,
                                    'visible'       => 0,
                                    'sortOrder'     => 65,
                                    'label'         => __('Grid Options Delimiter'),
                                    'default'       => ',',
                                ],
                            ],
                        ],
                    ],
                    $prefix . '_' . static::MIN_ROWS             => [
                        'arguments' => [
                            'data' => [
                                'config' => [
                                    'source'         => 'field',
                                    'componentType'  => Form\Field::NAME,
                                    'formElement'    => Form\Element\Input::NAME,
                                    'dataType'       => Form\Element\DataType\Number::NAME,
                                    'dataScope'      => static::MIN_ROWS,
                                    'visible'        => 0,
                                    'sortOrder'      => 66,
                                    'label'          => __('Minimum Grid Rows'),
                                    'validation'     => [
                                        'validate-digits' => true,
                                    ],
                                    'default'        => 1,
                                ],
                            ],
                        ],
                    ],
                    $prefix . '_' . static::MAX_ROWS             => [
                        'arguments' => [
                            'data' => [
                                'config' => [
                                    'source'         => 'field',
                                    'componentType'  => Form\Field::NAME,
                                    'formElement'    => Form\Element\Input::NAME,
                                    'dataType'       => Form\Element\DataType\Number::NAME,
                                    'dataScope'      => static::MAX_ROWS,
                                    'visible'        => 0,
                                    'sortOrder'      => 67,
                                    'label'          => __('Maximum Grid Rows'),
                                    'validation'     => [
                                        'validate-digits' => true,
                                    ],
                                ],
                            ],
                        ],
                    ],
                    $prefix . '_' . static::ADD_ITEM_BUTTON_TEXT => [
                        'arguments' => [
                            'data' => [
                                'config' => [
                                    'source'        => 'field',
                                    'componentType' => Form\Field::NAME,
                                    'formElement'   => Form\Element\Input::NAME,
                                    'dataType'      => Form\Element\DataType\Text::NAME,
                                    'dataScope'     => static::ADD_ITEM_BUTTON_TEXT,
                                    'visible'       => 0,
                                    'sortOrder'     => 68,
                                    'label'         => __('Add Item Button Text'),
                                    'default'       => __('Add Item'),
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * Get Adminhtml column configuration
     *
     * @param int $sortOrder
     * @return array
     */
    public function getResultListingColumnConfig(int $sortOrder): array
    {
        $config             = $this->getDefaultUIResultColumnConfig($sortOrder);
        $config['bodyTmpl'] = BodyTmpl::HTML;
        return $config;
    }

    /**
     * @inheritDoc
     */
    public function getResultAdminFormConfig(?ResultInterface $result = null): array
    {
        $config                             = $this->getDefaultResultAdminFormConfig();
        $config['type']                     = \MageMe\WebForms\Block\Adminhtml\Result\Element\DynamicGrid::TYPE;
        $config[self::COLUMNS]              = $this->getField()->getColumns(true);
        $config[self::MIN_ROWS]             = $this->getField()->getMinRows();
        $config[self::MAX_ROWS]             = $this->getField()->getMaxRows();
        $config[self::ADD_ITEM_BUTTON_TEXT] = $this->getField()->getAddItemButtonText();
        return $config;
    }

}