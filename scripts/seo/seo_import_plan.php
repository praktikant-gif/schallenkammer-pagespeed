<?php
declare(strict_types=1);

$root = '/home/p-mj5p78/html/staging2/shop-staging';
if (realpath(getcwd()) !== $root) exit("ABBRUCH: Falsche Installation\n");

$backup = 'var/seo_backups/seo_meta_backup_20261123_142121.json';
$backupHash = '9ad2a8f10c67ec9fea43abebef3d3204dd11157476fd09ceedeea9d6668b6f18';

if (!is_file($backup) || hash_file('sha256', $backup) !== $backupHash)
    exit("ABBRUCH: Backup ungueltig\n");

$files = [
    'DE' => [
        'scripts/seo/seo_de_v46_12_2163_importvorschau.csv',
        'd024611625c98ca99cbfd0d9719eb01cfc4858037849e7c19741f0a63df31058',
        0, 'Meta Title geplant', 'Meta Description geplant'
    ],
    'EN' => [
        'scripts/seo/seo_en_v46_7_2163_importvorschau.csv',
        'eda89d38cea35e3038c07e5f44747495e4f5b0af02bb1aa7cb0c460d18db3d9d',
        2, 'Meta Title EN', 'Meta Description EN'
    ]
];

$env = include 'app/etc/env.php';
$d = $env['db']['connection']['default'];

if (($d['dbname'] ?? '') !== 'mysql_uta6zy')
    exit("ABBRUCH: Falsche Datenbank\n");

$p = $env['db']['table_prefix'] ?? '';
if (!preg_match('/^[a-zA-Z0-9_]*$/', $p))
    exit("ABBRUCH: Tabellenpraefix\n");

$db = new PDO(
    'mysql:host='.$d['host'].';dbname='.$d['dbname'].';charset=utf8mb4',
    $d['username'], $d['password'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$products = [];
foreach ($db->query("SELECT entity_id,sku FROM `{$p}catalog_product_entity`") as $r)
    $products[$r['sku']] = (string)$r['entity_id'];

$existing = [];
$sql = "SELECT entity_id,store_id,attribute_id
        FROM `{$p}catalog_product_entity_varchar`
        WHERE attribute_id IN (84,86)";

foreach ($db->query($sql) as $r) {
    $key = $r['entity_id'].':'.$r['store_id'].':'.$r['attribute_id'];
    $existing[$key] = true;
}

$operations = [];
$skusByLanguage = [];
$counts = [];

foreach ($files as $lang => [$path,$hash,$store,$title,$desc]) {
    if (!is_file($path) || hash_file('sha256',$path) !== $hash)
        exit("ABBRUCH: CSV $lang ungueltig\n");

    $f = fopen($path,'rb');
    $headers = fgetcsv($f,0,';','"','');
    $headers[0] = preg_replace('/^\xEF\xBB\xBF/','',$headers[0]);
    $cols = array_flip($headers);

    $required = array_merge(['SKU',$title,$desc],
        $lang === 'DE' ? ['Produkt-ID'] : []);

    foreach ($required as $column)
        if (!isset($cols[$column]))
            exit("ABBRUCH: Spalte fehlt: $column\n");

    $seen = [];
    $counts[$lang] = [84 => 0, 86 => 0];

    while (($r = fgetcsv($f,0,';','"','')) !== false) {
        if (count($r) !== count($headers))
            exit("ABBRUCH: CSV-Zeile ungueltig\n");

        $sku = $r[$cols['SKU']];

        if ($sku === '' || isset($seen[$sku]) || !isset($products[$sku]))
            exit("ABBRUCH: SKU ungueltig: $sku\n");

        $seen[$sku] = true;
        $id = $products[$sku];

        if ($lang === 'DE' && (string)$r[$cols['Produkt-ID']] !== $id)
            exit("ABBRUCH: Produkt-ID falsch: $sku\n");

        foreach ([84 => $title,86 => $desc] as $attr => $column) {
            $value = trim($r[$cols[$column]]);

            if ($value === '' || strlen($value) > 255 ||
                !preg_match('//u',$value))
                exit("ABBRUCH: SEO-Text ungueltig: $sku / $attr\n");

            $key = "$id:$store:$attr";

            if (isset($existing[$key])) continue;

            $operations[] = [
                'entity_id' => (int)$id,
                'sku' => $sku,
                'store_id' => $store,
                'attribute_id' => $attr,
                'value' => $value
            ];

            $counts[$lang][$attr]++;
        }
    }

    fclose($f);

    if (count($seen) !== 2163)
        exit("ABBRUCH: Produktanzahl $lang falsch\n");

    $skusByLanguage[$lang] = $seen;
}

if (array_diff_key($skusByLanguage['DE'],$skusByLanguage['EN']) ||
    array_diff_key($skusByLanguage['EN'],$skusByLanguage['DE']))
    exit("ABBRUCH: DE/EN-SKUs unterschiedlich\n");

if ($counts['DE'][84] !== 1927 || $counts['DE'][86] !== 1927 ||
    $counts['EN'][84] !== 2163 || $counts['EN'][86] !== 2163 ||
    count($operations) !== 8180)
    exit("ABBRUCH: Importmenge unerwartet\n");

$plan = [
    'database' => 'mysql_uta6zy',
    'backup_sha256' => $backupHash,
    'source_sha256' => [
        'DE' => $files['DE'][1],
        'EN' => $files['EN'][1]
    ],
    'operations' => $operations
];

$output = 'var/seo_backups/seo_import_plan_8180.json';

if (file_exists($output))
    exit("ABBRUCH: Importplan existiert bereits\n");

$json = json_encode($plan,JSON_UNESCAPED_UNICODE |
    JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);

if (file_put_contents($output,$json,LOCK_EX) === false)
    exit("ABBRUCH: Importplan konnte nicht gespeichert werden\n");

chmod($output,0600);

echo "=== SEO-IMPORTPLAN ERSTELLT ===\n";
echo "DE Titles: {$counts['DE'][84]}\n";
echo "DE Descriptions: {$counts['DE'][86]}\n";
echo "EN Titles: {$counts['EN'][84]}\n";
echo "EN Descriptions: {$counts['EN'][86]}\n";
echo "Gesamt: ".count($operations)."\n";
echo "Datei: $output\n";
echo "SHA256: ".hash_file('sha256',$output)."\n";
echo "KEINE DATENBANKAENDERUNG\n";
