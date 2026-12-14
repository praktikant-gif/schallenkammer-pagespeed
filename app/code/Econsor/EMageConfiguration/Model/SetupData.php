<?php

namespace Econsor\EMageConfiguration\Model;

class SetupData
{
    /**
     * Default scope type
     */
    const SCOPE_TYPE_DEFAULT = 'default';

    /**
     * Dynamic xml value
     */
    const DYNAMIC_VALUE = 'DYNAMIC_VALUE';

    /**
     * @var \Magento\Framework\App\Config\Storage\WriterInterface
     */
    protected $configWriter;

    /**
     * @var \Econsor\EMageConfiguration\Helper\Config
     */
    protected $configHelper;

    /**
     * @var \Econsor\EMageConfiguration\Helper\DynamicData
     */
    protected $dataHelper;

    /**
     * SetupData constructor.
     * @param \Magento\Framework\App\Config\Storage\WriterInterface $configWriter
     * @param \Econsor\EMageConfiguration\Helper\Config $configHelper
     * @param \Econsor\EMageConfiguration\Helper\DynamicData $dataHelper
     */
    public function __construct(
        \Magento\Framework\App\Config\Storage\WriterInterface $configWriter,
        \Econsor\EMageConfiguration\Helper\Config $configHelper,
        \Econsor\EMageConfiguration\Helper\DynamicData $dataHelper

    ){
        $this->configWriter = $configWriter;
        $this->configHelper = $configHelper;
        $this->dataHelper = $dataHelper;
    }

    /**
     * process data structure objects as separate items
     */
    public function processDataRows() {
        $configColumns = $this->configHelper->getConfigColumns();

        foreach ($configColumns['data']['structure_object'] as $item) {
            $keys = $this->arrayKeysMulti($item);
            $keyNumbers = count($keys);
            $path = $this->pathFinder($keys);

            if($keyNumbers == 4) {
                $value = $item[$keys[0]][$keys[1]][$keys[2]][$keys[3]];
            } else {
                $value = $item[$keys[0]][$keys[1]][$keys[2]];
            }

            if($value == 'DYNAMIC_VALUE') {
                $value = $this->dataHelper->getData($path);
            }

            $this->writeConfig($path, $value);
        }
    }

    public function arrayKeysMulti(array $array){
        $keys = array();

        foreach ($array as $key => $value) {
            $keys[] = $key;

            if (is_array($value)) {
                $keys = array_merge($keys, $this->arrayKeysMulti($value));
            }
        }

        return $keys;
    }

    /**
     * @param $structure | array with all path attributes
     * path attributes get split to a string and separated by /
     */
    public function pathFinder($structureObject) {
        return $stringifier = implode('/', $structureObject);
    }


    private function writeConfig($path, $value) {
        try {
            $this->configWriter->save($path, $value);
        } catch (Exception $e) {

        }
    }
}