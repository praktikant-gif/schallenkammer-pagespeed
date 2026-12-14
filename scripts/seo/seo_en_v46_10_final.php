<?php
$root = '/home/p-mj5p78/html/staging2/shop-staging';
$src = 'scripts/seo/seo_en_v46_9_2163_importvorschau.csv';
$dst = 'scripts/seo/seo_en_v46_10_2163_importvorschau.csv';
$hash = '4ae5345daf3235e73d87f452c66cea58bc5fd812e2caf3de21d220e56fa3c7b7';

if (realpath(getcwd()) !== $root) die("STOP: Pfad\n");
$env = include 'app/etc/env.php';
if ($env['db']['connection']['default']['dbname'] !== 'mysql_uta6zy')
    die("STOP: Datenbank\n");
if (!is_file($src) || hash_file('sha256', $src) !== $hash)
    die("STOP: Quelle\n");
if (file_exists($dst)) die("STOP: Ziel existiert\n");

$f = fopen($src, 'rb');
$header = fgetcsv($f, 0, ';', '"', '');
$header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
$c = array_flip($header);

foreach (['SKU','Meta Title EN','Meta Description EN',
          'Description Zeichen EN'] as $key)
    if (!isset($c[$key])) die("STOP: Spalte $key\n");

$rows = []; $changes = []; $seen = [];

while (($r = fgetcsv($f, 0, ';', '"', '')) !== false) {
    if (count($r) !== count($header)) die("STOP: CSV\n");

    $sku = trim($r[$c['SKU']]);
    if ($sku === '' || isset($seen[$sku])) die("STOP: SKU\n");
    $seen[$sku] = true;

    $title = trim($r[$c['Meta Title EN']]);
    $old = trim($r[$c['Meta Description EN']]);
    if ($title === '' || $old === '') die("STOP: Text\n");

    $product = trim(explode('|', $title)[0]);
    $product = trim($product, " \t\n\r.,;:-");
    $new = $old;

    // Produktspezifische Einleitung statt allgemeiner Texte
    if (mb_strlen($product) >= 12 &&
        mb_strlen($product) <= 85 &&
        mb_stripos($old, $product) === false &&
        !preg_match('/[<>]/', $product)) {

        $sentences = preg_split('/(?<=[.!?])\s+/u', $old);
        foreach ($sentences as $sentence) {
            $candidate = $product . ': ' . trim($sentence);
            if (mb_strlen($candidate) <= 160 &&
                mb_strlen($sentence) >= 25) {
                $new = $candidate;
                break;
            }
        }
    }

    $r[$c['Meta Description EN']] = $new;
    $r[$c['Description Zeichen EN']] = mb_strlen($new);
    if ($new !== $old) $changes[] = [$sku, $old, $new];
    $rows[] = $r;
}
fclose($f);

if (count($rows) !== 2163) die("STOP: Produktanzahl\n");

$out = fopen($dst, 'xb');
if (!$out) die("STOP: Ausgabedatei\n");
fputcsv($out, $header, ';', '"', '');
foreach ($rows as $r) fputcsv($out, $r, ';', '"', '');
fclose($out);

$unique = [];
foreach ($rows as $r)
    $unique[$r[$c['Meta Description EN']]] = true;

echo "=== SEO EN V46.10 ===\n";
echo "Produkte: ".count($rows)."\n";
echo "Geaendert: ".count($changes)."\n";
echo "Einzigartige Beschreibungen: ".count($unique)."\n";
echo "SHA256: ".hash_file('sha256', $dst)."\n";

foreach (array_slice($changes, 0, 8) as $x)
    echo "\n".$x[0]."\nALT: ".$x[1]."\nNEU: ".$x[2]."\n";

echo "\nNUR CSV ERSTELLT - KEINE DATENBANKAENDERUNG\n";
