<?php

namespace Fatchip\Cleaner;

class Cleaner {
    protected $aFiles = [
        '7b79ba693400f022f0cea96536981dda' => 'app/autoload.php',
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

    protected $blHadErrors = false;

    protected function getFiles()
    {
        return $this->aFiles;
    }

    public function getHadErrors()
    {
        return $this->blHadErrors;
    }

    protected function getBasePath()
    {
        return __DIR__."/../../../../";
    }

    protected function getCleanPath()
    {
        return __DIR__."/clean/";
    }

    protected function log($sMessage)
    {
        file_put_contents(__DIR__."/log.txt", date("Y-m-d H:i:s - ").$sMessage.PHP_EOL, FILE_APPEND);
        fwrite(STDERR, $sMessage.PHP_EOL);
    }

    protected function replaceFile($file, $checksum)
    {
        $this->blHadErrors = true;

        if (file_exists($this->getCleanPath().$file) === false) {
            $this->log("Clean file ".$file." not found! Repair impossible!");
            return;
        }

        if (md5_file($this->getCleanPath().$file) !== $checksum) {
            $this->log("Clean file ".$file." has been changed! Repair impossible!");
            return;
        }

        $blSuccess = copy($this->getCleanPath().$file, $this->getBasePath().$file);
        if ($blSuccess === true) {
            $this->log("Orig file ".$file." has been replaced!");
        } else {
            $this->log("Orig file ".$file." could not be replaced!");
        }
    }

    protected function handleFile($file, $checksum)
    {
        if (file_exists($this->getBasePath().$file) === false) {
            $this->log("Orig file ".$file." not found!");
            $this->replaceFile($file, $checksum);
        }

        if (md5_file($this->getBasePath().$file) !== $checksum) {
            $this->log("Orig file ".$file." has been changed!");
            $this->replaceFile($file, $checksum);
        }
    }

    public function cleanUp()
    {
        foreach ($this->getFiles() as $checksum => $file) {
            $this->handleFile($file, $checksum);
        }
    }
}

$script = new Cleaner();
$script->cleanUp();

if ($script->getHadErrors() === false) {
    echo "No errors found!".PHP_EOL;
} else {
    exit(1);
}