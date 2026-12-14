<?php

/**
 * Created by PhpStorm.
 * User: Paul
 * Date: 26/08/2020
 * Time: 11:19
 */
namespace Wyomind\ElasticsearchLayeredNavigation\Magento\Framework\View\Layout\Reader;

use Magento\Framework\Data\Argument\InterpreterInterface;
use Magento\Framework\View\Layout;
use Magento\Framework\View\Layout\Reader\Visibility\Condition;
/**
 * Block structure reader
 * Allows ifconfig use in <remove> tag
 */
class Block extends \Magento\Framework\View\Layout\Reader\Block
{
	public $scopeConfig;
	public $scopeType;
	public $scopeResolver;
	public $urlBuilder;
	
    public function __construct(\Wyomind\ElasticsearchLayeredNavigation\Helper\Delegate $wyomind, Layout\ScheduledStructure\Helper $helper, Layout\Argument\Parser $argumentParser, Layout\ReaderPool $readerPool, InterpreterInterface $argumentInterpreter, Condition $conditionReader, $scopeType = null)
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
        parent::__construct($helper, $argumentParser, $readerPool, $argumentInterpreter, $conditionReader, $scopeType);
    }
    protected function scheduleReference(Layout\ScheduledStructure $scheduledStructure, Layout\Element $currentElement)
    {
        $elementName = $currentElement->getAttribute('name');
        $elementRemove = filter_var($currentElement->getAttribute('remove'), FILTER_VALIDATE_BOOLEAN);
        if ($elementRemove) {
            $configPath = (string) $currentElement->getAttribute('ifconfig');
            if (empty($configPath)) {
                $scheduledStructure->setElementToRemoveList($elementName);
            } else {
                $flags = explode(',', $configPath);
                $remove = true;
                foreach ($flags as $flag) {
                    $remove &= $this->scopeConfig->isSetFlag($flag, $this->scopeType, $this->scopeResolver->getScope());
                }
                if ($remove) {
                    $scheduledStructure->setElementToRemoveList($elementName);
                }
            }
        } else {
            $data = $scheduledStructure->getStructureElementData($elementName, []);
            $data['attributes'] = $this->mergeBlockAttributes($data, $currentElement);
            $this->updateScheduledData($currentElement, $data);
            $this->evaluateArguments($currentElement, $data);
            $scheduledStructure->setStructureElementData($elementName, $data);
        }
    }
}