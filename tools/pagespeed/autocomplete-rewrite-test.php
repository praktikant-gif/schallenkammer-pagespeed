<?php
declare(strict_types=1);

namespace Magento\Framework\App\Helper { class AbstractHelper {} }
namespace Magento\Framework { class Registry {} }
namespace Magento\Catalog\Api { interface ProductRepositoryInterface {} }
namespace Magento\ConfigurableProduct\Model\Product\Type { class Configurable {} }
namespace Magento\Catalog\Model\ResourceModel\Product {
    class CollectionFactory {
        public function __construct(private array $items) {}
        public function create(): object {
            return new class($this->items) {
                public function __construct(private array $items) {}
                public function addAttributeToFilter(string $attribute, string $value): void {
                    if ($attribute !== 'type_id' || $value !== 'configurable') {
                        throw new \RuntimeException('Unexpected collection filter');
                    }
                }
                public function getItems(): array { return $this->items; }
            };
        }
    }
}
namespace Magento\CatalogUrlRewrite\Model\Storage {
    class DbStorage {
        public array $queries = [];
        public function findAllByData(array $query): array {
            $this->queries[] = $query;
            $pairs = [1 => ['first.html'], 2 => ['candidate-a.html', 'candidate-b.html'], 7 => ['other-store.html']];
            $rows = [];
            foreach ($query['entity_id'] as $id) {
                foreach ($pairs[$id] ?? [] as $path) {
                    $rows[] = new class($id, $path) {
                        public function __construct(private int $id, private string $path) {}
                        public function getEntityId(): int { return $this->id; }
                        public function getRequestPath(): string { return $this->path; }
                    };
                }
            }
            return $rows;
        }
    }
}
namespace {
    use Econsor\Schallenkammer\Helper\ProductHelper;
    use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
    use Magento\CatalogUrlRewrite\Model\Storage\DbStorage;
    use Magento\ConfigurableProduct\Model\Product\Type\Configurable;

    require $argv[1];

    final class Product {
        public int $primed = 0;
        public function __construct(
            private int $id,
            private string $native,
            private string|false|null $path = null,
            private int $category = 0,
            private bool $scopedUrl = false,
            private int $store = 1,
        ) {}
        public function getId(): int { return $this->id; }
        public function getEntityId(): int { return $this->id; }
        public function getStoreId(): int { return $this->store; }
        public function hasUrlDataObject(): bool { return $this->scopedUrl; }
        public function getCategoryId(): int { return $this->category; }
        public function getRequestPath(): string|false|null { return $this->path; }
        public function setRequestPath(string $value): void { $this->primed++; $this->path = $value; }
        public function getProductUrl(): string {
            return 'https://pagespeed.schallenkammer.de/' . ($this->path ?: $this->native);
        }
    }

    $products = [
        1 => new Product(1,'first.html'),
        2 => new Product(2,'native-ambiguous.html'),
        3 => new Product(3,'missing-rewrite'),
        4 => new Product(4,'unused.html','cached.html'),
        5 => new Product(5,'category/path.html',null,42),
        6 => new Product(6,'scoped.html',null,0,true),
        7 => new Product(7,'other-store.html',null,0,false,2),
        8 => new Product(8,'known-missing',false),
    ];
    $expected = array_map(fn (Product $product) => $product->getProductUrl(), $products);
    $storage = new DbStorage();
    $repo = new class implements \Magento\Catalog\Api\ProductRepositoryInterface {};
    $helper = new ProductHelper($repo, new \Magento\Framework\Registry(), new CollectionFactory($products), new Configurable(), $storage);
    $actual = json_decode($helper->getAllParentProducts(), true, 512, JSON_THROW_ON_ERROR);
    if ($expected !== $actual || array_column($products,'primed') !== [1,0,0,0,0,0,1,0]) {
        throw new RuntimeException('Canonical paths or fallback URLs changed');
    }
    if ($storage->queries !== [
        ['entity_type'=>'product','entity_id'=>[1,2,3],'store_id'=>1,'redirect_type'=>0,'metadata'=>['category_id'=>'']],
        ['entity_type'=>'product','entity_id'=>[7],'store_id'=>2,'redirect_type'=>0,'metadata'=>['category_id'=>'']],
    ]) {
        throw new RuntimeException('Unexpected store or URL rewrite filters');
    }
    echo "Autocomplete canonical and fallback URL fixtures passed\n";
}
