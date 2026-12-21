<?php
final class CountryFieldFixture
{
    public int $calls = 0;
    public function __construct(private array $options, private string $current) {}
    public function getFieldOptions(): array { return $this->options; }
    public function getFieldValue(): string { ++$this->calls; return $this->current; }
    public function getValidationRules(): array { return ['"required": true']; }
    public function getValidationDescriptions(): array { return ['data-msg-required' => 'Select a country']; }
    public function getFieldId(): string { return 'country'; }
    public function getFieldName(): string { return 'country_code'; }
    public function getFieldLabel(): string { return 'Country'; }
    public function getIsLabelHidden(): bool { return false; }
    public function getIsRequired(): bool { return true; }
    public function getAutocomplete(): string { return 'country'; }
    public function getFieldClass(): string { return 'input-select'; }
    public function getFieldStyle(): string { return ''; }
    public function getCustomAttributes(): string { return ''; }
    public function applyTranslation(string $label): string { return $label; }
}
function render(string $file, array $options, string $value): array {
    $block = new CountryFieldFixture($options, $value);
    ob_start();
    require $file;
    return [ob_get_clean(), $block->calls];
}
$options = array_map(static fn (int $id) => ['value' => (string)$id, 'label' => 'Land ' . $id], range(1,249));
foreach ([[$options,'88'],[$options,''],[$options,'99'],[[],'']] as [$list,$value]) {
    [$original,$before] = render($argv[1], $list, $value);
    [$candidate,$after] = render($argv[2], $list, $value);
    if (str_replace("    <!-- pagespeed-country-selection -->\n", "", $candidate) !== $original || $before !== count($list) || $after !== (int)!empty($list)) {
        throw new RuntimeException('Unexpected country field rendering or lookup count');
    }
}
echo "Identical HTML, 249 selection reads reduced to 1, empty select unchanged\n";
