<?php
declare(strict_types=1);

$root = '/home/p-mj5p78/html/staging2/shop-staging';
if (realpath(getcwd()) !== $root) {
    exit("ABBRUCH: Falsche Installation\n");
}

$backupFile = 'var/seo_backups/seo_meta_backup_20261123_142121.json';
$backupHash = '9ad2a8f10c67ec9fea43abebef3d3204dd11157476fd09ceedeea9d6668b6f18';
$manifestFile = 'var/seo_backups/seo_import_full_manifest.json';

if (!is_file($backupFile) ||
    hash_file('sha256', $backupFile) !== $backupHash) {
    exit("ABBRUCH: Sicherheitsbackup ungueltig\n");
}

$env = include 'app/etc/env.php';
$d = $env['db']['connection']['default'];

if (($d['dbname'] ?? '') !== 'mysql_uta6zy') {
    exit("ABBRUCH: Falsche Datenbank\n");
}

$prefix = $env['db']['table_prefix'] ?? '';
if (!preg_match('/^[a-zA-Z0-9_]*$/', $prefix)) {
    exit("ABBRUCH: Tabellenpraefix\n");
}

$apply = ($argv[1] ?? '') === '--apply';
if (count($argv) > 2 ||
    (isset($argv[1]) && !$apply)) {
    exit("ABBRUCH: Unbekannter Parameter\n");
}

echo "=== SEO ROLLBACK STAGING2 ===\n";

$lock = fopen('var/seo_backups/seo_import.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
    exit("ABBRUCH: SEO-Import bereits aktiv\n");
}


if (!is_file($manifestFile)) {
    echo "Noch kein Importprotokoll vorhanden.\n";
    echo "ROLLBACK BEREIT - KEINE AENDERUNG\n";
    exit(0);
}

$backup = json_decode(
    file_get_contents($backupFile), true, 512, JSON_THROW_ON_ERROR
);

$manifest = json_decode(
    file_get_contents($manifestFile), true, 512, JSON_THROW_ON_ERROR
);

if (($backup['database'] ?? '') !== 'mysql_uta6zy' ||
    ($manifest['database'] ?? '') !== 'mysql_uta6zy' ||
    ($manifest['backup_sha256'] ?? '') !== $backupHash ||
    !isset($manifest['inserted']) ||
    !is_array($manifest['inserted'])) {
    exit("ABBRUCH: Protokoll oder Backup ungueltig\n");
}

if (($manifest["plan_sha256"] ?? "") !== "57b0ba6edc6cf610cababee6a0a0054f0e2edd688b78eac0a13c74f09a1c13a8") exit("ABBRUCH: Importplan-Pruefsumme\n");

$protected = [];
foreach ($backup['rows'] as $r) {
    $protected[(int)$r['value_id']] = true;
}

$ids = [];
foreach ($manifest['inserted'] as $r) {
    foreach (['value_id','entity_id','store_id','attribute_id','value'] as $field) {
        if (!array_key_exists($field, $r)) {
            exit("ABBRUCH: Importprotokoll unvollstaendig\n");
        }
    }

    $id = (int)$r['value_id'];

    if ($id <= 0 || isset($ids[$id]) || isset($protected[$id]) ||
        !in_array((int)$r['store_id'], [0,2], true) ||
        !in_array((int)$r['attribute_id'], [84,86], true)) {
        exit("ABBRUCH: Ungueltiger oder geschuetzter Datensatz\n");
    }

    $ids[$id] = true;
}

$db = new PDO(
    'mysql:host='.$d['host'].';dbname='.$d['dbname'].';charset=utf8mb4',
    $d['username'], $d['password'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$table = $prefix.'catalog_product_entity_varchar';

$select = $db->prepare(
    "SELECT entity_id,store_id,attribute_id,value
     FROM `$table` WHERE value_id=? FOR UPDATE"
);

$delete = $db->prepare(
    "DELETE FROM `$table`
     WHERE value_id=? AND entity_id=? AND store_id=?
       AND attribute_id=? AND value=?"
);

try {
    $db->beginTransaction();

    foreach ($manifest['inserted'] as $r) {
        $select->execute([(int)$r['value_id']]);
        $actual = $select->fetch(PDO::FETCH_ASSOC);
        $select->closeCursor();

        if (!$actual ||
            (int)$actual['entity_id'] !== (int)$r['entity_id'] ||
            (int)$actual['store_id'] !== (int)$r['store_id'] ||
            (int)$actual['attribute_id'] !== (int)$r['attribute_id'] ||
            $actual['value'] !== $r['value']) {
            throw new RuntimeException(
                "Datensatz fehlt oder wurde veraendert: ".$r['value_id']
            );
        }
    }

    echo "Gepruefte Import-Datensaetze: ".count($ids)."\n";

    if (!$apply) {
        $db->rollBack();
        echo "ROLLBACK-TEST BESTANDEN\n";
        echo "READ ONLY - NICHTS GEAENDERT\n";
        exit(0);
    }

    foreach ($manifest['inserted'] as $r) {
        $delete->execute([
            (int)$r['value_id'],
            (int)$r['entity_id'],
            (int)$r['store_id'],
            (int)$r['attribute_id'],
            $r['value']
        ]);

        if ($delete->rowCount() !== 1) {
            throw new RuntimeException("Loeschen fehlgeschlagen");
        }
    }

    $db->commit();
    echo "ROLLBACK DURCHGEFUEHRT: ".count($ids)."\n";
    echo "Importprotokoll bitte archivieren, nicht erneut ausfuehren.\n";

} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    exit("ABBRUCH: ".$e->getMessage()."\n");
}
