<?php

namespace Wyomind\ElasticsearchLayeredNavigation\Plugin\Catalog\Controller\Compare;

class Add
{

    public function afterExecute($subject, $return)
    {
        if (isset($_SERVER['HTTP_REFERER']) && $_SERVER['HTTP_REFERER'] != '') {
            return $return->setUrl($_SERVER['HTTP_REFERER']);
        } else {
            return $return;
        }
    }
}
