<?php
namespace Econsor\ProductImport\Model;

use Magento\Framework\Filesystem;
use \Magento\Framework\Filesystem\Directory\WriteFactory;

class CompareExportFiles {
    private Filesystem $filesystem;
    private WriteFactory $writeFactory;

    const VAR_DIR = \Magento\Framework\App\Filesystem\DirectoryList::VAR_DIR;
    const PATH_A = '/import/Schallenkammer_ProductsImport/edit/26_Staffelpreise_PG1.CSV';
    const PATH_B = '/import/Schallenkammer_ProductsImport/edit/24_Artikel_Merkmale_Bezeichnung.CSV';
    public function __construct(
        Filesystem $filesystem,
        WriteFactory $writeFactory
    ) {
        $this->filesystem = $filesystem;
        $this->writeFactory = $writeFactory;
    }

    function compareCSV() {
        $varDir = $this->filesystem->getDirectoryRead($this::VAR_DIR);

        $file1 = $varDir->getAbsolutePath().$this::PATH_A;
        $file2 = $varDir->getAbsolutePath().$this::PATH_B;

        $file1_array = file($file1);
        $file1_skus = [];
        foreach($file1_array as $file1_row)
        {
            $file1_skus[] = explode(';', $file1_row)[1];
        }

        $file2_array = file($file2);
        $file2_skus = [];
        foreach($file2_array as $file2_row)
        {
            $file2_skus[] = explode(';', $file2_row)[1];
        }

        $differences = array();

        foreach ($file1_skus as $row1) {
            if (!in_array($row1, $file2_skus)) {
                $differences[] = $row1;
            }
        }

        return $differences;
    }
}
