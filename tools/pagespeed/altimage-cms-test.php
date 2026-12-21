<?php
declare(strict_types=1);

require $argv[1];

$type = new ReflectionClass(Econsor\Schallenkammer\Plugin\PagespeedCriticalWhiteboards::class);
$plugin = $type->newInstanceWithoutConstructor();
$method = $type->getMethod('omitUnusedCmsProductMaps');
$alt = <<<'HTML'
<input type="hidden" id="altnative_text_value" value="Image">
<script>
var name = {"123":"Magnet"};
var sku = {"123":"SKU"};
var altId = "altnative_text_value";
var color = {"123":"red"};
var manufacturer = {"123":"Name"};
$('.product-items li').each(function () {});
</script>
HTML;
$expected = preg_replace('/\{"123":"[^"]+"\}/', '[]', $alt);
$pages = [
    [$alt, $expected],
    ['<ul class="items product-items grid"></ul>' . $alt, '<ul class="items product-items grid"></ul>' . $alt],
    ["<input type='hidden' name='product' value='123'>" . $alt, "<input type='hidden' name='product' value='123'>" . $alt],
    [$alt . $alt, $alt . $alt],
    [str_replace('var color', 'var extra', $alt), str_replace('var color', 'var extra', $alt)],
];
foreach ($pages as $index => [$input, $output]) {
    if ($method->invoke($plugin, $input) !== $output) {
        throw new RuntimeException('Unexpected fixture result ' . $index);
    }
}
echo "Five Altimage fixtures passed\n";
