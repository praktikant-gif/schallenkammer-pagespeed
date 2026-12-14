<?php
declare(strict_types=1);

require __DIR__ . '/../../app/bootstrap.php';

if (
    PHP_SAPI !== 'cli' ||
    ($argv[1] ?? '') !== '--execute-en-v46-7-rollback'
) {
    exit("GESCHUETZT: Kein Rollback ausgefuehrt.\n");
}

$csv = __DIR__ . '/seo_en_v46_7_2163_importvorschau.csv';
$backup = __DIR__ . '/seo_en_v46_7_backup_before_import.json';

$csvHash = 'eda89d38cea35e3038c07e5f44747495e4f5b0af02bb1aa7cb0c460d18db3d9d';
$backupHash = '8fb500ff8718363ee24f68f2526267b990f2a48d6021c90535f8a8818595b43f';

$db = null;
$inTransaction = false;

try {
    if (
        realpath(BP) !==
        '/home/p-mj5p78/html/staging2/shop-staging'
    ) {
        throw new RuntimeException('Falsche Magento-Installation.');
    }

    if (
        !is_file($csv) ||
        !is_file($backup) ||
        hash_file('sha256', $csv) !== $csvHash ||
        hash_file('sha256', $backup) !== $backupHash
    ) {
        throw new RuntimeException('CSV oder Backup ungueltig.');
    }

    $snapshot = json_decode(
        file_get_contents($backup),
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    $products = $snapshot['products'] ?? [];

    if (
        ($snapshot['store_id'] ?? null) !== 2 ||
        ($snapshot['attribute_ids']['meta_title'] ?? null) !== 84 ||
        ($snapshot['attribute_ids']['meta_description'] ?? null) !== 86 ||
        ($snapshot['source_sha256'] ?? null) !== $csvHash ||
        count($products) !== 2163 ||
        !empty($snapshot['existing_english_eav_rows'])
    ) {
        throw new RuntimeException('Backup-Daten ungueltig.');
    }

    $f = fopen($csv, 'rb');
    if (!$f) throw new RuntimeException('CSV nicht lesbar.');

    $header = fgetcsv($f, 0, ';', '"', '');
    $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
    $c = array_flip($header);

    foreach (['SKU', 'Meta Title EN', 'Meta Description EN'] as $key) {
        if (!isset($c[$key])) {
            throw new RuntimeException("CSV-Spalte fehlt: $key");
        }
    }

    $expected = [];
    $seen = [];

    while (($row = fgetcsv($f, 0, ';', '"', '')) !== false) {
        if (count($row) !== count($header)) {
            throw new RuntimeException('CSV-Spaltenzahl ungueltig.');
        }

        $sku = $row[$c['SKU']];

        if (!array_key_exists($sku, $products) || isset($seen[$sku])) {
            throw new RuntimeException("SKU ungueltig: $sku");
        }

        $seen[$sku] = true;
        $id = (int)$products[$sku];

        $expected["$id:84"] = trim($row[$c['Meta Title EN']]);
        $expected["$id:86"] = trim($row[$c['Meta Description EN']]);
    }

    fclose($f);

    if (count($seen) !== 2163 || count($expected) !== 4326) {
        throw new RuntimeException('Anzahl der SEO-Werte ungueltig.');
    }

    $bootstrap = \Magento\Framework\App\Bootstrap::create(BP, $_SERVER);
    $om = $bootstrap->getObjectManager();

    $resource = $om->get(
        \Magento\Framework\App\ResourceConnection::class
    );

    $db = $resource->getConnection();

    if ($db->fetchOne('SELECT DATABASE()') !== 'mysql_uta6zy') {
        throw new RuntimeException('Falsche Datenbank.');
    }

    $productTable = $resource->getTableName(
        'catalog_product_entity'
    );

    $valueTable = $resource->getTableName(
        'catalog_product_entity_varchar'
    );

    $db->beginTransaction();
    $inTransaction = true;

    $ids = array_map('intval', array_values($products));
    $verified = [];
    $matched = 0;

    foreach (array_chunk($ids, 300) as $chunk) {
        $productRows = $db->fetchAll(
            $db->select()
                ->from($productTable, ['entity_id', 'sku'])
                ->where('entity_id IN (?)', $chunk)
        );

        foreach ($productRows as $product) {
            $sku = (string)$product['sku'];

            if (
                !array_key_exists($sku, $products) ||
                (int)$products[$sku] !== (int)$product['entity_id']
            ) {
                throw new RuntimeException('Produktzuordnung geaendert.');
            }
            $matched++;
        }

        if (count($productRows) !== count($chunk)) {
            throw new RuntimeException('Produktanzahl ungueltig.');
        }

        $rows = $db->fetchAll(
            $db->select()
                ->from(
                    $valueTable,
                    ['entity_id', 'attribute_id', 'value']
                )
                ->where('entity_id IN (?)', $chunk)
                ->where('store_id = ?', 2)
                ->where('attribute_id IN (?)', [84, 86])
                ->forUpdate(true)
        );

        foreach ($rows as $row) {
            $key = $row['entity_id'] . ':' . $row['attribute_id'];

            if (
                !array_key_exists($key, $expected) ||
                $row['value'] !== $expected[$key] ||
                isset($verified[$key])
            ) {
                throw new RuntimeException("Wertabweichung: $key");
            }

            $verified[$key] = true;
        }
    }

    if ($matched !== 2163 || count($verified) !== 4326) {
        throw new RuntimeException(
            'Nicht alle Importwerte eindeutig bestaetigt.'
        );
    }

    $deleted = 0;

    foreach (array_chunk($ids, 300) as $chunk) {
        $deleted += $db->delete($valueTable, [
            'entity_id IN (?)' => $chunk,
            'store_id = ?' => 2,
            'attribute_id IN (?)' => [84, 86]
        ]);
    }

    if ($deleted !== 4326) {
        throw new RuntimeException('Anzahl geloeschter Werte falsch.');
    }

    $db->commit();
    $inTransaction = false;

    echo "ROLLBACK ERFOLGREICH\n";
    echo "Entfernte englische Werte: $deleted\n";
    echo "Store-ID: 2\n";
    echo "Deutsch und Admin nicht veraendert.\n";

} catch (Throwable $e) {
    if ($inTransaction && $db !== null) {
        $db->rollBack();
    }

    echo "ABBRUCH: " . $e->getMessage() . "\n";
    exit(1);
}