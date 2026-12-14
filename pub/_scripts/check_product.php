<?php

ini_set("display_errors", 1);
error_reporting(E_ALL);

require '/var/www/vhosts/dev23.econsor-programming.de/dev.schallenkammer-1205.dev23.econsor-programming.de/app/bootstrap.php';

use Magento\Framework\App\Bootstrap;
use Magento\Framework\App\ResourceConnection;

$params = $_SERVER;

$bootstrap = Bootstrap::create(BP, $params);


$objectManager = \Magento\Framework\App\ObjectManager::getInstance();
$resource = $objectManager->get('Magento\Framework\App\ResourceConnection');

$connection = $resource->getConnection();
//simple prodcuts not visible: have parent?
/*$selUnassignedSimpleProducts = 'SELECT
						                sku
									FROM catalog_product_entity AS cpe
									LEFT JOIN catalog_product_entity_varchar AS cpev ON (cpe.entity_id = cpev.entity_id AND cpev.attribute_id = 73)
									LEFT JOIN catalog_product_entity_int AS cpei ON (cpei.entity_id = cpe.entity_id)
									WHERE type_id = "simple" AND cpei.attribute_id = 99 AND cpei.value = 1 AND cpe.entity_id NOT IN (SELECT child_id FROM catalog_product_relation WHERE 1) ORDER BY sku';
*/

$selUnassignedSimpleProducts = 'SELECT sku
FROM catalog_product_entity AS cpe
    LEFT JOIN catalog_product_entity_varchar AS cpev
        ON (cpe.entity_id = cpev.entity_id AND cpev.attribute_id = 73)
    LEFT JOIN catalog_product_entity_int AS cpei
        ON (cpei.entity_id = cpe.entity_id)
WHERE type_id = "simple" AND cpei.attribute_id = 99 AND cpei.value = 1
  AND cpe.entity_id NOT IN (SELECT child_id FROM catalog_product_relation WHERE 1)
  AND cpe.entity_id NOT IN (SELECT linked_product_id FROM catalog_product_link WHERE 1)
ORDER BY sku;';

//parent products without children
$selParentsWithoutChilds = 'SELECT cpe.entity_id, sku, created_at, updated_at,cpev.value
FROM catalog_product_entity AS cpe
LEFT JOIN catalog_product_entity_varchar AS cpev ON (cpe.entity_id = cpev.entity_id)
WHERE type_id IN ("bundle", "grouped", "configurable")
AND cpe.entity_id NOT IN (SELECT parent_id FROM catalog_product_relation WHERE 1)
AND cpe.entity_id NOT IN (SELECT product_id FROM catalog_product_link WHERE 1)

GROUP BY sku ORDER BY sku;';


$selChildrenWithMultipleParentsConfigurables = 'SELECT DISTINCT GROUP_CONCAT(cpep.sku) as parent_skus FROM `catalog_product_relation` as cpr INNER JOIN catalog_product_entity as cpep ON cpep.entity_id = cpr.parent_id
    INNER JOIN catalog_product_entity as cpec ON cpec.entity_id = cpr.child_id GROUP BY child_id HAVING COUNT(cpr.child_id) >1 ORDER BY parent_id;';

$selChildenWithMultipleParentsGrouped = 'SELECT DISTINCT GROUP_CONCAT(cpep.sku) as parent_skus FROM `catalog_product_link` as cpl INNER JOIN catalog_product_entity as cpep ON cpep.entity_id = cpl.product_id INNER JOIN catalog_product_entity as cpec ON cpec.entity_id = cpl.linked_product_id GROUP BY linked_product_id HAVING COUNT(cpl.linked_product_id) >1 ORDER BY product_id;';

$selChildrenWithParentInGroupAndConfig = 'SELECT cpe.sku as child_skus FROM catalog_product_link as cpl
INNER JOIN catalog_product_relation as cpr
ON cpl.linked_product_id = cpr.child_id
INNER JOIN catalog_product_entity as cpe
ON cpe.entity_id = cpr.child_id
WHERE cpl.product_id != cpr.parent_id
';
$configresult = $connection->fetchALL($selUnassignedSimpleProducts);
$parentresult = $connection->fetchALL($selParentsWithoutChilds);


$multiConfigParents = $connection->fetchAll($selChildrenWithMultipleParentsConfigurables);
$multiGroupParents = $connection->fetchAll($selChildenWithMultipleParentsGrouped);
$multiDifferentParents = $connection->fetchAll($selChildrenWithParentInGroupAndConfig);




$simpleProducts = '';

foreach ($configresult as $configProducts) {

$simpleProducts .= $configProducts["sku"] .", ";
}

$groupedProducts = '';

foreach ($parentresult as $parentProducts) {

$groupedProducts .= $parentProducts["sku"] .", ";
}

$multiparents = '';
$skuPairs = [];
foreach($multiConfigParents as $parentProducts)
{

    $skus = explode(',',$parentProducts['parent_skus']);
    if(array_search($skus, $skuPairs)===false && array_search(array_reverse($skus), $skuPairs)===false)
    {
        $skuPairs[] = $skus;
    }


}

foreach($skuPairs as $pair)
{
    $multiparents.= $pair[0].' - '.$pair[1].PHP_EOL;
}
//echo $multiparents;

$mailString = '';
if($simpleProducts!='')
{
    $mailString.= "Konfigurierbare Produkte ohne Ueberprodukt entdeckt!" .PHP_EOL;

    $mailString.= $simpleProducts . PHP_EOL ;
}
if($groupedProducts!='') {
    $mailString .= " Ueberprodukte ohne konfigurierbare entdeckt!" .PHP_EOL;
    $mailString .= $groupedProducts .PHP_EOL;
}

if($multiparents!='') {

    $mailString .= "Die folgenden Produkte sind jeweils Parent von gleichen Children: ".PHP_EOL;
    $mailString .= $multiparents . PHP_EOL;
}
//  $multiDifferentParents
if(count($multiGroupParents)>0)
{
    $mailString.= "Multiple grouped Parents with same children: ".PHP_EOL;
    $mailString .= json_encode($multiGroupParents).PHP_EOL;
}

if(count($multiDifferentParents)>0)
{
    $mailString.= "configurable and grouped Products same Parent: ".PHP_EOL;
    $mailString .= json_encode($multiGroupParents).PHP_EOL;
}




#var_dump($simpleProducts);
if($mailString!='')
{
    mail("markus.schmitt@econsor.de", "Schallenkammer - Produkt-Check", $mailString);
}
