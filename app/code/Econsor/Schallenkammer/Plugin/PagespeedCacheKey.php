<?php
declare(strict_types=1);

namespace Econsor\Schallenkammer\Plugin;

use Magento\Framework\App\FrontControllerInterface;
use Magento\Framework\App\PageCache\IdentifierInterface;
use Magento\Framework\App\Request\Http;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\Response\Http as HttpResponse;

/**
 * Full page cache key of the PageSpeed test shop.
 *
 * Campaign parameters only matter to the tracking scripts, which read them from the browser address. Without this
 * plugin every ad click is a different page for the built-in cache. Magento's Varnish configuration drops them too.
 */
class PagespeedCacheKey
{
    private const CAMPAIGN = '~^(?:gclid|gclsrc|gbraid|wbraid|dclid|gad_source|gad_campaignid|srsltid|fbclid|msclkid'
        . '|ttclid|twclid|li_fat_id|_gl|_ga|mc_cid|mc_eid|utm_[a-z_]+)(?:=|$)~i';

    private string $removed = '';

    public function __construct(private readonly Http $request)
    {
    }

    /** Runs before the built-in cache looks up the page. */
    public function beforeDispatch(FrontControllerInterface $subject, RequestInterface $request): void
    {
        if (BP !== '/home/p-btsd26/html/staging-2-kopie/shop-staging'
            || !$request instanceof Http
            || !($request->isGet() || $request->isHead())
        ) {
            return;
        }
        $query = (string) $request->getUri()->getQuery();
        if ($query === '') {
            return;
        }

        // jQuery adds a timestamp to the fragments that the glass board page loads from product pages.
        $fragment = $request->isXmlHttpRequest() && str_ends_with((string) $request->getUri()->getPath(), '.html');
        $kept = $campaign = [];
        foreach (explode('&', $query) as $pair) {
            if (preg_match(self::CAMPAIGN, $pair)) {
                $campaign[] = $pair;
            } elseif (!$fragment || !preg_match('~^_=[0-9]+$~', $pair)) {
                $kept[] = $pair;
            }
        }
        $clean = implode('&', $kept);
        if ($clean === $query) {
            return;
        }

        $this->removed = implode('&', $campaign);
        parse_str($query, $before);
        parse_str($clean, $after);
        foreach (array_keys(array_diff_key($before, $after)) as $name) {
            $request->getQuery()->offsetUnset($name);
            unset($_GET[$name]);
        }
        $request->getUri()->setQuery($clean === '' ? null : $clean);
        $address = explode('?', (string) $request->getRequestUri(), 2)[0] . ($clean === '' ? '' : '?' . $clean);
        $request->setRequestUri($address);
        $request->getServer()->set('REQUEST_URI', $address);
        $_SERVER['REQUEST_URI'] = $address;
    }

    /** Pages requested by scripts skip lazy loading and WebP. They must not replace the page of a visitor. */
    public function afterGetValue(IdentifierInterface $subject, string $result): string
    {
        return BP === '/home/p-btsd26/html/staging-2-kopie/shop-staging' && $this->request->isAjax()
            ? 'AJAX_' . $result
            : $result;
    }

    /** A redirect keeps the campaign parameters of the visitor. */
    public function beforeSendResponse(HttpResponse $subject): void
    {
        if ($this->removed === '' || !in_array($subject->getHttpResponseCode(), [301, 302, 303, 307, 308], true)) {
            return;
        }
        $header = $subject->getHeader('Location');
        $target = $header ? $header->getFieldValue() : '';
        $host = parse_url($target, PHP_URL_HOST);
        if ($target === '' || str_contains($target, $this->removed)
            || ($host && strtolower($host) !== strtolower((string) $this->request->getHttpHost()))
        ) {
            return;
        }
        [$address, $anchor] = array_pad(explode('#', $target, 2), 2, null);
        $address .= (str_contains($address, '?') ? '&' : '?') . $this->removed . ($anchor === null ? '' : '#' . $anchor);
        $subject->setHeader('Location', $address, true);
    }
}
