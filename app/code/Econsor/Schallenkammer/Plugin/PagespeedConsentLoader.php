<?php
declare(strict_types=1);

namespace Econsor\Schallenkammer\Plugin;

use Magento\Framework\App\Request\Http;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\View\Helper\SecureHtmlRenderer;
use Magento\Framework\View\Result\Layout;

class PagespeedConsentLoader
{
    private const ROUTES = [
        '',
        '/magnetfolien',
        '/ampeln.html',
        '/catalogsearch/result',
        '/magnete-fuer-lean-management',
    ];

    private const BOOTSTRAP = <<<'JS'
(function () {
    var placeholder = document.currentScript.previousElementSibling;
    var original = placeholder.content.firstElementChild;
    var started = false;

    function start() {
        if (started) return;
        started = true;
        window.removeEventListener('pointerdown', start, true);
        window.removeEventListener('keydown', start, true);
        var script = document.createElement('script');
        for (var index = 0; index < original.attributes.length; index++) {
            var attribute = original.attributes[index];
            script.setAttribute(attribute.name, attribute.value);
        }
        if (original.nonce) script.nonce = original.nonce;
        placeholder.replaceWith(script);
    }

    function afterParse() {
        if (!started && 'requestIdleCallback' in window) {
            window.requestIdleCallback(start, {timeout: 600});
        } else if (!started) {
            window.setTimeout(start, 0);
        }
    }

    window.addEventListener('pointerdown', start, true);
    window.addEventListener('keydown', start, true);
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', afterParse, {once: true});
    } else {
        afterParse();
    }
}());
JS;

    public function __construct(
        private Http $request,
        private SecureHtmlRenderer $renderer
    ) {
    }

    public function afterRenderResult(
        Layout $subject,
        Layout $result,
        ResponseInterface $response
    ): Layout {
        if (BP !== '/home/p-btsd26/html/staging-2-kopie/shop-staging'
            || strtolower((string) $this->request->getServer('HTTP_HOST')) !== 'pagespeed.schallenkammer.de'
            || !in_array(rtrim($this->request->getPathInfo(), '/'), self::ROUTES, true)
            || !method_exists($response, 'getContent')
            || !method_exists($response, 'setContent')
        ) {
            return $result;
        }

        $html = (string) $response->getContent();
        if (preg_match('~googletagmanager\\.com|google-analytics\\.com|analytics\\.google\\.com|gtag\\s*\\(~i', $html)) {
            return $result;
        }

        $pattern = '~<script\b(?=[^>]*\ssrc\s*=\s*(["\x27])https://cdn-cookieyes\.com/client_data/'
            . '[a-z0-9]+/script\.js\1)(?![^>]*\s(?:async|defer)(?=[\s=>]))[^>]*>\s*</script>~i';
        if (preg_match_all($pattern, $html, $matches, PREG_OFFSET_CAPTURE) !== 1) {
            return $result;
        }

        [$script, $offset] = $matches[0][0];
        $otherScripts = substr_replace($html, '', $offset, strlen($script));
        $external = '~<script\b[^>]*\ssrc\s*=\s*["\x27](?:https?:)?//'
            . '(?!(?:pagespeed|staging2)\.schallenkammer\.de/)~i';
        if (preg_match($external, $otherScripts)) {
            return $result;
        }

        $loader = $this->renderer->renderTag(
            'script',
            ['id' => 'pagespeed-cookieyes-loader'],
            self::BOOTSTRAP,
            false
        );
        $response->setContent(substr_replace(
            $html,
            '<template id="pagespeed-cookieyes">' . $script . '</template>' . $loader,
            $offset,
            strlen($script)
        ));

        return $result;
    }
}
