<?php
declare(strict_types=1);

namespace Econsor\Schallenkammer\Plugin;

use Magento\Framework\View\Result\Layout;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\App\Request\Http;

class PagespeedCriticalWhiteboards
{
    // Exact U+F067 outline from Ves/Megamenu's original font. Other glyphs use its complete face.
    private const LEGACY_PLUS_STYLE = '<style id="pagespeed-fa4-plus" media="(max-width:767px)">@font-face{font-family:FontAwesome;'
        . 'font-style:normal;font-weight:400;src:url(data:font/woff2;base64,'
        . 'd09GMgABAAAAAAHIAAwAAAAAA+gAAAF7AAQBBgAAAAAAAAAAAAAAAAAAAAAAAAAAGhQGYAA0EQgKbHgBNgIk'
        . 'AwgLBgAEIAWCVAcgGx0DAC4G7Bb5ELuyG8/HUkwtYh7PLFuNINqP/ew9QSWLJkLSRqh4pYpqjIRooUPlW/3P'
        . '//+53Z2/FF5IM9yaaMTn1nZICUKjJfJMszsA8hE0deomwQOP1XJN1wTuAul8TEwwDCwtgYlRKeRuUakUhVhs'
        . 'CDQCQtazcjpeFPL8Ia+Bq3zetA5xR3Mru2vrxj/4A6WKUvSDAEAPh4QMnUygk9cDuVzwo6qypKUN0qgqib3I'
        . 'ERiAYYAcEAP7qrf6xqRU/d1HZI1UnH42NGVEw/271KSdYT2vI/lIn4LFOwACeZTLHRbXlrF/tQ014CMdDnyv'
        . 'v19QnBQVaiUQlP6vo7sygDRlJ1bsCQLJAAcSQmAKADXmMJHXYQlqGLovMGm2ATOjb5gb+sHCwN8o8f+e8QVK'
        . 'EZPOkKC5u4yKVu48LyVSJLkh0ITDQcjlGEVUMVVkd70ISz5PYiKnivlcqj2VLuW4iy6YEusSxunSEGWqi/aC'
        . 'M9U3ITKqC7Ep/zKecQAA'
        . ') format("woff2");unicode-range:U+F067}</style>';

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
        // Prioritize the verified images on these German and English pages.
        if (BP === '/home/p-btsd26/html/staging-2-kopie/shop-staging'
            && strtolower((string)$this->request->getServer('HTTP_HOST')) === 'pagespeed.schallenkammer.de'
            && method_exists($response, 'getContent') && method_exists($response, 'setContent')
        ) {
            $route = rtrim((string)parse_url($this->request->getRequestUri(), PHP_URL_PATH), '/');
            $page = (string) $response->getContent();
            $updated = $this->renderImageLabels($page, $subject);
            $updated = $this->inlineMobileCriticalCss($updated, (string) $this->request->getFullActionName());
            $updated = $this->addFontSubsets($updated);
            // Measurement switch of the test shop: the same page without the image package.
            if ($this->request->getQuery("psab") !== "bilder") {
                $updated = $this->sizeImages($updated);
            }
            if ($updated !== $page) {
                $response->setContent($updated);
            }
            if ($route === '/whiteboards/glassboards'
                && $this->request->getFullActionName() === 'catalog_category_view'
            ) {
                $page = (string) $response->getContent();
                $updated = $this->loadGlassboardFragmentsInertly($page);
                if ($updated !== $page) {
                    $response->setContent($updated);
                }
            }
            if (in_array($route, ['/magnethaftflachen', '/en/magnethaftflachen'], true)) {
                $html = (string) $response->getContent();
                $updated = $this->prioritizeHoldingSurfaceBanner($html);
                if ($updated !== $html) {
                    $response->setContent($updated);
                }
            }
            $imageClass = match ($route) {
                '/glas-whiteboard-premium.html', '/glas-whiteboard.html' => 'gallery-placeholder__image',
                '/alle-produkte', '/magnetfolien/magnetfolie-selbstklebend' => 'product-image-photo',
                default => null,
            };
            if ($imageClass !== null) {
                $html = (string) $response->getContent();
                $pattern = '~<img\b(?=[^>]*\sclass=(["\x27])[^"\x27]*\b' . $imageClass
                    . '\b[^"\x27]*\1)[^>]*>~i';
                $updated = preg_replace_callback($pattern, static function (array $match): string {
                    $tag = preg_replace(
                        '~\s(?:loading|fetchpriority)\s*=\s*(?:"[^"]*"|\x27[^\x27]*\x27|[^\s>]+)~i',
                        '',
                        $match[0]
                    ) ?? $match[0];
                    return substr_replace($tag, ' fetchpriority="high" loading="eager"', 4, 0);
                }, $html, 1);
                if ($updated !== null && $updated !== $html) {
                    $response->setContent($updated);
                }
            }
            if ($this->request->getFullActionName() === 'cms_page_view' && in_array($route, [
                '/magnete-fuer-lean-management', '/anwendungsbeispiele',
                '/en/magnete-fuer-lean-management', '/en/anwendungsbeispiele',
            ], true)) {
                $page = (string) $response->getContent();
                $updated = $this->omitUnusedProductMaps($page);
                if ($updated !== $page) {
                    $response->setContent($updated);
                }
            }

            $action = $this->request->getFullActionName();
            if (($action === 'catalog_category_view' && in_array($route, [
                '/en/whiteboards/glassboards',
                '/magnetfolien',
            ], true)) || ($action === 'catalog_product_view' && in_array($route, [
                '/ampeln.html',
                '/en/magnetic-foil-190.html',
                '/en/magnetic-system-pot-magnet-with-magnetic-core-made-of-ferrite.html',
                '/en/traffic-lights.html',
                '/magnetfolie-190-roh.html',
                '/magnetsystem-topfmagnet-mit-magnetkern-aus-ferrit.html',
            ], true))) {
                $page = (string) $response->getContent();
                $head = stripos($page, '</head>');
                if ($head !== false && !str_contains($page, 'id="pagespeed-fa4-plus"')) {
                    $response->setContent(substr_replace($page, self::LEGACY_PLUS_STYLE, $head, 0));
                }
            }

            $categoryFilter = $this->request->getParam('cat');
            $filteredSearch = in_array($route, [
                '/catalogsearch/result/index', '/en/catalogsearch/result/index',
            ], true) && (is_string($categoryFilter) || is_int($categoryFilter))
                && ctype_digit((string) $categoryFilter) && (int) $categoryFilter > 0;
            if (($filteredSearch || in_array($route, ['/catalogsearch/result', '/en/catalogsearch/result'], true))
                && $this->request->getFullActionName() === 'catalogsearch_result_index'
            ) {
                $page = (string) $response->getContent();
                $originalPage = $page;
                if ($categoryFilter === null
                    && in_array($route, ['/catalogsearch/result', '/en/catalogsearch/result'], true)
                ) {
                    $page = $this->omitUnusedProductMaps($page, true);
                }
                $prioritize = true;
                $updated = preg_replace_callback(
                    '~<img\b[^>]*\sclass=(?:"[^"]*\bproduct-image-photo\b[^"]*"|\x27[^\x27]*\bproduct-image-photo\b[^\x27]*\x27)[^>]*>~i',
                    static function (array $match) use (&$prioritize): string {
                        $tag = preg_replace(
                            '~(\sloading=)(["\x27])lazy\2~i',
                            '$1$2eager$2',
                            $match[0],
                            1
                        ) ?? $match[0];
                        if ($prioritize && !preg_match('~\sfetchpriority\s*=~i', $tag)) {
                            $tag = substr_replace($tag, ' fetchpriority="high"', 4, 0);
                        }
                        $prioritize = false;
                        return $tag;
                    },
                    $page,
                    $filteredSearch ? 1 : 2
                );
                if ($updated !== null && $updated !== $originalPage) {
                    $response->setContent($updated);
                }
                return $result;
            }
            if (in_array($route, ['/whiteboards/glassboards', '/en/whiteboards/glassboards'], true)
                && $this->request->getFullActionName() === 'catalog_category_view'
            ) {
                $optimized = '/media/iopt/wysiwyg/14800.xxx_Glass_board_Premium_2-pagespeed-1600.webp';
                if (is_file(BP . '/pub' . $optimized)) {
                    $page = (string) $response->getContent();
                    $updated = preg_replace_callback(
                        '~\bdata-background-images=(?:"[^"]*"|\x27[^\x27]*\x27)~i',
                        static fn (array $match): string => str_replace(
                            '14800.xxx_Glass_board_Premium_2.webp',
                            '14800.xxx_Glass_board_Premium_2-pagespeed-1600.webp',
                            $match[0]
                        ),
                        $page
                    );
                    if ($updated !== null) {
                        $updated = preg_replace_callback(
                            '~<style\b[^>]*>.*?</style>~is',
                            static fn (array $match): string => str_replace(
                                '/media/iopt/wysiwyg/14800.xxx_Glass_board_Premium_2.webp',
                                '/media/iopt/wysiwyg/14800.xxx_Glass_board_Premium_2-pagespeed-1600.webp',
                                $match[0]
                            ),
                            $updated
                        );
                    }
                    $banner = '/media/iopt/wysiwyg/glassboard/banner-glassboard.webp';
                    if ($updated !== null && is_file(BP . '/pub' . $banner)) {
                        $head = stripos($updated, '</head>');
                        if ($head !== false && str_contains($updated, $banner)
                            && !str_contains(substr($updated, 0, $head), 'codex-glassboards-lcp')
                        ) {
                            $preload = '<link id="codex-glassboards-lcp" rel="preload" as="image"'
                                . ' media="(max-width: 768px)" fetchpriority="high" href="' . $banner . '">';
                            $updated = substr_replace($updated, $preload, $head, 0);
                        }
                    }
                    if ($updated !== null && $updated !== $page) {
                        $response->setContent($updated);
                    }
                }
            }

            $heroes = [
                '/magnetfolien' => '/media/iopt/uploads/2018/02/magnetfolie-165-170.webp',
                '/anwendungsbeispiele' => '/media/iopt/wysiwyg/KVP-Dokumentation-Magnetfolie-beschreibbar-1107601001-01-web-1_1.webp',
                '/en/magnetfolien' => '/media/iopt/uploads/2018/02/magnetfolie-165-170.webp',
                '/en/anwendungsbeispiele' => '/media/iopt/wysiwyg/KVP-Dokumentation-Magnetfolie-beschreibbar-1107601001-01-web-1_1.webp',
            ];
            if (isset($heroes[$route])) {
                $image = $heroes[$route];
                $page = (string)$response->getContent();
                $head = stripos($page, '</head>');
                if ($head !== false && !str_contains(substr($page, 0, $head), $image)
                    && str_contains($page, $image) && is_readable(BP . '/pub' . $image)
                ) {
                    $preload = '<link rel="preload" as="image" fetchpriority="high" href="' . $image . '">';
                    $page = substr_replace($page, $preload, $head, 0);
                    $page = preg_replace_callback('~<img\b[^>]*>~i', static function ($match) use ($image) {
                        if (!str_contains($match[0], $image)) {
                            return $match[0];
                        }
                        return str_replace('loading="lazy"', 'loading="eager"', $match[0]);
                    }, $page);
                    if ($page !== null) {
                        $response->setContent($page);
                    }
                }
            }
        }

        // PageSpeed D1: isolated mobile critical CSS for three German categories.
        if (
            BP === '/home/p-btsd26/html/staging-2-kopie/shop-staging'
            && strtolower((string)$this->request->getServer('HTTP_HOST')) === 'pagespeed.schallenkammer.de'
            && $this->request->getFullActionName() === 'catalog_category_view'
        ) {
            $paths = [
                '/magnetsysteme' => 'magnetsysteme',
                '/magnetfolien' => 'magnetfolien',
                '/magnete/neodym-magnete' => 'neodym-magnete'
            ];
            $path = rtrim((string)parse_url($this->request->getRequestUri(), PHP_URL_PATH), '/');
            if (isset($paths[$path])
                && method_exists($response, 'getContent')
                && method_exists($response, 'setContent')
            ) {
                $html = (string)$response->getContent();
                $headEnd = stripos($html, '</head>');
                $asset = '/static/_cache/merged/f5289b91d5a0b705efd22748857bdf58.min.css';
                $hashes = ['magnetsysteme'=>'9020295caf5efc76948e17d280170d20ddb3ce19627daa7ade06ef6dc5fc64d1','magnetfolien'=>'72ec9c41af6a8a164895f0fca7e308d0df516d3a146a07776eecc8089e7f7638','neodym-magnete'=>'c6f03f75f4af42c4f7fc9a17765c1e62131b7eb625a2f25a77f65a9aca81cffa'];
                $name = $paths[$path];
                $file = BP.'/var/pagespeed-category-font-G1-20261203-130813/'.$name.'.css';
                if ($headEnd !== false
                    && preg_match('~<html\b[^>]*\blang=["\x27]de(?:-DE)?["\x27]~i', $html)
                    && strpos($html, 'id="pagespeed-critical-category-e1"') === false
                    && is_readable(BP.'/pub'.$asset)
                    && hash_file('sha256', BP.'/pub'.$asset) === '368a707c215bd09e2bbe3b2eaebd89c8f3419c4f03f6f8572b4d032f223551a0'
                    && is_readable($file)
                    && hash_file('sha256', $file) === $hashes[$name]
                ) {
                    $head = substr($html, 0, $headEnd);
                    $pattern = '~<link\b(?=[^>]*\brel=["\x27]stylesheet["\x27])(?=[^>]*\bhref=["\x27]https://staging2\.schallenkammer\.de'.preg_quote($asset,'~').'["\x27])[^>]*>~i';
                    if (preg_match_all($pattern, $head, $matches) === 1) {
                        $original = $matches[0][0];
                        $fontAsset = '/static/_cache/merged/pagespeed-category-font-G1.min.css';

                        if (!is_readable(BP.'/pub'.$fontAsset)
                            || hash_file('sha256',BP.'/pub'.$fontAsset) !==
                            'c3418cbede5eb97196a504548e67ade5bd158d26fe1fe906474a2b14038024a7'
                        ) {
                            return $result;
                        }

                        $optimized = str_replace($asset,$fontAsset,$original);
                        if (!preg_match('~\bonload\s*=~i', $original)
                            && !preg_match('~\bmedia\s*=\s*["\x27](?!all["\x27])~i', $original)
                        ) {
                            $css = file_get_contents($file);
                            if ($css !== false && stripos($css, '</style') === false) {
                                $async = preg_replace('~\s+media\s*=\s*["\x27]all["\x27]~i', '', $original);
                                $async = rtrim($async, '/> ');
                                $async .= ' media="not all and (max-width: 768px)" onload="this.onload=null;this.media=\'all\';">';
                                $critical = '<style id="pagespeed-critical-category-e1">@media (max-width: 768px){'.$css.'}</style>';
                                $async = str_replace($asset,$fontAsset,$async);
                                $replacement = $critical.$async.'<noscript>'.$optimized.'</noscript>';
                                $output = str_replace($original, $replacement, $head).substr($html,$headEnd);

                                // PageSpeed F1: responsive category image.
                                $mobileUrl = '/media/pagespeed-category-mobile-F1/'.$name.'-520.webp';
                                $mobileFile = BP.'/pub'.$mobileUrl;

                                $originalImages = [
                                    'magnetsysteme'=>'/media/iopt/catalog/category/magnetsysteme_1.webp',
                                    'magnetfolien'=>'/media/iopt/uploads/2018/02/magnetfolie-165-170.webp',
                                    'neodym-magnete'=>'/media/iopt/catalog/category/neodym-eisen-bor-magnete_1.webp'
                                ];

                                $imgPattern = '~<img\b(?=[^>]*\bdata-pagespeed-category-lcp=["\x27]1["\x27])[^>]*>~i';

                                if (is_readable($mobileFile)
                                    && preg_match_all($imgPattern,$output,$imgs) === 1
                                ) {
                                    $img = $imgs[0][0];

                                    if (strpos($img,$originalImages[$name]) !== false
                                        && !preg_match('~\bsrcset\s*=~i',$img)
                                    ) {
                                        $picture = '<picture data-pagespeed-mobile-f1="1" style="display:contents;">'
                                            .'<source media="(max-width: 768px)" type="image/webp" srcset="'.$mobileUrl.'">'
                                            .$img.'</picture>';

                                        $output = str_replace($img,$picture,$output);
                                    }
                                }

                                $response->setContent($output);
                            }
                        }
                    }
                }
                return $result;
            }
        }

        // PageSpeed: isolated product WOFF2 test.
        if (
            BP === '/home/p-btsd26/html/staging-2-kopie/shop-staging'
            && strtolower((string)$this->request->getServer('HTTP_HOST')) === 'pagespeed.schallenkammer.de'
            && $this->request->getFullActionName() === 'catalog_product_view'
            && parse_url($this->request->getRequestUri(), PHP_URL_PATH) === '/magnetfolie-190-roh.html'
            && method_exists($response,'getContent')
            && method_exists($response,'setContent')
        ) {
            $html = (string)$response->getContent();
            $end = stripos($html,'</head>');
            $old = '/static/_cache/merged/55583e393a71d82101de429144d9705b.min.css';
            $new = '/static/_cache/merged/pagespeed-product-woff2-fa-test.min.css';

            if (
                $end !== false
                && preg_match('~<html\b[^>]*\blang=["\x27]de(?:-DE)?["\x27]~i',$html)
                && is_readable(BP.'/pub'.$old)
                && hash_file('sha256',BP.'/pub'.$old) === '04132313102cdab645c830ec0b9307bb4e5bfc6c394fd9e703e842c9fa7efe9e'
                && is_readable(BP.'/pub'.$new)
                && hash_file('sha256',BP.'/pub'.$new) === 'c907fea42fcc0dd29ff2b9fe906475d0d4646d05ab350a01034a3a65ca6ed100'
            ) {
                $head = substr($html,0,$end);
                $pattern = '~<link\b(?=[^>]*\brel=["\x27]stylesheet["\x27])(?=[^>]*\bhref=["\x27]https://staging2\.schallenkammer\.de'.preg_quote($old,'~').'["\x27])[^>]*>~i';
                if (preg_match_all($pattern,$head,$m) === 1) {
                    $link = str_replace($old,$new,$m[0][0]);
                    $replacement = $link;
$criticalFile = BP.'/pub/media/pagespeed-critical-product-de.css';

if (
    is_readable($criticalFile)
    && hash_file('sha256',$criticalFile) === 'a4acbf2f01b1e348f1ea98a7dd606655af1b4ac821e5bf01d3fd931ada67bb46'
    && !preg_match('~\bonload\s*=~i',$link)
    && !preg_match('~\bmedia=["\x27](?!all["\x27])~i',$link)
) {
    $critical = file_get_contents($criticalFile);

    if ($critical !== false && stripos($critical,'</style') === false) {
        $async = preg_replace('~\s+media=["\x27]all["\x27]~i','',$link);
        $async = rtrim($async,'/> ');
        $async .= ' media="print" onload="this.onload=null;this.media=\'all\';var c=document.getElementById(\'pagespeed-critical-product\');if(c)c.remove();">';

        $replacement = '<style id="pagespeed-critical-product">'
            .$critical.'</style>'
            .$async
            .'<noscript>'.$link.'</noscript>';
    }
}

$output = str_replace($m[0][0],$replacement,$head).substr($html,$end);

$patternImage = '~<img\b(?=[^>]*\bclass=["\x27]gallery-placeholder__image["\x27])[^>]*>~i';

if (
    preg_match_all($patternImage,$output,$images) === 1
    && preg_match('~\bsrc="([^"]+)"~i',$images[0][0],$src)
    && strpos($src[1],'https://pagespeed.schallenkammer.de/media/catalog/product/') === 0
    && !preg_match('~\bfetchpriority\s*=~i',$images[0][0])
) {
    $preload = '<link rel="preload" as="image" href="'.$src[1].'" fetchpriority="high">';
    $position = strpos($output,'<style id="pagespeed-critical-product">');

    if ($position !== false && strpos($output,$preload) === false) {
        $output = str_replace(
            $images[0][0],
            preg_replace('~^<img\b~i','<img fetchpriority="high"',$images[0][0],1),
            $output
        );
        $output = substr_replace($output,$preload,$position,0);
    }
}

if (strpos($output,'<style id="pagespeed-critical-product">') !== false) {
    $desktopPattern = '~<link\b(?=[^>]*\bhref=["\x27]https://staging2\.schallenkammer\.de/static/frontend/econsor/schallenkammer/de_DE/css/styles-l\.min\.css["\x27])(?=[^>]*\brel=["\x27]stylesheet["\x27])[^>]*>~i';

    if (preg_match_all($desktopPattern,$output,$desktopLinks) === 1) {
        $desktopLink = $desktopLinks[0][0];

        $encoded = json_encode(
            $desktopLink,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        );

        if ($encoded !== false) {
            $loader = '<script id="pagespeed-product-desktop-css" data-cfasync="false">'
                . '(function(){var m=matchMedia("(min-width:768px)");'
                . 'var s=document.currentScript;var loaded=false;'
                . 'function load(){if(!m.matches||loaded)return;'
                . 's.insertAdjacentHTML("beforebegin",'.$encoded.');'
                . 'loaded=true;}load();'
                . 'if(m.addEventListener)m.addEventListener("change",load);'
                . 'else m.addListener(load);})();'
                . '</script><noscript>'.$desktopLink.'</noscript>';

            // PageSpeed Product CLS B1: keep original desktop stylesheet.
        }
    }
}

$response->setContent($output);
                }
            }
            return $result;
        }

        if (
            BP !== '/home/p-btsd26/html/staging-2-kopie/shop-staging' ||
            strtolower((string) $this->request->getServer('HTTP_HOST'))
                !== 'pagespeed.schallenkammer.de' ||
            $this->request->getFullActionName() !== 'cms_page_view' ||
            !in_array(parse_url($this->request->getRequestUri(), PHP_URL_PATH), ['/whiteboards', '/whiteboards/'], true)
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

        if (
            !preg_match('~<html\b[^>]*\blang=["\x27]de(?:-DE)?["\x27]~i', $html) ||
            strpos($html, 'pagespeed-critical-whiteboards-de.css') !== false
        ) {
            return $result;
        }

        $cssFile = BP . '/pub/media/pagespeed-critical-whiteboards-de.css';

        if (
            !is_readable($cssFile) ||
            hash_file('sha256', $cssFile) !==
            '18464ea713f0bce3aea9d012b6a3cdd2580a3b9f56fe4b078aba73f05a438364'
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

        // PageSpeed: reversible WOFF2 test for Whiteboards.
        $stylesheet = $original;
        $criticalUrl = '/media/pagespeed-critical-whiteboards-de.css';

        $fontCritical = BP . '/pub/media/pagespeed-critical-whiteboards-woff2-fa-test.css';
        $fontMerged = BP . '/pub/static/_cache/merged/pagespeed-whiteboards-woff2-fa-test.min.css';

        if (
            strpos($original, '/_cache/merged/d141fc20d1685c7c356476ab41b8f8bc.min.css') !== false
            && is_readable($fontCritical)
            && hash_file('sha256', $fontCritical) === '54bee920d13c16996438fa15caf6b4f9be9f5140af82d33c65ba5f2203844dd0'
            && is_readable($fontMerged)
            && hash_file('sha256', $fontMerged) === '1c16d4e63a01405624b925b65f4a771416463d037c7fd10dde648ae8589c837e'
        ) {
            $criticalUrl = '/media/pagespeed-critical-whiteboards-woff2-fa-test.css';
            $stylesheet = str_replace(
                '/_cache/merged/d141fc20d1685c7c356476ab41b8f8bc.min.css',
                '/_cache/merged/pagespeed-whiteboards-woff2-fa-test.min.css',
                $original
            );
        }

        $async = preg_replace(
            '~\s+media=["\x27]all["\x27]~i',
            '',
            $stylesheet
        );

        $async = rtrim($async, '/> ');
        $async .= ' media="print" onload="this.onload=null;this.media=\'all\';var c=document.getElementById(\'pagespeed-critical-whiteboards\');if(c)c.remove();">';

        $critical = '<link id="pagespeed-critical-whiteboards" rel="stylesheet" href="' . $criticalUrl . '">';

        // PageSpeed: inline critical CSS on Whiteboards.
        if ($criticalUrl === '/media/pagespeed-critical-whiteboards-woff2-fa-test.css') {
            $inlineCss = file_get_contents(BP . '/pub' . $criticalUrl);

            if (
                $inlineCss !== false
                && hash('sha256', $inlineCss) === '54bee920d13c16996438fa15caf6b4f9be9f5140af82d33c65ba5f2203844dd0'
                && stripos($inlineCss, '</style') === false
            ) {
                $inlineCss = preg_replace(
                    '~@charset\s+["\x27][^"\x27]+["\x27]\s*;~i',
                    '',
                    $inlineCss,
                    -1,
                    $removed
                );

                if ($inlineCss !== null && $removed === 2) {
                    $critical = '<style id="pagespeed-critical-whiteboards">'
                        . $inlineCss . '</style>';
                }
            }
        }

        $replacement = $critical
            . $async
            . '<noscript>' . $stylesheet . '</noscript>';

        $newHead = str_replace($original, $replacement, $head);
        $body = substr($html, $headEnd);

        $body = preg_replace_callback(
            '~<img\b[^>]*>~i',
            static function ($match) {
                $tag = $match[0];

                if (!preg_match('~\bclass=["\x27][^"\x27]*\bpagebuilder-mobile-only\b~i', $tag)) {
                    return $tag;
                }

                foreach (['MagnetwriteE', 'FerroP', 'Duenne', 'Classic_Whiteboards_Hauptseite'] as $name) {
                    $oldUrl = 'https://pagespeed.schallenkammer.de/media/iopt/wysiwyg/' . $name . '.webp';
                    $newUrl = 'https://pagespeed.schallenkammer.de/media/pagespeed-whiteboards-mobile/' . $name . '-mobile.webp';

                    $tag = str_replace(
                        ['src="' . $oldUrl . '"', "src='" . $oldUrl . "'"],
                        ['src="' . $newUrl . '"', "src='" . $newUrl . "'"],
                        $tag
                    );
                }

                return $tag;
            },
            $body
        ) ?? $body;

        $response->setContent($newHead . $body);

        return $result;
    }

    // Above-the-fold rules per page type, generated by tools/pagespeed/critical-pagetypes.mjs.
    // A changed merged stylesheet name or file digest leaves the original page untouched.
    private function inlineMobileCriticalCss(string $html, string $action): string
    {
        [$name, $digest, $assets] = match ($action) {
            'catalog_category_view', 'catalogsearch_result_index' => [
                'catalog',
                'd5f13bca79e745b273b7a4336797754e5cc18af41c5aad22b170fb33fc64adc6',
                ['f5289b91d5a0b705efd22748857bdf58' => 'de_DE', '6a3758f8f5509371b1f6c11fea3ae852' => 'en_US'],
            ],
            'catalog_product_view' => [
                'product',
                'c396d2aa60447509f44e6e791ff63a563ffd3854c4f053abad8810148ca531e5',
                ['55583e393a71d82101de429144d9705b' => 'de_DE', 'b7ad88a67669cc12b13c01b337f3d987' => 'en_US'],
            ],
            default => [null, null, []],
        };
        $end = stripos($html, '</head>');
        if ($name === null || $end === false || str_contains($html, 'id="pagespeed-critical-sprint"')) {
            return $html;
        }

        $head = substr($html, 0, $end);
        $pattern = '~<link\b(?=[^>]*\srel=["\x27]stylesheet["\x27])'
            . '(?=[^>]*\shref=["\x27](?:https://pagespeed\.schallenkammer\.de)?'
            . '/static/(?:version[0-9]+/)?_cache/merged/(' . implode('|', array_keys($assets)) . ')\.min\.css["\x27])'
            . '(?![^>]*\sonload\s*=)[^>]*>~i';
        if (preg_match_all($pattern, $head, $links) !== 1) {
            return $html;
        }
        $original = $links[0][0];
        if (preg_match('~\smedia\s*=\s*["\x27](?!all["\x27])~i', $original)) {
            return $html;
        }

        $path = BP . '/app/code/Econsor/Schallenkammer/view/frontend/templates/pagespeed-critical-' . $name . '.phtml';
        $css = is_readable($path) ? file_get_contents($path) : false;
        if ($css === false || hash('sha256', $css) !== $digest || stripos($css, '</style') !== false) {
            return $html;
        }

        $css = str_replace('/de_DE/', '/' . $assets[$links[1][0]] . '/', $css);
        $stylesheet = preg_replace('~\smedia\s*=\s*["\x27]all["\x27]~i', '', $original) ?? $original;
        $stylesheet = rtrim($stylesheet, '/> ')
            . ' media="not all and (max-width: 767px)" onload="this.onload=null;this.media=\'all\';'
            . 'var f=document.getElementById(\'pagespeed-fonts\');if(f)f.media=\'all\'">';
        $replacement = '<style id="pagespeed-critical-sprint" media="screen and (max-width: 767px)">' . $css . '</style>'
            . $stylesheet . '<noscript>' . $original . '</noscript>';

        return str_replace($original, $replacement, $head) . substr($html, $end);
    }

    // Closed menu images wait until the menu opens, and images loaded on demand reserve their natural size. Images of the
    // first screen stay as they are: with sizes on every image the main image appeared later in paired runs.
    private function sizeImages(string $html): string
    {
        $size = static function (array $match): string {
            static $known = [];
            $tag = $match[0];
            if (preg_match('~\s(?:width|height|style)\s*=~i', $tag)
                || !preg_match("~\sloading=[\"']lazy[\"']~i", $tag)
                || !preg_match('~\ssrc=["\x27](?:https://pagespeed\.schallenkammer\.de)?(/media/[^"\x27?#]+\.(?:webp|jpe?g|png|gif))["\x27]~i', $tag, $source)
                || str_contains($source[1], '..')
            ) {
                return $tag;
            }
            $file = BP . '/pub' . rawurldecode($source[1]);
            $known[$file] ??= is_file($file) ? (getimagesize($file) ?: []) : [];
            return $known[$file]
                ? substr_replace($tag, ' width="' . $known[$file][0] . '" height="' . $known[$file][1] . '"', 4, 0)
                : $tag;
        };
        // Markup inside scripts and templates is program text and stays untouched.
        $image = '~<(script|style|template|textarea)\b.*?</\1>(*SKIP)(*FAIL)|<img\b(?:[^>"\x27]|"[^"]*"|\x27[^\x27]*\x27)*>~is';
        $updated = preg_replace_callback($image, $size, $html);
        $start = $updated === null ? false : strpos($updated, '<nav class="navigation"');
        $end = $start === false ? false : strpos($updated, '</nav>', $start);
        if ($end === false) {
            return $updated ?? $html;
        }
        $menu = preg_replace_callback(
            $image,
            static fn (array $match): string => preg_match('~\sloading\s*=~i', $match[0])
                ? $match[0]
                : substr_replace($match[0], ' loading="lazy"', 4, 0),
            substr($updated, $start, $end - $start)
        );
        return $menu === null ? $updated : substr_replace($updated, $menu, $start, $end - $start);
    }

    // The Altimage script only looks up products by the "product" inputs of the page.
    private function renderImageLabels(string $html, Layout $page): string
    {
        $placeholder = '<!--pagespeed-altimage-->';
        if (!str_contains($html, $placeholder) || !str_starts_with(ltrim($html), '<')) {
            return $html;
        }
        $block = $page->getLayout()->getBlock('magecomp.altimage.block');
        if (!$block) {
            return $html;
        }

        $quote = '(?:\\\\?["\x27]|&quot;|&\#0?39;)?';
        preg_match_all('~<input\b[^>]*\sname=' . $quote . 'product' . $quote . '(?=[\s/>])[^>]*>~i', $html, $inputs);
        $ids = [];
        foreach ($inputs[0] as $input) {
            if (preg_match('~\svalue=' . $quote . '([0-9]+)~i', $input, $value)) {
                $ids[(int) $value[1]] = (int) $value[1];
            }
        }
        $block->setData('pagespeed_product_ids', array_values($ids));
        $labels = $block->toHtml();
        $position = strpos($html, $placeholder);

        return substr_replace($html, $labels, $position, strlen($placeholder));
    }

    // Verified subsets with unchanged outlines and metrics. Any other character uses the complete theme font.
    private function addFontSubsets(string $html): string
    {
        $end = stripos($html, '</head>');
        if ($end === false || str_contains($html, 'id="pagespeed-fonts"')) {
            return $html;
        }
        $text = 'U+20-7E,U+A0,U+A9,U+AB,U+AE,U+B0-B3,U+B7,U+BB-BD,U+C4,U+D6,U+D7,U+DC,U+DF-E2,U+E4,U+E7-EB,U+ED,'
            . 'U+F1,U+F3,U+F4,U+F6,U+FA,U+FC,U+2013,U+2014,U+2018-201A,U+201C-201E,U+2022,U+2026,U+20AC,U+2122';
        $icons = 'U+F002,U+F004,U+F005,U+F007,U+F00C,U+F00D,U+F015,U+F019,U+F053-F056,U+F05A,U+F060-F063,U+F067,'
            . 'U+F068,U+F071,U+F077,U+F078,U+F07A,U+F095,U+F0B0,U+F0C5,U+F0C9,U+F0D7-F0DA,U+F0E0,U+F0F3,'
            . 'U+F104-F107,U+F128,U+F129,U+F1C1';
        $faces = [
            ['PTSans', 400, 'pt-sans-regular-latin', 'swap', $text],
            ['PTSans', 700, 'pt-sans-bold-latin', 'swap', $text],
            ['Glober', 300, 'glober-light-latin', 'swap', str_replace('U+A0,', '', $text)],
            ['Glober', 400, 'glober-regular-latin', 'swap', str_replace('U+A0,', '', $text)],
            ['Glober', 600, 'glober-semibold-latin', 'swap', str_replace('U+A0,', '', $text)],
            ['Glober', 700, 'glober-bold-latin', 'swap', str_replace('U+A0,', '', $text)],
            ['FontAwesome', 400, 'fa4-common', 'block', $icons],
            ['Font Awesome 5 Free', 900, 'fa-solid-common', 'block', $icons . ',U+F309-F30C'],
        ];
        $css = '';
        foreach ($faces as [$family, $weight, $file, $display, $range]) {
            $url = '/media/pagespeed-fonts/' . $file . '-v1.woff2';
            if (!is_readable(BP . '/pub' . $url)) {
                return $html;
            }
            $css .= '@font-face{font-family:"' . $family . '";font-style:normal;font-weight:' . $weight
                . ';font-display:' . $display . ';src:url(' . $url . ') format("woff2");unicode-range:' . $range . '}';
        }
        // With critical CSS, mobile fonts start together with the complete stylesheet, after the main image.
        $media = str_contains($html, 'id="pagespeed-critical-sprint"') ? ' media="(min-width: 768px)"' : '';
        return substr_replace($html, '<style id="pagespeed-fonts"' . $media . '>' . $css . '</style>', $end, 0);
    }

    private function loadGlassboardFragmentsInertly(string $html): string
    {
        $pattern = <<<'REGEX'
~(<script\b[^>]*>)(.*?)(</script\s*>)~is
REGEX;
        $loadCall = <<<'REGEX'
~(\$\(\s*(["'])#configurator-main-softline(-2)?\2\s*\))\s*\.load\(~
REGEX;
        $helper = <<<'JAVASCRIPT'
function pagespeedLoadGlassboardFragment(target, address, complete) {
    var match = typeof address === 'string' && /^([^\s]+)\s+(.+)$/.exec(address.trim());
    var product = match && new URL(match[1], location.href);
    if (!product || product.origin !== location.origin ||
        !['/glas-whiteboard.html', '/glas-whiteboard-premium.html'].includes(product.pathname) ||
        typeof complete !== 'function') {
        return target.load(address, complete);
    }
    if (!target.length) {
        return target;
    }
    var success;
    target.constructor.ajax({url: product.href, type: 'GET', dataType: 'html'})
        .done(function (html, status, xhr) {
            success = [html, status, xhr];
            var template = document.createElement('template');
            template.innerHTML = html;
            var fragment = target.constructor(template.content);
            var content = fragment.find(match[2]);
            // Magento may move the form components out of the loaded section. They enable the cart button.
            var components = fragment.find('script[type="text/x-magento-init"]').filter(function () {
                return !content.find(this).length;
            }).map(function () {
                try {
                    return JSON.parse(this.textContent)['#product_addtocart_form'];
                } catch (error) {
                    return null;
                }
            }).get();
            content.find('script').filter(function () {
                return !this.type || this.type === 'module' || /\/(?:java|ecma)script/i.test(this.type);
            }).remove();
            target.html(content);
            require(['mage/apply/main'], function (mage) {
                target.find('#product_addtocart_form').each(function () {
                    var form = this;
                    components.forEach(function (component) {
                        Object.keys(component).forEach(function (name) {
                            mage.applyFor(form, component[name], name);
                        });
                    });
                });
            });
        })
        .always(function (xhr, status) {
            target.each(function () {
                complete.apply(this, success || [xhr.responseText, status, xhr]);
            });
        });
    return target;
}
JAVASCRIPT;
        $changed = [];
        $updated = preg_replace_callback($pattern, static function (array $script) use ($loadCall, $helper, &$changed): string {
            if (!preg_match('~/glas-whiteboard(?:-premium)?\.html\b~', $script[2])
                || preg_match_all($loadCall, $script[2], $calls) !== 1
            ) {
                return $script[0];
            }
            $body = preg_replace_callback(
                $loadCall,
                static fn (array $call): string => 'pagespeedLoadGlassboardFragment(' . $call[1] . ', ',
                $script[2]
            );
            if ($body === null) {
                return $script[0];
            }
            $changed[] = $calls[3][0];
            return $script[1] . $body . "\n" . $helper . "\n" . $script[3];
        }, $html);

        sort($changed);
        return $changed === ['', '-2'] && $updated !== null ? $updated : $html;
    }

    private function prioritizeHoldingSurfaceBanner(string $html): string
    {
        $pattern = '~<img\b[^>]*\ssrc=(["\x27])(?:https://(?:pagespeed|staging2)\.schallenkammer\.de)?'
            . '(/media/iopt/catalog/category/haftflaech[a-zA-Z0-9._%-]*\.webp)\1[^>]*>~i';
        if (preg_match_all($pattern, $html, $matches, PREG_OFFSET_CAPTURE) !== 1) {
            return $html;
        }
        [$tag, $offset] = $matches[0][0];
        $replacement = preg_replace(
            '~\s(?:loading|fetchpriority)\s*=\s*(?:"[^"]*"|\x27[^\x27]*\x27)~i',
            '',
            $tag
        ) ?? $tag;
        $attributes = ' fetchpriority="high" loading="eager"';
        if (!preg_match('~\s(?:width|height)\s*=~i', $replacement)) {
            $file = BP . '/pub' . $matches[2][0][0];
            if (is_file($file) && ($size = getimagesize($file)) !== false) {
                $attributes .= ' width="' . $size[0] . '" height="' . $size[1] . '"';
            }
        }
        return substr_replace($html, substr_replace($replacement, $attributes, 4, 0), $offset, strlen($tag));
    }

    private function omitUnusedProductMaps(string $page, bool $isSearch = false): string
    {
        if (stripos($page, 'altnative_text_value') === false) {
            return $page;
        }

        if ($isSearch) {
            // Search cards do not currently expose a product ID to the Altimage callback.
            // Keep the full maps when any input could resolve to that name.
            $inputTag = <<<'REGEX'
~<input\b(?:[^"'<>]++|"[^"]*"|'[^']*')*>~i
REGEX;
            $productName = <<<'REGEX'
~\sname\s*=\s*(?:"(?:product|[^"]*&[^"]*)"|'(?:product|[^']*&[^']*)'|(?:product|[^\s>]*&[^\s>]*)(?=[\s>]))~i
REGEX;
            if (preg_match_all($inputTag, $page, $inputs) === false
                || preg_match($productName, implode("\n", $inputs[0])) !== 0
            ) {
                return $page;
            }
        } elseif (preg_match(
            '~<(?!script\b)[a-z][^>]*\s(?:class\s*=\s*["\x27][^"\x27]*\bproduct-items\b'
                . '|name\s*=\s*(?:["\x27]product["\x27]|product(?=[\s/>])))~i',
            $page
        ) !== 0) {
            return $page;
        }

        $scriptsChanged = 0;
        $updated = preg_replace_callback('~<script\b[^>]*>.*?</script\s*>~is', static function (array $match)
            use (&$scriptsChanged): string {
                $script = $match[0];
                if (!str_contains($script, 'altnative_text_value')
                    || !str_contains($script, "$('.product-items li')")
                ) {
                    return $script;
                }
                $fields = [];
                $result = preg_replace_callback(
                    '~\bvar (name|sku|color|manufacturer) = \{[^\r\n]*\};~',
                    static function (array $assignment) use (&$fields): string {
                        $fields[] = $assignment[1];
                        return 'var ' . $assignment[1] . ' = [];';
                    },
                    $script
                );
                sort($fields);
                if ($result === null || $fields !== ['color', 'manufacturer', 'name', 'sku']) {
                    return $script;
                }
                $scriptsChanged++;
                return $result;
            }, $page);
        return $scriptsChanged === 1 && $updated !== null ? $updated : $page;
    }
}