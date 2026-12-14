<?php

namespace Wyomind\ElasticsearchLayeredNavigation\Plugin\Framework\View\Model\Layout\Update;

/**
 * Class Validator
 * Skip validation for ElasticsearchLayeredNavigation module (in order to allow using ifconfig in <remove> tags
 * @package Wyomind\ElasticsearchLayeredNavigation\Plugin\Framework\View\Model\Layout\Update
 */
class Validator
{

    public function aroundIsValid($subject, $proceed, $value, $schema, $isSecurityCheck)
    {

        if (strpos($value, 'Wyomind_ElasticsearchLayeredNavigation') !== false) {
            return true;
        } else {
            return $proceed($value, $schema, $isSecurityCheck);
        }

    }
}
