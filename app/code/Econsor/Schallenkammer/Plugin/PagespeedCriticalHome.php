<?php
declare(strict_types=1);

namespace Econsor\Schallenkammer\Plugin;

use Magento\Framework\View\Result\Layout;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\App\Request\Http;

class PagespeedCriticalHome
{
    private Http $request;

    public function __construct(Http $request)
    {
        $this->request = $request;
    }

    public function afterRenderResult(
        Layout $subject,
        Layout $result,
        ResponseInterface $response
    ) {
        if (
            BP !== '/home/p-btsd26/html/staging-2-kopie/shop-staging' ||
            strtolower((string) $this->request->getServer('HTTP_HOST'))
                !== 'pagespeed.schallenkammer.de'
            || !method_exists($response, 'getContent')
            || !method_exists($response, 'setContent')
        ) {
            return $result;
        }

        $path = $this->request->getPathInfo();
        $route = rtrim($path, '/');
        if ($route === '/magnetfolien' || $route === '/catalogsearch/result') {
            $page = (string) $response->getContent();
            $candidate = $this->useSplitBundle($page, $route);
            if ($candidate !== $page) {
                $response->setContent($candidate);
            }
            return $result;
        }

        if ($this->request->getFullActionName() !== 'cms_index_index'
            || !in_array($path, ['', '/', '/en', '/en/'], true)
        ) {
            return $result;
        }

        $html = (string) $response->getContent();

        $route = parse_url($this->request->getRequestUri(), PHP_URL_PATH);
        if (in_array($route, ['/en', '/en/'], true)) {
            if (preg_match('~<html\b[^>]*\blang=["\x27]en(?:-[a-z]{2})?["\x27]~i', $html)) {
                $response->setContent($this->prioritizeEnglishMobileHero($html));
            }
            return $result;
        }

        if (
            !preg_match('~<html\b[^>]*\blang=["\x27]de(?:-DE)?["\x27]~i', $html) ||
            strpos($html, 'pagespeed-critical-home-de.css') !== false
        ) {
            return $result;
        }

        $cssFile = BP . '/pub/media/pagespeed-critical-home-de.css';

        if (
            !is_readable($cssFile) ||
            hash_file('sha256', $cssFile) !==
            '61b4979babf01d441becf8b0ff589aa91cc8b9ae4ef11c115e96d48bc5670d39'
        ) {
            return $result;
        }

        $pattern = '~<link\b(?=[^>]*\brel=["\x27]stylesheet["\x27])'
            . '(?=[^>]*\bhref=["\x27](?:https://(?:pagespeed|staging2)\.schallenkammer\.de)?'
            . '/static/(?:version[0-9]+/)?_cache/merged/d141fc20d1685c7c356476ab41b8f8bc\.min\.css["\x27])[^>]*>~i';

        $headEnd = stripos($html, '</head>');

        if ($headEnd === false) {
            return $result;
        }

        $head = substr($html, 0, $headEnd);

        if (preg_match_all($pattern, $head, $matches) !== 1) {
            return $result;
        }

        $original = $matches[0][0];

        if (
            preg_match('~\bonload\s*=~i', $original) ||
            preg_match('~\bmedia=["\x27](?!all["\x27])~i', $original)
        ) {
            return $result;
        }

        $stylesheet = preg_replace('~\s+media=["\x27]all["\x27]~i', '', $original);
        $stylesheet = rtrim($stylesheet, '/> ');
        $async = $stylesheet
            . ' media="not all and (max-width: 767px)"'
            . ' onload="this.onload=null;this.media=\'all\';var c=document.getElementById(\'pagespeed-critical-home\');if(c)c.remove();">';

        $cssContent = file_get_contents($cssFile);

        if ($cssContent === false
            || stripos($cssContent, '</style') !== false) {
            return $result;
        }

        $critical = '<style id="pagespeed-critical-home" media="screen and (max-width: 767px)">'
            . str_replace('https://staging2.schallenkammer.de/', '/', $cssContent)
            . '</style>';

        $replacement = $critical
            . $async
            . '<noscript>' . $original . '</noscript>';

        $newHead = str_replace($original, $replacement, $head);
        // PageSpeed: move existing hero preload before inline CSS.
        $preloadPattern = '~<link\b(?=[^>]*\brel=["\x27]preload["\x27])(?=[^>]*\bas=["\x27]image["\x27])(?=[^>]*\bhref=["\x27]https://staging2\.schallenkammer\.de/media/wysiwyg/Slider_Messe_2_1-pagespeed\.webp["\x27])[^>]*>~i';

        if (preg_match_all($preloadPattern, $newHead, $preloads) === 1) {
            $preload = $preloads[0][0];
            $candidate = str_replace($preload, '', $newHead);

            if (substr_count($candidate, $critical) === 1) {
                $newHead = str_replace(
                    $critical,
                    $preload . $critical,
                    $candidate
                );
            }
        }

        $response->setContent($newHead . substr($html, $headEnd));

        return $result;
    }

    private function useSplitBundle(string $html, string $path): string
    {
        $asset = $path === '/magnetfolien'
            ? '9714acf302896ba8ed0e2749e06abbfb'
            : '14c92a89f0f0b0b44e24d23f27c1228d';
        $name = 'pagespeed-sprint-' . $asset . '.min.js';
        if (!is_file(BP . '/pub/static/_cache/merged/' . $name)) {
            return $html;
        }

        $pattern = '~(<script\b(?![^>]*\bintegrity\s*=)[^>]*\bsrc=(["\x27])'
            . '(?:https://(?:pagespeed|staging2)\.schallenkammer\.de)?'
            . '/static/(?:version[0-9]+/)?_cache/merged/)' . $asset . '\.min\.js\2~i';

        return preg_replace_callback(
            $pattern,
            static fn (array $match): string => $match[1] . $name . $match[2],
            $html,
            1
        ) ?? $html;
    }

    private function prioritizeEnglishMobileHero(string $html): string
    {
        $hero = '/media/iopt/wysiwyg/Slider/AdobeStock_650489825_bearbeitet_Kopie_1.webp';
        $headEnd = stripos($html, '</head>');
        if ($headEnd === false || !str_contains($html, $hero) || !is_readable(BP . '/pub' . $hero)) {
            return $html;
        }

        $head = substr($html, 0, $headEnd);
        $legacy = '~<link\b(?=[^>]*\brel=["\x27]preload["\x27])'
            . '(?=[^>]*\bas=["\x27]image["\x27])'
            . '(?=[^>]*\bhref=["\x27](?:https://pagespeed\.schallenkammer\.de)?'
            . '/media/wysiwyg/Slider_Messe_2_1-pagespeed\.webp["\x27])[^>]*>~i';
        if (str_contains($head, $hero) || preg_match_all($legacy, $head, $matches) !== 1
            || preg_match('~\bmedia\s*=~i', $matches[0][0])
        ) {
            return $html;
        }

        $original = $matches[0][0];
        $desktop = preg_replace('~\s*/?>$~', ' media="(width > 768px)">', $original);
        $mobile = '<link rel="preload" as="image" fetchpriority="high" media="(max-width: 768px)" href="'
            . $hero . '">';
        return str_replace($original, $desktop . $mobile, $head) . substr($html, $headEnd);
    }
}
