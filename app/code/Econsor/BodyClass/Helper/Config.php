<?php


namespace Econsor\BodyClass\Helper;

use Magento\Framework\App\Helper\AbstractHelper;

class Config extends AbstractHelper
{
    /**
     * @var string
     */
    const XML_PATH_BODYCLASS_PRODUCT = 'econsor/bodyclass/product';

    /**
     * @var string
     */
    const XML_PATH_BODYCLASS_CUSTOMERGROUP = 'econsor/bodyclass/customergroup';

    /**
     * @var string
     */
    const XML_PATH_BODYCLASS_CATEGORY = 'econsor/bodyclass/category';


    /**
     * @return bool
     */
    public function getProductBodyClassActive()
    {
        return (bool)$this->scopeConfig->getValue(self::XML_PATH_BODYCLASS_PRODUCT);
    }

    /**
     * @return bool
     */
    public function getCustomerGroupBodyClassActive()
    {
        return (bool)$this->scopeConfig->getValue(self::XML_PATH_BODYCLASS_CUSTOMERGROUP);
    }

    /**
     * @return bool
     */
    public function getCategoryBodyClassActive()
    {
        return (bool)$this->scopeConfig->getValue(self::XML_PATH_BODYCLASS_CATEGORY);
    }

}