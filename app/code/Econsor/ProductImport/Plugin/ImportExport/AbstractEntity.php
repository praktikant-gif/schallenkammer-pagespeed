<?php

namespace Econsor\ProductImport\Plugin\ImportExport;

use Exception;
use Magento\Catalog\Api\Data\ProductAttributeInterface;
use Magento\Catalog\Api\ProductAttributeOptionManagementInterface;
use Magento\Catalog\Api\ProductAttributeRepositoryInterface;
use Magento\CatalogImportExport\Model\Import\Product;
use Magento\Eav\Api\Data\AttributeInterface as EavAttributeInterface;
use Magento\Eav\Api\Data\AttributeOptionInterface;
use Magento\Eav\Model\ResourceModel\Entity\Attribute;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Exception\StateException;
use Psr\Log\LoggerInterface;

class AbstractEntity
{
    private ProductAttributeInterface $attribute;
    private ProductAttributeRepositoryInterface $attributeRepository;
    private ProductAttributeOptionManagementInterface $attributeOptionManagement;
    private AttributeOptionInterface $attributeOption;
    private LoggerInterface $logger;

    private $resourceModel;

    public function __construct(
        ProductAttributeInterface                 $productAttribute,
        ProductAttributeRepositoryInterface       $attributeRepository,
        ProductAttributeOptionManagementInterface $attributeOptionManagement,
        AttributeOptionInterface                  $attributeOption,
        LoggerInterface                           $logger,
        Attribute $resourceModel

    )
    {
        $this->attribute = $productAttribute;
        $this->attributeRepository = $attributeRepository;
        $this->attributeOptionManagement = $attributeOptionManagement;
        $this->attributeOption = $attributeOption;
        $this->logger = $logger;
        $this->resourceModel = $resourceModel;
    }

    public function beforeValidateData(Product $subject)
    {
        $rowData = [];
        try {
            $rowData = $subject->getSource();
        } catch (LocalizedException $e) {
            $this->logger->error($e->getMessage()." ".$e->getTraceAsString());
        }
        $tally = [];
        foreach ($rowData as $row) {
            if (!empty($row)) {
                foreach ($row as $column => $attributeData) {
                    switch ($column) {
                        case 'additional_attributes':
                            $attributes = $this->getAdditionalAttributes($attributeData);
                            foreach ($attributes as $attributeCode => $value) {
                                $this->tallyAttributes($tally, $attributeCode, $value);
                            }
                            break;
                        case 'color':
                        case 'material':
                        case 'ursprungsland':
                            //Process Attribute Options
                            if ($attributeData != '') {
                                $this->tallyAttributes($tally, $column, $attributeData);
                            }
                        default:
                            //Skip all others
                            break;
                    }
                }
            }
        }
        $tally = $this->removeExistingAttributesAndValues($tally);
        $tally = $this->addNewAttributesAndValues($tally);

        // Send e-mail
        $to = "philipp.stefan@econsor.de, markus.schmitt@econsor.de";
        $_subject = "Attributes and Options Added for Import";
        $message = "The following attributes and corresponding values have been added:\n";
        if (  !empty($tally)) {
            foreach ($tally as $attributeCode => $data) {
                $message.="- ".$attributeCode.PHP_EOL;
                foreach ($data as $attributeOption => $frequency) {
                    $message.="\t- ".$attributeOption.PHP_EOL;
                }
            }
            mail($to, $_subject, $message);
        }

    }

    /**
     * Split string into attributes and values
     *
     * @param $string
     * @return array
     */
    function getAdditionalAttributes($string): array
    {
        $attributes = [];
        $snippets = explode('<#>', $string);
        foreach ($snippets as $snippet) {
            $attribute = explode('="', $snippet);
            if (isset($attribute[1])) {
                $attributes[$attribute[0]] = str_replace('"', '', $attribute[1]);
            }
        }
        return $attributes;
    }

    /**
     * Amend tally of all attributes and values assigned to them.
     * If value has been seen before, increment counter
     *
     * @param $collection
     * @param $attributeCode
     * @param $value
     * @return mixed
     */
    function tallyAttributes(&$collection, $attributeCode, $value)
    {
        if (isset($collection[$attributeCode])) {
            if (isset($collection[$attributeCode][$value])) {
                $collection[$attributeCode][$value] += 1;
            } else {
                $collection[$attributeCode] += [$value => 1];
            }
        } else {
            $collection[$attributeCode] = [$value => 1];
        }
        return $collection;
    }

    /**
     * Remove attributes and values that already exist from tally
     *
     * @param $tally
     * @return mixed
     */
    function removeExistingAttributesAndValues($tally)
    {
        foreach ($tally as $code => $data) {
            try {
                // Try to get all Options for this attribute
                $options = $this->attributeOptionManagement->getItems($code);
                $oldOption = [];
                foreach ($options as $option) {
                    $oldOption[] = $option->getLabel();
                }
                // Get all potentially new options from the tally
                $newOptions = [];
                foreach ($data as $key => $value) {
                    $newOptions[] = $key;
                }
                // Find which option has to be added to attribute
                $optionsToAdd = array_diff($newOptions, $oldOption);

                if (empty($optionsToAdd)) {
                    // Remove attribute from tally if there are no options to be added
                    unset($tally[$code]);
                } else {
                    // Remove options that already exist
                    foreach ($data as $oldKey => $value) {
                        if (!in_array($oldKey, $optionsToAdd)) {
                            unset($tally[$code][$oldKey]);
                        }
                    }
                }
            } catch (Exception $e) {
                // doesn't exist
            }
        }
        return $tally;
    }

    /**
     *  Add attributes and options
     *
     * @param $tally
     * @return mixed
     * @throws InputException
     * @throws NoSuchEntityException
     * @throws StateException
     */
    function addNewAttributesAndValues($tally)
    {
        // Check which attribute already exists
        foreach ($tally as $attributeCode => $attributeValues) {
            try {
                $attribute = $this->attributeRepository->get($attributeCode);
                if ($attribute->getFrontendInput() == 'text') {
                    // Values will be added on proper import later
                    // So we will remove them from the tally
                    unset($tally[$attributeCode]);
                } else {
                    foreach ($attributeValues as $optionLabel => $value) {
                        try {
                            $this->addAttributeOption($attributeCode, $optionLabel);
                        } catch (Exception $e) {
                            $this->logger->error($e->getMessage()." ".$e->getTraceAsString());
                        }
                    }
                }
            } catch (NoSuchEntityException $e) {
                // Add attribute
                $this->addAttribute($attributeCode);
                $this->attributeRepository->get($attributeCode);
                // Attribute options will be added on proper import, because new attributes are of type 'text'
                // Remove the attribute options from the tally
                foreach ($attributeValues as $optionLabel => $value) {
                    unset($tally[$attributeCode][$optionLabel]);
                }
            } catch (StateException $e) {
                $this->logger->error($e->getMessage()." ".$e->getTraceAsString());
            }
        }
        return $tally;
    }

    /**
     * Add option to attribute
     *
     * @param $attributeCode
     * @param $optionLabel
     * @return void
     * @throws InputException
     * @throws StateException
     */
    function addAttributeOption($attributeCode, $optionLabel)
    {
        $options = $this->attributeOptionManagement->getItems($attributeCode);
        $opt = $this->attributeOption->setLabel((string)$optionLabel);
        $opt = $this->attributeOption->setValue((string)$optionLabel);
        //$opt->setStoreLabels(['default' => $optionLabel, 'en' =>$optionLabel]);
        //file_put_contents(BP."/var/log/import-test.log", 'Option label: '.json_encode($optionLabel).PHP_EOL, 8);
        //file_put_contents(BP."/var/log/import-test.log", 'Attribute: '.json_encode($attributeCode).PHP_EOL, 8);
        //file_put_contents(BP."/var/log/import-test.log", '-------'.PHP_EOL, 8);
        //$this->attributeOptionManagement->add($attributeCode, $opt);

        $attribute = $this->loadAttribute(ProductAttributeInterface::ENTITY_TYPE_CODE, (string)$attributeCode);

        $label = trim($opt->getLabel() ?: '');
        if (empty($label)) {
            throw new InputException(__('The attribute option label is empty. Enter the value and try again.'));
        }

        if ($optionId = $this->getOptionIdByLabel($attribute, $label))
        {
            throw new InputException(
                __(
                    'Admin store attribute option label "%1" is already exists.',
                    $opt->getLabel()
                )
            );
        }


        $optionId = $this->getNewOptionId($opt);
        $this->saveOption($attribute, $opt, $optionId);

        //return $this->retrieveOptionId($attribute, $opt);
    }

    private function loadAttribute($entityType, string $attributeCode): EavAttributeInterface
    {
        if (empty($attributeCode)) {
            throw new InputException(__('The attribute code is empty. Enter the code and try again.'));
        }

        $attribute = $this->attributeRepository->get($attributeCode);
        if (!$attribute->usesSource()) {
            throw new StateException(__('The "%1" attribute doesn\'t work with options.', $attributeCode));
        }

        $attribute->setStoreId(0);

        return $attribute;
    }

    private function saveOption(
        EavAttributeInterface $attribute,
        AttributeOptionInterface $option,
        $optionId
    ): AttributeOptionInterface {
        $optionLabel = trim($option->getLabel());
        $options = [];
        $options['value'][$optionId][0] = $optionLabel;
        $options['order'][$optionId] = $option->getSortOrder();
        if (is_array($option->getStoreLabels())) {
            foreach ($option->getStoreLabels() as $label) {
                $options['value'][$optionId][$label->getStoreId()] = $label->getLabel();
            }
        }
        if ($option->getIsDefault()) {
            $attribute->setDefault([$optionId]);
        }

        $attribute->setOption($options);
        try {
            $this->resourceModel->save($attribute);
        } catch (\Exception $e) {
            throw new StateException(__('The "%1" attribute can\'t be saved.', $attribute->getAttributeCode()));
        }

        return $option;
    }

    private function getNewOptionId(AttributeOptionInterface $option): string
    {
        $optionId = trim($option->getValue() ?: '');
        if (empty($optionId)) {
            $optionId = 'new_option';
        }

        return 'id_' . $optionId;
    }

    private function retrieveOptionId(
        EavAttributeInterface $attribute,
        AttributeOptionInterface $option
    ) : string {
        $label = trim($option->getLabel());
        $optionId = $attribute->getSource()->getOptionId($label);
        if ($optionId) {
            $option->setValue($optionId);
        } elseif (is_array($option->getStoreLabels())) {
            foreach ($option->getStoreLabels() as $label) {
                $optionId = $attribute->getSource()->getOptionId($label->getLabel());
                if ($optionId) {
                    break;
                }
            }
        }

        return (string) $optionId;
    }
    public function getOptionIdByLabel($attr, $label)
    {
        $source = $attr->getSource();
        foreach ($source->getAllOptions() as $option) {
            if (strcasecmp($option['label'], $label)==0) {
                return $option['value'];
            }
        }
        return null;
    }

    /**
     * Create new attribute
     *
     * @param $code
     * @return void
     * @throws InputException
     * @throws NoSuchEntityException
     * @throws StateException
     */
    function addAttribute($code)
    {
        $label = str_replace(['_'],[' '], $code);
        $this->attribute->setData(
            [
                'attribute_code' => mb_strtolower($code),
                'entity_type_id' => $this->attribute::ENTITY_TYPE_CODE,
                'is_global' => 1,
                'is_user_defined' => 1,
                'frontend_input' => 'text',
                'is_unique' => 0,
                'is_required' => 0,
                'is_searchable' => 0,
                'is_visible_in_advanced_search' => 0,
                'is_comparable' => 0,
                'is_filterable' => 0,
                'is_filterable_in_search' => 0,
                'is_used_for_promo_rules' => 0,
                'is_html_allowed_on_front' => 1,
                'is_visible_on_front' => 0,
                'used_in_product_listing' => 1,
                'used_for_sort_by' => 0,
                'frontend_label' => [trim($label)],
                'backend_type' => 'varchar',
            ]
        );
        $this->attributeRepository->save($this->attribute);
    }
}
