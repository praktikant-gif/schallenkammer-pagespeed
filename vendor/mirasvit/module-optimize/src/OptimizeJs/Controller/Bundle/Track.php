<?php
/**
 * Mirasvit
 *
 * This source file is subject to the Mirasvit Software License, which is available at https://mirasvit.com/license/.
 * Do not edit or add to this file if you wish to upgrade the to newer versions in the future.
 * If you wish to customize this module for your needs.
 * Please refer to http://www.magentocommerce.com for more information.
 *
 * @category  Mirasvit
 * @package   mirasvit/module-optimize
 * @version   2.1.21
 * @copyright Copyright (C) 2025 Mirasvit (https://mirasvit.com/)
 */



namespace Mirasvit\OptimizeJs\Controller\Bundle;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\View\Asset\Minification;
use Mirasvit\Core\Service\SerializeService;
use Mirasvit\OptimizeJs\Api\Repository\BundleFileRepositoryInterface;

class Track extends Action
{
    private $bundleFileRepository;

    private $minification;

    public function __construct(
        BundleFileRepositoryInterface $bundleFileRepository,
        Minification $minification,
        Context $context
    ) {
        $this->bundleFileRepository = $bundleFileRepository;
        $this->minification         = $minification;

        parent::__construct($context);
    }

    /**
     * {@inheritdoc}
     */
    public function execute()
    {
        $layout = $this->getRequest()->getParam('layout', '');
        $urls   = $this->getRequest()->getParam('urls', []);

        foreach ($urls as $url) {
            if (preg_match('/.*?(frontend|base)\/([^\/]+)\/([^\/]+)\/([^\/]+)\/(.*)$/i', $url, $matches)) {
                if (count($matches) !== 6) {
                    continue;
                }

                $area   = $matches[1];
                $theme  = $this->sanitizeTheme($matches[2] . '/' . $matches[3]);
                $locale = $this->sanitizeLocale($matches[4]);
                $file   = $this->sanitizeFilename($this->minification->removeMinifiedSign($matches[5]));
                $layout = $this->sanitizeLayout($layout);

                if (!$theme || !$locale || !$file || !$layout) {
                    continue;
                }

                $bundleFile = $this->bundleFileRepository->create()
                    ->setArea($area)
                    ->setTheme($theme)
                    ->setLocale($locale)
                    ->setLayout($layout)
                    ->setFilename($file);

                $this->bundleFileRepository->ensure($bundleFile);
            }
        }

        /** @var \Magento\Framework\App\Response\Http $response */
        $response = $this->getResponse();
        $response->representJson(SerializeService::encode([
            'success' => true,
        ]));
    }

    private function sanitizeLayout(string $layout): ?string
    {
        return preg_match('/^[a-zA-Z0-9\-_]+$/', $layout) ? $layout : '';
    }

    private function sanitizeTheme(string $theme): ?string
    {
        return preg_match('/^[a-zA-Z0-9\-_]+\/[a-zA-Z0-9\-_]+$/', $theme) ? $theme : null;
    }

    private function sanitizeLocale(string $locale): ?string
    {
        return preg_match('/^[a-z]{2}_[A-Z]{2}$/', $locale) ? $locale : null;
    }

    private function sanitizeFilename(string $file): ?string
    {
        return preg_match('/^[a-zA-Z0-9\-_\/\.]+$/', $file) ? $file : null;
    }
}
