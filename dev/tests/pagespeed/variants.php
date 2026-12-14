<?php
// Run from the repository root with PHP 8.2, optionally passing a baseline template.
function __($value) { return $value; }

$escaper = new class {
    public function escapeHtml($value) { return htmlspecialchars($value); }
    public function escapeUrl($value) { return htmlspecialchars($value); }
};
$block = new class {
    public int $loads = 0;
    public int $count = 0;
    public function isRelevantProduct() { return true; }
    public function getAssociatedProducts() {
        for ($i = 1; $i <= $this->count; ++$i) {
            yield new class($i) {
                public function __construct(private int $id) {}
                public function getId() { return $this->id; }
                public function getName() { return 'Variant '.$this->id; }
                public function getSku() { return 'SKU'.$this->id; }
                public function getResource() { return $this; }
                public function getAttribute($code) { return $this; }
                public function getStoreLabel() { return 'Label'; }
                public function getAttributeText($code) { return 'Blue'; }
                public function getData($code) { return $code === 'delivery_time' ? 'Days '.$this->id : ''; }
            };
        }
    }
    public function getProductData($id) {
        ++$this->loads;
        foreach ($this->getAssociatedProducts() as $item) {
            if ($item->getId() === $id) { return $item; }
        }
    }
    public function getCurrentProduct() { return null; }
    public function getConfigurableAttributes() { return ['color']; }
    public function getProductThumbnail($product) { return '/thumb.jpg'; }
};
$_GET['auswahl'] = 'sku2';
foreach ([0, 1, 24, 100] as $count) {
    $block->count = $count;
    $block->loads = 0;
    ob_start();
    include ($argv[1] ?? 'app/design/frontend/econsor/schallenkammer/Magento_Catalog/templates/product/view/alternativeProducts.phtml');
    $html = ob_get_clean();
    printf("%d variants, %d getProductData calls\n", $count, $block->loads);
    if (substr_count($html, 'Label: Days ') !== $count ||
        substr_count($html, 'Label: Blue') !== $count ||
        str_contains($html, 'active" id="sku-SKU2"') !== ($count >= 2) ||
        (!isset($argv[1]) && ($block->loads || substr_count($html, 'loading="lazy"') !== $count))) {
        throw new RuntimeException('Unexpected variant output');
    }
}
