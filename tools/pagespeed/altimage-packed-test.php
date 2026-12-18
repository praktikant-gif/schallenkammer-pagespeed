<?php
declare(strict_types=1);

define('BP', '/home/p-btsd26/html/staging-2-kopie/shop-staging');

final class MetaProduct
{
    public function __construct(private int $id) {}
    public function getEntityId(): int { return $this->id; }
    public function getName(): string { return '<heavy> Mágnet ' . $this->id; }
    public function getSku(): string { return 'sku-' . $this->id; }
}

final class FixtureBlock
{
    public function __construct(private string $uri, private string $host, private string $action, private mixed $cat) {}
    public function getViewModel(): self { return $this; }
    public function getRequest(): self { return $this; }
    public function getServer(string $key): string { return $this->host; }
    public function getFullActionName(): string { return $this->action; }
    public function getRequestUri(): string { return $this->uri; }
    public function getParam(string $name): mixed { return $this->cat; }
    public function getProductCollection(): array { return [new MetaProduct(1), new MetaProduct(37)]; }

    public function __call(string $name, array $arguments): string|bool|null
    {
        return match ($name) {
            'productName', 'productSku' => true,
            'getCurrentCategory' => null,
            'getAltText' => 'fallback',
            'productTextValue' => '{product_name} {product_sku}',
            'cmsTextValue' => '',
            default => false,
        };
    }
}

function render(string $file, string $route, string $host = 'pagespeed.schallenkammer.de',
    string $action = 'catalogsearch_result_index', mixed $cat = null): string
{
    $block = new FixtureBlock($route, $host, $action, $cat);
    ob_start();
    require $file;
    return (string) ob_get_clean();
}

function check(bool $valid, string $message): void
{
    if (!$valid) {
        throw new RuntimeException($message);
    }
}

[$script, $candidate, $original] = $argv;
foreach (['/catalogsearch/result/?q=Magnet', '/en/catalogsearch/result/?q=Magnet'] as $path) {
    $old = render($original, $path);
    $new = render($candidate, $path);
    check(preg_match('/var productAltData = ([^;]+);/', $new, $packed) === 1, 'Expected packed map');
    foreach (['name','sku','color','manufacturer'] as $index => $column) {
        check(preg_match('/var ' . $column . ' = ([^;]+);/', $old, $legacy) === 1, 'Expected legacy map');
        $tuples = json_decode($packed[1], true, flags: JSON_THROW_ON_ERROR);
        check(array_map(static fn(array $entry): mixed => $entry[$index], $tuples)
            === json_decode($legacy[1], true, flags: JSON_THROW_ON_ERROR), 'Column values changed');
    }
    check(!str_contains($packed[1], '<heavy>'), 'Raw markup in script data');
}
foreach ([
    ['/catalogsearch/result/index/?cat=3&q=Magnet','pagespeed.schallenkammer.de','catalogsearch_result_index',3],
    ['/catalogsearch/result/?cat=3&q=Magnet','pagespeed.schallenkammer.de','catalogsearch_result_index',3],
    ['/catalogsearch/result/?q=Magnet','other.invalid','catalogsearch_result_index',null],
    ['/magnetfolien/','pagespeed.schallenkammer.de','catalog_category_view',null],
    ['/ampeln.html','pagespeed.schallenkammer.de','catalog_product_view',null],
] as $input) {
    check(render($candidate, ...$input) === render($original, ...$input), 'HTML changed outside guarded routes');
}
echo "Packed metadata columns and unchanged route fixtures passed\n";
