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

namespace MageMe\WebForms\Block\Adminhtml\Result\Element;

use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\Data\Form\Element\CollectionFactory;
use Magento\Framework\Data\Form\Element\Factory;
use Magento\Framework\Escaper;
use Magento\Framework\Message\ManagerInterface as MessageManagerInterface;

class DynamicGrid extends AbstractElement
{
    /**
     *
     */
    const TYPE = 'dynamic_grid';

    /**
     * @var MessageManagerInterface
     */
    protected $messageManager;

    /**
     * @param MessageManagerInterface $messageManager
     * @param Factory $factoryElement
     * @param CollectionFactory $factoryCollection
     * @param Escaper $escaper
     * @param array $data
     */
    public function __construct(
        MessageManagerInterface $messageManager,
        Factory                 $factoryElement,
        CollectionFactory       $factoryCollection,
        Escaper                 $escaper,
        array                   $data = []
    ) {
        parent::__construct($factoryElement, $factoryCollection, $escaper, $data);
        $this->messageManager = $messageManager;
    }

    /**
     * @inheritdoc
     */
    public function getElementHtml(): string
    {
        $this->addClass('webforms-dynamic-grid');
        $this->setType('hidden');
        $input = parent::getElementHtml();

        return $input . $this->_getScript();
    }

    /**
     * Get colpick script
     *
     * @return string
     */
    private function _getScript(): string
    {
        $value = $this->getValue();
        if ($value) {
            $items = json_decode($value, true);
            if (!json_last_error()) {
                foreach ($items as &$item) {
                    foreach ($item as &$column) {
                        $column = htmlentities(html_entity_decode($column));
                    }
                }
                $value = json_encode($items);
            } else {
                $value = '';
                $this->messageManager->addErrorMessage(__('Invalid json at %1', $this->_escape(
                    $this->getLabel())));
            }
        }
        return sprintf(
            '<script type="text/javascript">
                        require(["mmDynamicGrid"], function () {
                            mmWebformsDynamicGrid.create({
                                columns: %s,
                                startRows: %s,
                                minRows: %s,
                                maxRows: %s,
                                uid: "%s",
                                fieldId: "%s",
                                fieldName: "%s",
                                texts:{
                                    addButton: "%s",
                                    removeButton: "%s",
                                    actionsColumn: "%s"
                                },
                                autoUpdate: true,
                                value: %s
                            });
                        });
                    </script>',
            json_encode($this->getData(\MageMe\WebForms\Ui\Field\Type\DynamicGrid::COLUMNS)),
            $this->getData(\MageMe\WebForms\Ui\Field\Type\DynamicGrid::MIN_ROWS),
            $this->getData(\MageMe\WebForms\Ui\Field\Type\DynamicGrid::MIN_ROWS),
            $this->getData(\MageMe\WebForms\Ui\Field\Type\DynamicGrid::MAX_ROWS),
            $this->getUid(),
            $this->getHtmlId(),
            $this->getName(),
            __($this->getData(\MageMe\WebForms\Ui\Field\Type\DynamicGrid::ADD_ITEM_BUTTON_TEXT)),
            __("Remove"),
            __("Actions"),
            $value ?: 0
        );
    }

    private function getUid(): string
    {
        return str_replace('field', '', (string)$this->getId());
    }
}