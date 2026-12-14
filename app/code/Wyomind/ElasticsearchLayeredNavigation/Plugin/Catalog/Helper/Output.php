<?php
/**
 * Created by PhpStorm.
 * User: Paul
 * Date: 31/08/2020
 * Time: 09:59
 */

namespace Wyomind\ElasticsearchLayeredNavigation\Plugin\Catalog\Helper;

class Output
{


    public function aroundProductAttribute($subject, $proceed, $product, $attributeHtml, $attributeName)
    {
        if ($attributeName === "name") {
            return $attributeHtml;
        } else {
            return $proceed($product,$attributeHtml,$attributeName);
        }
    }
}
