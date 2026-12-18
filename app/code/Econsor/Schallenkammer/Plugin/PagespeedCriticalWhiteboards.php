<?php
declare(strict_types=1);

namespace Econsor\Schallenkammer\Plugin;

use Magento\Framework\View\Result\Layout;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\App\Request\Http;

class PagespeedCriticalWhiteboards
{
    private const SEARCH_PRODUCT_IMAGE_PATTERN = '~<img\b[^>]*\sclass=(?:"[^"]*\bproduct-image-photo\b[^"]*"|\x27[^\x27]*\bproduct-image-photo\b[^\x27]*\x27)[^>]*>~i';
    private const SEARCH_WEBP = '/media/pagespeed-search-graviflex-cb53a3d6caccb35f.webp';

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
            $categoryFilter = $this->request->getParam('cat');
            $filteredSearch = in_array($route, [
                '/catalogsearch/result/index', '/en/catalogsearch/result/index',
            ], true) && (is_string($categoryFilter) || is_int($categoryFilter))
                && ctype_digit((string) $categoryFilter) && (int) $categoryFilter > 0;
            if (($filteredSearch || in_array($route, ['/catalogsearch/result', '/en/catalogsearch/result'], true))
                && $this->request->getFullActionName() === 'catalogsearch_result_index'
            ) {
                $page = (string) $response->getContent();
                $prioritize = true;
                $updated = preg_replace_callback(
                    self::SEARCH_PRODUCT_IMAGE_PATTERN,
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
                if ($updated !== null && $route === '/en/catalogsearch/result') {
                    $updated = $this->withSearchWebp($updated);
                }
                if ($updated !== null && $updated !== $page) {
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

    private function withSearchWebp(string $page): string
    {
        if (!is_readable(BP . '/pub' . self::SEARCH_WEBP)
            || preg_match(self::SEARCH_PRODUCT_IMAGE_PATTERN, $page, $match, PREG_OFFSET_CAPTURE) !== 1
        ) {
            return $page;
        }

        [$tag, $offset] = $match[0];
        if (preg_match('~\ssrcset\s*=~i', $tag)
            || !preg_match('~\ssrc=(["\x27])([^"\x27]+)\1~i', $tag, $src)
        ) {
            return $page;
        }

        $url = parse_url($src[2]);
        $path = $url['path'] ?? '';
        if (($url['host'] ?? 'pagespeed.schallenkammer.de') !== 'pagespeed.schallenkammer.de'
            || ($url['scheme'] ?? 'https') !== 'https'
            || isset($url['query']) || isset($url['fragment']) || isset($url['port']) || isset($url['user'])
            || !preg_match(
                '~^/media/catalog/product/(?:[a-zA-Z0-9_-]+/)+'
                . 'graviflex-magnetsystem-mit-gummimantel-beidseitig-haftend-39147xxgp_1\.png$~D',
                $path
            )
        ) {
            return $page;
        }

        $original = BP . '/pub' . $path;
        if (realpath($original) !== $original || !is_readable($original)
            || hash_file('sha256', $original) !== 'e89683d1f5b8479bfdb0ee49420f9e212ec2510e744affcafaff078d00ff188b'
        ) {
            return $page;
        }

        $preceding = substr($page, 0, $offset);
        $pictureOpen = strripos($preceding, '<picture');
        $pictureClose = strripos($preceding, '</picture>');
        if ($pictureOpen !== false && ($pictureClose === false || $pictureOpen > $pictureClose)) {
            return $page;
        }

        $picture = '<picture data-pagespeed-search-webp="1" style="display:contents">'
            . '<source type="image/webp" srcset="' . self::SEARCH_WEBP . '">' . $tag . '</picture>';

        return substr_replace($page, $picture, $offset, strlen($tag));
    }

}