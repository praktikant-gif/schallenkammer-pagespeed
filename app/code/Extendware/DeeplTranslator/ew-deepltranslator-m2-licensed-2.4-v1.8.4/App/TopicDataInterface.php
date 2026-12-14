<?php
/*
 * web-vision GmbH
 * Do not edit or add to this file if you wish to upgrade Magento to newer
 * versions in the future. If you wish to customize Magento for your
 * needs please refer to https://www.web-vision.de for more information.
 * @category    Extendware
 * @copyright   Copyright (c) 2001-2022 web-vision GmbH (https://www.web-vision.de)
 * @author      Parth Trivedi <parth@web-vision.de>
 */
namespace Extendware\DeeplTranslator\App;

interface TopicDataInterface
{
    /**
     * @return string[]
     */
    public function getData();

    /**
     * @param string[] $data
     *
     * @return TopicDataInterface
     */
    public function setData($data);
}
