<?php
/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */

namespace Wyomind\ElasticsearchCore\Controller\Adminhtml\Tools;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Json\Helper\Data;
use Wyomind\ElasticsearchCore\Elasticsearch\ClientBuilder;
use Wyomind\Framework\Helper\Module;

/**
 * Class Test
 */
class TestAnalyzer extends Action
{
    /**
     * Authorization level of a basic admin session
     * @see _isAllowed()
     */
    const ADMIN_RESOURCE = 'Wyomind_ElasticsearchCore::main';

    /**
     * @var Data
     */
    protected $_jsonHelper = null;
    /**
     * @var Module
     */
    protected $framework;

    /**
     * @param Module $framework
     * @param Context $context
     * @param Data $jsonHelper
     */
    public function __construct(
        Module $framework,
        Context $context,
        Data $jsonHelper
    ) {
    
        parent::__construct($context);
        $this->_jsonHelper = $jsonHelper;
        $this->framework = $framework;
    }

    /**
     * @return ResponseInterface|ResultInterface
     */
    public function execute()
    {

        $analyzers = [];

        $builtInAnalyzers = $this->getRequest()->getParam('built-in-analyzer');
        if ($builtInAnalyzers) {
            foreach ($builtInAnalyzers as $analyzer) {
                $analyzers[$analyzer] = ['analyzer' => $analyzer, 'builtin' => true];
            }
        }

        try {
            $analyzersParam = json_decode($this->getRequest()->getParam('analyzer'), true);
        } catch (\Throwable $e) {
            return $this->getResponse()->representJson($this->_jsonHelper->jsonEncode(['error' => __('Invalid json string.')]));
        }
        if ($analyzersParam === null) {
            return $this->getResponse()->representJson($this->_jsonHelper->jsonEncode(['error' => __('Invalid json string.')]));
        }

        $analyzers = array_merge($analyzers, $analyzersParam);

        $phrases = $this->getRequest()->getParam('phrase');

        $results = [];
        $hosts = explode(',', $this->framework->getStoreConfig('wyomind_elasticsearchcore/configuration/servers'));
        array_walk($hosts, function (&$host) {
            $host = trim($host, '/');
        });

        $client = ClientBuilder::create()->setHosts([$hosts[0]])->build();

        $phrases = explode("\n\n", $phrases);
        foreach ($phrases as $phrase) {
            foreach ($analyzers as $code => $analyzer) {
                $builtin = $analyzer['builtin'] ?? false;
                unset($analyzer['builtin']);
                $analyzer['text'] = $phrase;
                try {
                    $result = $client->indices()->analyze(['body' => $analyzer]);
                } catch (\Exception $e) {
                    $error = json_decode($e->getMessage(), true);
                    if ($error) {
                        $results[$code][] = $error;
                    } else {
                        $results[$code][] = ['error' => ['root_cause' => [0 => ["reason" => $e->getMessage()]]]];
                    }
                    $result = [];
                }
                $tokens = [];
                if (isset($result['tokens'])) {
                    foreach ($result['tokens'] as $token) {
                        $tokens[] = htmlentities($token['token']);
                    }
                    $results[$code][] = ['tokens' => $tokens, 'builtin' => $builtin];
                } else {
                    if (!isset($results[$code])) {
                        $results[$code][] = ['error' => __('Error: ')];
                    }
                }
            }
        }
        return $this->getResponse()->representJson($this->_jsonHelper->jsonEncode($results));

    }
}
