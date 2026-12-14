<?php

namespace Econsor\UpdateChildAttributes\Helper;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Class Config
 * @package Econsor\UpdateChildAttributes\Helper
 */
class Config extends AbstractHelper
{
    const XML_PATH_ENABLED = 'updatechildattributes/general/enabled';
    const XML_PATH_ATTRIBUTES = 'updatechildattributes/general/attributes';
    /**
     * @var array
     */
    protected $parsedAttributes;
    /**
     * @var SerializerInterface
     */
    protected $jsonSerializer;

    /**
     * Config constructor.
     * @param Context $context
     * @param SerializerInterface $jsonSerializer
     */
    public function __construct(
        Context $context,
        SerializerInterface $jsonSerializer
    )
    {
        parent::__construct($context);
        $this->jsonSerializer = $jsonSerializer;
    }

    /**
     * @param string $path
     * @param string $scopeType
     * @param string|null $scopeCode
     */
    public function getScopeConfig($path, $scopeType = ScopeConfigInterface::SCOPE_TYPE_DEFAULT, $scopeCode = null)
    {
        return $this->scopeConfig->getValue($path, $scopeType, $scopeCode);
    }

    /**
     * @return bool
     */
    public function isEnabled()
    {
        $attributes = $this->getAttributes();
        return ($this->scopeConfig->getValue(self::XML_PATH_ENABLED, ScopeInterface::SCOPE_STORE) && !empty($attributes));
    }

    /**
     * @return array
     */
    public function getAttributes()
    {
        if (!$this->parsedAttributes) {
            $result = [];
            try {
                $attributes = $this->jsonSerializer->unserialize($this->scopeConfig->getValue(self::XML_PATH_ATTRIBUTES, ScopeInterface::SCOPE_STORE));
            } catch (\Exception $exception) {}
            if (!empty($attributes)) {
                foreach ($attributes as $attribute) {
                    if (isset($attribute['attribute_code'], $attribute['selector'])) {
                        if(!isset($result[$attribute['attribute_code']]))
                            $result[$attribute['attribute_code']] = [];

                        $result[$attribute['attribute_code']][] = $attribute['selector'];
                    }
                }
            }
            $this->parsedAttributes = $result;
        }
        return $this->parsedAttributes;
    }
}
