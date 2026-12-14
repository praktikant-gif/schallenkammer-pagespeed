<?php

ini_set("display_errors", 1);
error_reporting(E_ALL);
require '../../app/bootstrap.php';
use Magento\Framework\App\Bootstrap;

$params = $_SERVER;

$bootstrap = Bootstrap::create(BP, $params);

$obj = $bootstrap->getObjectManager();

$state = $obj->get('Magento\Framework\App\State');
$state->setAreaCode('adminhtml');

$url = $obj->get('Econsor\ProductImport\Block\AdjustCategories');
$url->execute();

?>







