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

/**
 * Created by Hidro Le.
 * Job Title: Magento Developer
 */
namespace WeebVision\DeeplTranslator\Model;

use Extendware\DeeplTranslator\App\TopicDataInterface;

class TopicData implements TopicDataInterface
{
    /**
     * @var
     */
    protected $data;

    /**
     * @param string[] $data
     *
     * @return $this|TopicDataInterface
     */
    public function setData($data)
    {
        $this->data = $data;

        return $this;
    }

    /**
     * @return string[]
     */
    public function getData()
    {
        return $this->data;
    }
}
