<?php
declare(strict_types=1);

namespace Magento\Framework\View\Result {
    class Layout {}
}

namespace Magento\Framework\App {
    interface ResponseInterface {}
}

namespace Magento\Framework\App\Request {
    class Http
    {
        public function __construct(private string $route, private string $action, private string $host) {}
        public function getRequestUri(): string { return $this->route; }
        public function getParam(string $key): mixed
        {
            parse_str((string) parse_url($this->route, PHP_URL_QUERY), $params);
            return $params[$key] ?? null;
        }
        public function getFullActionName(): string { return $this->action; }
        public function getServer(string $key): string { return $this->host; }
    }
}

namespace Econsor\Schallenkammer\Plugin {
    function is_readable(string $path): bool {
        return str_starts_with($path, BP . '/pub/media/');
    }
    function realpath(string $path): string|false {
        return str_starts_with($path, BP . '/pub/media/catalog/product/') ? $path : false;
    }
    function hash_file(string $algorithm, string $path): string|false {
        return $algorithm === 'sha256' && str_contains($path, '/verified/')
            ? 'e89683d1f5b8479bfdb0ee49420f9e212ec2510e744affcafaff078d00ff188b' : false;
    }
}

namespace {
    use Econsor\Schallenkammer\Plugin\PagespeedCriticalWhiteboards;
    use Magento\Framework\App\Request\Http;
    use Magento\Framework\App\ResponseInterface;
    use Magento\Framework\View\Result\Layout;

    class Response implements ResponseInterface
    {
        public function __construct(private string $markup) {}
        public function getContent(): string { return $this->markup; }
        public function setContent(string $markup): void { $this->markup = $markup; }
    }

    define('BP', '/home/p-btsd26/html/staging-2-kopie/shop-staging');
    require $argv[1];

    function fixture(string $route, string $markup, string $action = 'catalog_category_view',
        string $host = 'pagespeed.schallenkammer.de'): string
    {
        $plugin = new PagespeedCriticalWhiteboards(new Http($route, $action, $host));
        $response = new Response($markup);
        $layout = new Layout();
        if ($plugin->afterRenderResult($layout, $layout, $response) !== $layout) {
            throw new RuntimeException('Unexpected layout result');
        }
        return $response->getContent();
    }

    function check(bool $valid, string $message): void
    {
        if (!$valid) {
            throw new RuntimeException($message);
        }
    }

    $logo = '<img class="logo" loading="lazy" src="/logo.svg">';
    $first = '<img class="product-image-photo" loading="lazy" src="/first.jpg">';
    $second = "<img loading='lazy' src='/second.jpg' class='product-image-photo preview'>";
    $third = '<img class="product-image-photo" loading="lazy" src="/third.jpg">';
    $page = $logo . $first . $second . $third;
    $expected = $logo . str_replace(['<img ', 'lazy'], ['<img fetchpriority="high" ', 'eager'], $first)
        . str_replace('lazy', 'eager', $second) . $third;
    foreach (['/catalogsearch/result/?q=Magnet', '/en/catalogsearch/result/?q=Magnet'] as $path) {
        check(fixture($path, $page, 'catalogsearch_result_index') === $expected, 'wrong search markup');
        check(fixture($path, $expected, 'catalogsearch_result_index') === $expected, 'must be idempotent');
    }
    $alreadyPrioritized = str_replace('<img ', '<img fetchpriority="low" ', $first);
    $output = fixture('/catalogsearch/result/?q=Magnet', $logo . $alreadyPrioritized . $second, 'catalogsearch_result_index');
    check(!str_contains($output, 'fetchpriority="high"') && str_contains($output, 'fetchpriority="low"'),
        'existing priority preserved without adding a second high priority');
    check(fixture('/catalogsearch/result/', $page) === $page, 'wrong action');
    check(fixture('/magnetfolien/', $page, 'catalogsearch_result_index') === $page, 'wrong path');
    check(fixture('/catalogsearch/result/', $page, 'catalogsearch_result_index', 'other.invalid') === $page, 'wrong host');
    check(fixture('/catalogsearch/result/?q=NoMatches', $logo, 'catalogsearch_result_index') === $logo, 'empty result');
    $expectedFiltered = $logo . '<img fetchpriority="high" class="product-image-photo" loading="eager" src="/first.jpg">'
        . $second . $third;
    foreach (['/catalogsearch/result/index/?cat=3&q=Magnet', '/en/catalogsearch/result/index/?cat=3&q=Magnet'] as $path) {
        check(fixture($path, $page, 'catalogsearch_result_index') === $expectedFiltered, 'wrong filtered search markup');
        check(fixture($path, $expectedFiltered, 'catalogsearch_result_index') === $expectedFiltered, 'filtered idempotency');
    }
    foreach (['?q=Magnet', '?cat=0', '?cat[]=3', '?cat=bad'] as $query) {
        check(fixture('/catalogsearch/result/index/'.$query, $page, 'catalogsearch_result_index') === $page,
            'unexpected path activation');
    }
    $png = '/media/catalog/product/cache/verified/g/r/graviflex-magnetsystem-mit-gummimantel-beidseitig-haftend-39147xxgp_1.png';
    $tag = '<img class="product-image-photo" src="' . $png . '" loading="lazy" alt="Keep this">';
    $input = '<a href="/en/example.html">' . $tag . '</a>' . $second;
    $output = fixture('/en/catalogsearch/result/?q=Magnet', $input, 'catalogsearch_result_index');
    check(substr_count($output, 'data-pagespeed-search-webp="1"') === 1, 'eligible image must be wrapped once');
    check(str_contains($output, 'src="' . $png . '" loading="eager" alt="Keep this"'), 'original fallback and alt');
    check(fixture('/en/catalogsearch/result/?q=Magnet', $output, 'catalogsearch_result_index') === $output, 'idempotency');
    foreach ([
        ['/catalogsearch/result/?q=Magnet', $input],
        ['/en/catalogsearch/result/index/?cat=3&q=Magnet', $input],
        ['/en/catalogsearch/result/?q=Magnet', $first . $input],
        ['/en/catalogsearch/result/?q=Magnet', str_replace('/verified/', '/updated/', $input)],
        ['/en/catalogsearch/result/?q=Magnet', str_replace($png, 'https://other.invalid' . $png, $input)],
        ['/en/catalogsearch/result/?q=Magnet', str_replace($tag, '<picture>' . $tag . '</picture>', $input)],
        ['/en/catalogsearch/result/?q=Magnet', str_replace(' loading=', ' srcset="/other.png" loading=', $input)],
    ] as [$path, $unchanged]) {
        check(!str_contains(fixture($path, $unchanged, 'catalogsearch_result_index'), 'data-pagespeed-search-webp'),
            'guarded path or image must not be wrapped');
    }
    echo "Search image fixtures passed\n";
}
