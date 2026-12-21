<?php
declare(strict_types=1);

final class GalleryImage
{
    private array $data = [];
    public function __construct(public readonly string $file) {}
    public function setData(string $key, string $value): void { $this->data[$key] = $value; }
    public function getData(string $key): ?string { return $this->data[$key] ?? null; }
}

final class FixtureGallery
{
    public int $builds = 0;
    public function __construct(private array $images, private string $main) {}
    public function getProduct(): self { return $this; }
    public function getMediaGalleryImages(): self { return $this; }
    public function getGalleryImages(): self
    {
        ++$this->builds;
        foreach ($this->images as $image) {
            $image->setData('medium_image_url', '/original/' . $image->file);
        }
        return $this;
    }
    public function getItems(): array { return $this->images; }
    public function getFirstItem(): GalleryImage { return reset($this->images); }
    public function isMainImage(GalleryImage $image): bool { return $image->file === $this->main; }
    public function getData(string $key): self { return $this; }
    public function getDefaultPlaceholderUrl(string $type): string { return '/placeholder.png'; }
    public function getImageAttribute(string $id, string $name): int { return 600; }
    public function getGalleryImagesJson(): string
    {
        return json_encode(array_values(array_map(
            fn (GalleryImage $image) => ['img' => '/alternate/' . $image->file, 'isMain' => $this->isMainImage($image)],
            $this->getGalleryImages()->getItems()
        )), JSON_THROW_ON_ERROR);
    }
    public function getMagnifier(): string { return '{}'; }
    public function getGalleryOptions(): self { return $this; }
    public function getOptionsJson(): string { return '{}'; }
    public function getFSOptionsJson(): string { return '{}'; }
    public function getBreakpoints(): string { return '{}'; }
    public function escapeHtmlAttr(int $num): string { return (string)$num; }
}

function render(string $file, array $files, string $main): array
{
    $block = new FixtureGallery(array_map(fn ($name) => new GalleryImage($name), $files), $main);
    $escaper = $block;
    ob_start();
    require $file;
    return [ob_get_clean(), $block->builds];
}
foreach ([[['a.jpg','b.jpg'],'b.jpg'],[['a.jpg','b.jpg'],'missing'],[['a.jpg'],'a.jpg'],[[],'']] as [$files, $main]) {
    [$original,$before] = render($argv[1], $files, $main);
    [$candidate,$after] = render($argv[2], $files, $main);
    if (str_replace("<!-- pagespeed-gallery-single-pass -->\n",'',$candidate) !== $original || $before < 2 || $after !== 1) {
        throw new RuntimeException('Unexpected placeholder, gallery configuration, or build count');
    }
}
echo "Identical placeholders and gallery JSON, with a single gallery URL-preparation pass\n";
