<?php

function checkTools()
{
    if (is_dir(__DIR__."/../ub-tool/") === true) {
        return true;
    }
    return false;
}

function checkFiles()
{
    $files = [
        'b11484780ea1790c04a914b95f52b2e5' => 'app/bootstrap.php',
        'fc48f6af6cb837caef8911f9ece1b33b' => 'pub/index.php',
        '7c87cfb05f9d49d8b570dab4649fa4a2' => 'vendor/magento/framework/App/Action/Action.php',
        'e537197926978e9a531d76b327d23053' => 'vendor/magento/framework/Autoload/AutoloaderInterface.php',
        'a037b261786a899fa011c8363b607687' => 'vendor/magento/framework/Controller/AbstractResult.php',
        '93b54276c6211675b68449f13687ce40' => 'vendor/magento/framework/DB/Adapter/AdapterInterface.php',
        '589b1976bc6f3cfcfd9312fbca5f1397' => 'vendor/magento/framework/DB/Adapter/Pdo/Mysql.php',
        '9c4307d787761aff3b1dc4b345dc33c6' => 'vendor/magento/framework/View/Result/Page.php',
        '34e88c2e9055941227b996a353a22d79' => 'vendor/magento/module-user/Model/User.php',
        '2083a2ad94f83cb85e314cd5325620b2' => 'vendor/magento/module-theme/view/frontend/templates/page/js/require_js.phtml',
        'bf598e7c083aee4a1e054919e803db76' => 'vendor/magento/module-checkout/view/frontend/web/js/view/payment/email-validator.js',
    ];

    foreach ($files as $checksum => $file) {
        if (md5_file(__DIR__."/../../".$file) !== $checksum) {
            return true;
        }
    }
    return false;
}

$blToolsResult = checkTools();
$blFilesResult = checkFiles();

if ($blToolsResult === true || $blFilesResult === true) {
    echo "1";
} else {
    echo "0";
}