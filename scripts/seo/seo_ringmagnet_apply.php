<?php
declare(strict_types=1);

$root='/home/p-mj5p78/html/staging2/shop-staging';
$csv='var/seo_backups/seo_ringmagnet_v1.csv';
$backup='var/seo_backups/seo_ringmagnet_v1_backup.csv';
$expected='29af14a7ebb52d96ca64f907fa884ddc3d491b59f35d7de1b5922d64d8bc99b5';
$manifest='var/seo_backups/seo_ringmagnet_apply_manifest.json';

if(realpath(getcwd())!==$root) die("ABBRUCH: Verzeichnis\n");

$env=include 'app/etc/env.php';
$d=$env['db']['connection']['default'];

if(($d['dbname']??'')!=='mysql_uta6zy') die("ABBRUCH: Datenbank\n");

if(!is_file($csv) || !is_file($backup) ||
hash_file('sha256',$csv)!==$expected ||
hash_file('sha256',$backup)!==$expected)
    die("ABBRUCH: CSV-Pruefsumme\n");

if(file_exists($manifest)) die("ABBRUCH: Importprotokoll existiert\n");

if(count($argv)!==1) die("ABBRUCH: Nur Dry Run freigegeben\n");

$db=new PDO(
    'mysql:host='.$d['host'].';dbname='.$d['dbname'].';charset=utf8mb4',
    $d['username'],$d['password'],
    [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]
);

$h=fopen($csv,'r');
$header=fgetcsv($h,0,';');

if($header!==['SKU','Entity_ID','Value_ID','Store','Bisher','Vorschlag'])
    die("ABBRUCH: CSV-Format\n");

$rows=[];
while(($r=fgetcsv($h,0,';'))!==false) {
    if(count($r)!==6) die("ABBRUCH: CSV-Zeile\n");
    $rows[]=$r;
}
fclose($h);

if(count($rows)!==116) die("ABBRUCH: Anzahl\n");

$q=$db->prepare(
    "SELECT value FROM catalog_product_entity_varchar
     WHERE value_id=? AND entity_id=? AND store_id=?
     AND attribute_id=84"
);

foreach($rows as $r) {
    $q->execute([(int)$r[2],(int)$r[1],(int)$r[3]]);
    $current=$q->fetchColumn();

    if($current!==$r[4])
        die("ABBRUCH: Abweichung bei SKU ".$r[0]."\n");
}

echo "Datenbank: mysql_uta6zy\n";
echo "CSV-Pruefsumme: OK\n";
echo "Gepruefte Titel: 116\n";
echo "RINGMAGNET DRY RUN BESTANDEN\n";
echo "KEINE DATENBANKAENDERUNG\n";
