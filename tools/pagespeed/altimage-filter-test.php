<?php
declare(strict_types=1);

namespace Magento\Framework\View\Element\Template {
    class Context {
        public function __construct(public object $layout) {}
    }
}
namespace Magento\Framework\View\Element {
    class Template {
        protected object $_request;
        protected object $helperData;
        protected object $page;
        protected object $_productCollectionFactory;
        protected object $layerResolver;

        public function __construct(private Template\Context $context) {}

        public function getLayout(): object { return $this->context->layout; }
    }
}
namespace Magecomp\Altimage\Helper { class Data {} }
namespace Magento\Cms\Model { class Page {} }
namespace Magento\Catalog\Model\Layer { class Resolver {} }
namespace Magento\Framework\App\Request {
    class Http {
        public function __construct(private string $host, private string $action, private mixed $category) {}
        public function getServer(string $key): string { return $this->host; }
        public function getFullActionName(): string { return $this->action; }
        public function getParam(string $key): mixed { return $this->category; }
        public function getRequestUri(): string { return '/catalogsearch/result/index/?cat=3&q=Magnet'; }
    }
}
namespace Magento\Catalog\Model\ResourceModel\Product {
    class CollectionFactory {
        public function create(): object {
            return new class {
                public ?array $ids = null;
                public function addAttributeToSelect(string $attribute): void {
                    if ($attribute !== 'name') {
                        throw new \RuntimeException('Expected original name attribute');
                    }
                }
                public function addIdFilter(array $ids): void { $this->ids = $ids; }
            };
        }
    }
}
namespace Magento\Catalog\Block\Product {
    class ListProduct {
        public function __construct(private string $template, private bool $loaded, private array $ids) {}
        public function getTemplate(): string { return $this->template; }
        public function getLoadedProductCollection(): object {
            return new class($this->loaded, $this->ids) {
                public function __construct(private bool $loaded, private array $ids) {}
                public function isLoaded(): bool { return $this->loaded; }
                public function getItems(): array {
                    return array_map(static fn ($id) => new class($id) {
                        public function __construct(private int $id) {}
                        public function getId(): int { return $this->id; }
                    }, $this->ids);
                }
            };
        }
    }
}
namespace Magento\CatalogWidget\Block\Product { class ProductsList {} }

namespace {
    use Magecomp\Altimage\Block\Load\Js;
    use Magento\Catalog\Block\Product\ListProduct;
    use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
    use Magento\Framework\App\Request\Http;
    use Magento\Framework\View\Element\Template\Context;

    define('BP', '/home/p-btsd26/html/staging-2-kopie/shop-staging');
    require $argv[1];

    $template = 'Magento_Catalog::product/list.phtml';
    $request = new Http('pagespeed.schallenkammer.de', 'catalogsearch_result_index', '3');
    $list = new ListProduct($template, true, [101, 203]);
    $empty = new ListProduct($template, true, []);
    $cases = [
        [$request, $list, [], [101, 203]],
        [$request, $empty, [], [0]],
        [$request, new ListProduct($template, false, [101]), [], null],
        [$request, new ListProduct('Example::other.phtml', true, [101]), [], null],
        [$request, $list, [new ListProduct($template, true, [901])], null],
        [$request, $list, [new \Magento\CatalogWidget\Block\Product\ProductsList()], null],
        [new Http('other.invalid', 'catalogsearch_result_index', '3'), $list, [], null],
        [new Http('pagespeed.schallenkammer.de', 'catalogsearch_result_index', ['3']), $list, [], null],
        [new Http('pagespeed.schallenkammer.de', 'catalog_category_view', '3'), $list, [], null],
    ];
    foreach ($cases as [$input, $search, $extra, $expected]) {
        $layout = new class($search, $extra) {
            public function __construct(private ListProduct $search, private array $extra) {}
            public function getBlock(string $name): object|false {
                return $name === 'search_result_list' ? $this->search : false;
            }
            public function getAllBlocks(): array {
                return [$this->search, ...$this->extra];
            }
        };
        $block = new Js(new Context($layout), new \Magecomp\Altimage\Helper\Data(), new \Magento\Cms\Model\Page(),
            $input, new CollectionFactory(), new \Magento\Catalog\Model\Layer\Resolver());
        if ($block->getProductCollection()->ids !== $expected) {
            throw new \RuntimeException('Unexpected Altimage collection scope');
        }
    }
    echo "Altimage matched search, empty list, independent widgets and route guards validated\n";
}
