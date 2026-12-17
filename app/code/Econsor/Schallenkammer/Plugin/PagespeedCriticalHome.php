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
                !== 'pagespeed.schallenkammer.de' ||
            $this->request->getFullActionName() !== 'cms_index_index' ||
            !in_array($this->request->getPathInfo(), ['', '/', '/en', '/en/'], true)
        ) {
            return $result;
        }

        if (
            !method_exists($response, 'getContent') ||
            !method_exists($response, 'setContent')
        ) {
            return $result;
        }

        $html = (string) $response->getContent();

        $route = parse_url($this->request->getRequestUri(), PHP_URL_PATH);
        if (in_array($route, ['/en', '/en/'], true)) {
            if (preg_match('~<html\b[^>]*\blang=["\x27]en(?:-[a-z]{2})?["\x27]~i', $html)) {
                $html = $this->prioritizeEnglishMobileHero($html);
                $response->setContent($this->preferCompressedFonts($html));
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

        $pattern = '~<link\b(?=[^>]*\brel=["\x27]stylesheet["\x27])(?=[^>]*\bhref=["\x27]https://staging2\.schallenkammer\.de/static/[^"\x27>]*_cache/merged/[^"\x27>]+\.css["\x27])[^>]*>~i';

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

        // PageSpeed: reversible WOFF2 test for German homepage.
        $stylesheet = $original;

        $woff2Critical = BP . '/pub/media/pagespeed-critical-home-woff2-fa-test.css';

        $woff2Merged = BP . '/pub/static/_cache/merged/pagespeed-home-woff2-fa-test.min.css';

        $woff2Original = BP . '/pub/static/_cache/merged/d141fc20d1685c7c356476ab41b8f8bc.min.css';

        if (
            strpos($original, '/_cache/merged/d141fc20d1685c7c356476ab41b8f8bc.min.css') !== false
            && is_readable($woff2Original)
            && hash_file('sha256', $woff2Original) === 'da3b32466dffc4945192178c90df4412e50614ed2da7c1be0492850f786d3ef4'
            && is_readable($woff2Critical)
            && hash_file('sha256', $woff2Critical) === 'eaf24a874aade7f2a0d8c45923472b5d147b1f14c9904ccc808a3b490012cc4d'
            && is_readable($woff2Merged)
            && hash_file('sha256', $woff2Merged) === '1734dd3b3375552f13aeb7a22d6214d69c8b1353861d079ce569eadf9b819cbc'
        ) {
            $cssFile = $woff2Critical;
            $stylesheet = str_replace(
                '/_cache/merged/d141fc20d1685c7c356476ab41b8f8bc.min.css',
                '/_cache/merged/pagespeed-home-woff2-fa-test.min.css',
                $original
            );
        }

        $async = preg_replace(
            '~\s+media=["\x27]all["\x27]~i',
            '',
            $stylesheet
        );

        $async = rtrim($async, '/> ');
        $async .= ' media="print" onload="this.onload=null;this.media=\'all\';var c=document.getElementById(\'pagespeed-critical-home\');if(c)c.remove();">';

        $cssContent = file_get_contents($cssFile);

        if ($cssContent === false
            || stripos($cssContent, '</style') !== false) {
            return $result;
        }

        $critical = '<style id="pagespeed-critical-home">'
            . $cssContent
            . '</style>';

        $replacement = $critical
            . $async
            . '<noscript>' . $stylesheet . '</noscript>';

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

        // PageSpeed: load desktop stylesheet only when required.
        $desktopPattern = '~<link\b(?=[^>]*\bhref=["\x27][^"\x27>]+/css/styles-l\.min\.css["\x27])(?=[^>]*\brel=["\x27]stylesheet["\x27])[^>]*>~i';

        if (preg_match_all($desktopPattern, $newHead, $desktopLinks) === 1) {
            $desktopLink = $desktopLinks[0][0];

            $encodedLink = json_encode(
                $desktopLink,
                JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
            );

            if ($encodedLink !== false) {
                $loader = '<script id="pagespeed-desktop-css-v2">'
                    . '(function(){var m=matchMedia("(min-width:768px)");'
                    . 'var s=document.currentScript;var loaded=false;'
                    . 'function load(){if(!m.matches||loaded)return;'
                    . 's.insertAdjacentHTML("beforebegin",' . $encodedLink . ');'
                    . 'loaded=true;}load();'
                    . 'if(m.addEventListener)m.addEventListener("change",load);'
                    . 'else m.addListener(load);})();</script>'
                    . '<noscript>' . $desktopLink . '</noscript>';

                // PageSpeed CLS test B1: keep original desktop stylesheet.
            }
        }

        $response->setContent($newHead . substr($html, $headEnd));

        return $result;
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

    private function preferCompressedFonts(string $html): string
    {
        $headEnd = stripos($html, '</head>');
        if ($headEnd === false || str_contains($html, 'id="pagespeed-home-fonts"')) {
            return $html;
        }

        $faces = [
            ['Glober', 400, 'Glober-Regular'],
            ['Glober', 600, 'Glober-SemiBold'],
            ['Glober', 700, 'Glober-Bold'],
            ['PTSans', 400, 'PTSans-Regular'],
            ['PTSans', 700, 'PTSans-Bold'],
        ];
        $css = '';
        foreach ($faces as [$family, $weight, $name]) {
            $asset = '/media/pagespeed-fonts/' . $name . '-pagespeed.woff2';
            if (!is_readable(BP . '/pub' . $asset)) {
                return $html;
            }
            $css .= '@font-face{font-family:"' . $family . '";font-style:normal;font-weight:' . $weight
                . ';font-display:swap;src:url("' . $asset . '") format("woff2")}';
        }

        return substr_replace($html, '<style id="pagespeed-home-fonts">' . $css . '</style>', $headEnd, 0);
    }
}
