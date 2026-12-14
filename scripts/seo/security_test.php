<?php

$expectedPath = '/home/p-mj5p78/html/staging2/shop-staging';
$expectedDb   = 'mysql_uta6zy';

$currentPath = realpath(__DIR__ . '/../..');

$env = include $currentPath . '/app/etc/env.php';
$currentDb = $env['db']['connection']['default']['dbname'] ?? '';

echo "SEO SECURITY TEST\n";
echo "-----------------\n";
echo "Pfad erkannt:      {$currentPath}\n";
echo "Datenbank erkannt: {$currentDb}\n\n";

if ($currentPath !== $expectedPath) {
    die("ABBRUCH: Falscher Magento-Pfad.\n");
}

if ($currentDb !== $expectedDb) {
    die("ABBRUCH: Falsche Datenbank.\n");
}

echo "OK: Staging2 eindeutig erkannt.\n";
echo "Keine Änderungen durchgeführt.\n";

