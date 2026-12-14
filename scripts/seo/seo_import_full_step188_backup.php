<?php

declare(strict_types=1);
exit("GESAMTIMPORT NOCH GESPERRT - KEINE AENDERUNG\n");

$root = '/home/p-mj5p78/html/staging2/shop-staging';
if (realpath(getcwd()) !== $root) {
    exit("ABBRUCH: Falsche Installation\n");
}

$planFile = 'var/seo_backups/seo_import_plan_8180_en_v46_9.json';
$planHash = '57b0ba6edc6cf610cababee6a0a0054f0e2edd688b78eac0a13c74f09a1c13a8';

$backupFile = 'var/seo_backups/seo_meta_backup_20261123_142121.json';
$backupHash = '9ad2a8f10c67ec9fea43abebef3d3204dd11157476fd09ceedeea9d6668b6f18';

$manifestFile = 'var/seo_backups/seo_import_full_manifest.json';

if (!is_file($planFile) ||
    hash_file('sha256', $planFile) !== $planHash ||
    !is_file($backupFile) ||
    hash_file('sha256', $backupFile) !== $backupHash) {
    exit("ABBRUCH: Importplan oder Backup ungueltig\n");
}

if (file_exists($manifestFile)) {
    exit("ABBRUCH: Importprotokoll existiert bereits\n");
}

$plan = json_decode(
    file_get_contents($planFile),
    true, 512, JSON_THROW_ON_ERROR
);

if (($plan['database'] ?? '') !== 'mysql_uta6zy' ||
    ($plan['backup_sha256'] ?? '') !== $backupHash ||
    count($plan['operations'] ?? []) !== 8180) {
    exit("ABBRUCH: Importplan ungueltig\n");
}

$operations = $plan['operations'];
$seen = [];
$counts = [];

foreach ($operations as $r) {
    $key = $r['entity_id'].':'.$r['store_id'].':'.$r['attribute_id'];

    if (isset($seen[$key]) ||
        !in_array((int)$r['store_id'], [0, 2], true) ||
        !in_array((int)$r['attribute_id'], [84, 86], true) ||
        !is_string($r['value']) ||
        $r['value'] === '' ||
        strlen($r['value']) > 255) {
        exit("ABBRUCH: Ungueltige Importoperation\n");
    }

    $seen[$key] = true;
    $type = $r['store_id'].':'.$r['attribute_id'];
    $counts[$type] = ($counts[$type] ?? 0) + 1;
}

$expected = ['0:84'=>1927, '0:86'=>1927,
             '2:84'=>2163, '2:86'=>2163];

ksort($counts);
ksort($expected);

if (count($operations) !== 8180 || $counts !== $expected) {
    exit("ABBRUCH: Importverteilung falsch\n");
}

$env = include 'app/etc/env.php';
$d = $env['db']['connection']['default'];

if (($d['dbname'] ?? '') !== 'mysql_uta6zy') {
    exit("ABBRUCH: Falsche Datenbank\n");
}

$p = $env['db']['table_prefix'] ?? '';

if (!preg_match('/^[a-zA-Z0-9_]*$/', $p)) {
    exit("ABBRUCH: Tabellenpraefix\n");
}

$db = new PDO(
    'mysql:host='.$d['host'].';dbname='.$d['dbname'].';charset=utf8mb4',
    $d['username'], $d['password'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$db->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

$productTable = $p.'catalog_product_entity';
$table = $p.'catalog_product_entity_varchar';

$checkProduct = $db->prepare(
    "SELECT COUNT(*) FROM `$productTable`
     WHERE entity_id = 50399 AND sku = '11653GP'"
);

$checkProduct->execute();

if ((int)$checkProduct->fetchColumn() !== 1) {
    exit("ABBRUCH: Produkt nicht eindeutig\n");
}

$check = $db->prepare(
    "SELECT value_id FROM `$table`
     WHERE entity_id=? AND store_id=? AND attribute_id=?
     FOR UPDATE"
);

$insert = $db->prepare(
    "INSERT INTO `$table`
     (entity_id,store_id,attribute_id,value)
     VALUES (?,?,?,?)"
);

$apply = ($argv[1] ?? '') === '--apply-test';

if (count($argv) > 2 ||
    (isset($argv[1]) && !$apply)) {
    exit("ABBRUCH: Unbekannter Parameter\n");
}

echo "=== SEO TESTIMPORT STAGING2 ===\n";

$lock = fopen('var/seo_backups/seo_import_full.lock', 'c');

if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
    exit("ABBRUCH: Import bereits gesperrt\n");
}

$manifestCreated = false;
$committed = false;

try {
    if (file_exists($manifestFile)) {
        throw new RuntimeException("Importprotokoll existiert bereits");
    }

    $db->beginTransaction();

    foreach ($operations as $r) {
        $check->execute([
            $r['entity_id'],
            $r['store_id'],
            $r['attribute_id']
        ]);

        if ($check->fetch()) {
            throw new RuntimeException(
                "SEO-Wert bereits vorhanden: ".$r['store_id'].':'.$r['attribute_id']
            );
        }

        $check->closeCursor();
    }

    echo "Gepruefte neue Werte: 4\n";

    if (!$apply) {
        $db->rollBack();
        echo "DRY RUN BESTANDEN\n";
        echo "KEINE DATENBANKAENDERUNG\n";
        exit(0);
    }

    $inserted = [];

    foreach ($operations as $r) {
        $insert->execute([
            $r['entity_id'],
            $r['store_id'],
            $r['attribute_id'],
            $r['value']
        ]);

        $inserted[] = [
            'value_id' => (int)$db->lastInsertId(),
            'entity_id' => (int)$r['entity_id'],
            'store_id' => (int)$r['store_id'],
            'attribute_id' => (int)$r['attribute_id'],
            'value' => $r['value']
        ];
    }

    $manifest = [
        'database' => 'mysql_uta6zy',
        'backup_sha256' => $backupHash,
        'plan_sha256' => $planHash,
        'inserted' => $inserted
    ];

    $json = json_encode(
        $manifest,
        JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
    );

    $tmp = $manifestFile.'.tmp';

    $fh = fopen($tmp, 'x');

    if (!$fh) {
        throw new RuntimeException("Protokolldatei nicht anlegbar");
    }

    chmod($tmp, 0600);

    if (fwrite($fh, $json) !== strlen($json) ||
        !fflush($fh)) {
        fclose($fh);
        throw new RuntimeException("Protokoll nicht vollstaendig gespeichert");
    }

    fclose($fh);

    if (!rename($tmp, $manifestFile)) {
        throw new RuntimeException("Protokoll nicht aktivierbar");
    }

    $manifestCreated = true;

    $db->commit();
    $committed = true;

    echo "TESTIMPORT ERFOLGREICH: 4 WERTE\n";
    echo "Protokoll: $manifestFile\n";

} catch (Throwable $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }

    if (!$committed && $manifestCreated) {
        echo "ACHTUNG: Protokoll erhalten; Transaktionsstatus pruefen.\n";
    }

    exit("ABBRUCH: ".$e->getMessage()."\n");
}
