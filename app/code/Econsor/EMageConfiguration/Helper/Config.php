<?php

namespace Econsor\EMageConfiguration\Helper;

/**
 *
 */
class Config
{
    /**
     * @var \Magento\Framework\Xml\Parser
     */
    protected $parser;

    /**
     * @var \Magento\Framework\Module\Dir\Reader
     */
    protected $moduleDirReader;

    /**
     * File constructor.
     * @param \Magento\Framework\Xml\Parser $parser
     * @param \Magento\Framework\Module\Dir\Reader $moduleDirReader
     */

    public function __construct(
        \Magento\Framework\Xml\Parser $parser,
        \Magento\Framework\Module\Dir\Reader $moduleDirReader
    ){
        $this->parser = $parser;
        $this->moduleDirReader = $moduleDirReader;
    }

    public function getConfigColumns() {
        $path = $this->moduleDirReader->getModuleDir('etc', 'Econsor_EMageConfiguration')
            . DIRECTORY_SEPARATOR . 'configColumns.xml';
        $parsedXml = $this->parser->load($path)->xmlToArray();
        return $parsedXml;
    }
}
