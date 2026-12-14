<?php

namespace Econsor\UpdateChildAttributes\Model\AttributeValuesProvider;

use Econsor\UpdateChildAttributes\Api\Data\AttributeValuesProviderInterface;
use Econsor\UpdateChildAttributes\Api\Data\CustomValueGeneratorInterface;
use Econsor\UpdateChildAttributes\Helper\Config;
use Magento\Catalog\Model\Product;
use Magento\ConfigurableProduct\Model\Product\Type\Configurable as ConfigurableProductModel;

/**
 * Class Configurable
 * @package Econsor\UpdateChildAttributes\Model\AttributeValuesProvider
 */
class Configurable implements AttributeValuesProviderInterface
{
    /**
     * @var ConfigurableProductModel
     */
    protected $configurableProductModel;
    /**
     * @var Config
     */
    protected $config;
    /**
     * @var array
     */
    protected $valueGenerators;
    /**
     * @var Product
     */
    private $product;

    /**
     * Configurable constructor.
     * @param ConfigurableProductModel $configurableProductModel
     * @param Config $config
     * @param array $valueGenerators
     */
    public function __construct(
        ConfigurableProductModel $configurableProductModel,
        Config $config,
        $valueGenerators = []
    )
    {
        $this->configurableProductModel = $configurableProductModel;
        $this->config = $config;
        $this->valueGenerators = $valueGenerators;
    }

    /**
     * @param Product $product
     * @return AttributeValuesProviderInterface
     */
    public function setProduct(Product $product): AttributeValuesProviderInterface
    {
        $this->product = $product;
        return $this;
    }

    /**
     * @param string $attributeCode
     * @param mixed $value
     * @return mixed
     */
    public function processValue(string $attributeCode, $value)
    {
        return ($value?:false);
    }

    /**
     * @param array $productRow
     * @param Product $product
     * @return void
     */
    public function generateValues(array &$productRow, Product $product)
    {
        foreach ($this->valueGenerators as $valueCode => $valueGenerator) {
            if ($valueGenerator instanceof CustomValueGeneratorInterface && ($generatedValue = $valueGenerator->generate($valueCode, $product))) {
                $productRow[$valueCode] = $generatedValue;
            }
        }
    }

    /**
     * @inheritDoc
     */
    public function getAttributeValues(): array
    {
        $result = [];
        $attributeProducts = $this->configurableProductModel->getUsedProducts($this->product);
        $attributeProducts[] = $this->product;
        $updateAttributes = array_keys($this->config->getAttributes());
        /** @var Product $attributeProduct */
        foreach ($attributeProducts as $attributeProduct) {
            $childProductRow = [];
            foreach ($updateAttributes as $updateAttribute) {
                if ($updateAttributeValue = $this->processValue($updateAttribute, $attributeProduct->getData($updateAttribute))) {
                    $childProductRow[$updateAttribute] = $updateAttributeValue;
                }
            }
            $this->generateValues($childProductRow, $attributeProduct);
            if (!empty($childProductRow)) {
                $result[$attributeProduct->getId()] = $childProductRow;
            }
        }
        return $result;
    }
}
