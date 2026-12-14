<?php
declare(strict_types=1);

$root='/home/p-mj5p78/html/staging2/shop-staging';
$csv='var/seo_backups/seo_ringmagnet_v1_backup.csv';
$manifest='var/seo_backups/seo_ringmagnet_apply_manifest.json';
$hash='29af14a7ebb52d96ca64f907fa884ddc3d491b59f35d7de1b5922d64d8bc99b5';

if(realpath(getcwd())!==$root) die("ABBRUCH: Verzeichnis\n");

$env=include 'app/etc/env.php';
$d=$env['db']['connection']['default'];

if(($d['dbname']??'')!=='mysql_uta6zy')
    die("ABBRUCH: Datenbank\n");

if(!is_file($csv)||hash_file('sha256',$csv)!==$hash)
    die("ABBRUCH: Backup-Pruefsumme\n");

if(!is_file($manifest))
    die("ABBRUCH: Import noch nicht erfolgt\n");

$m=json_decode(file_get_contents($manifest),true);

if(!is_array($m) ||
   ($m['database']??'')!=='mysql_uta6zy' ||
   ($m['csv_sha256']??'')!==$hash ||
   ($m['count']??0)!==116 ||
   ($m['status']??'')!=='committed')
    die("ABBRUCH: Importprotokoll ungueltig\n");

if(count($argv)!==1)
    die("ABBRUCH: Nur Dry Run freigegeben\n");

$db=new PDO(
    'mysql:host='.$d['host'].';dbname='.$d['dbname'].';charset=utf8mb4',
    $d['username'],$d['password'],
    [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]
);

$h=fopen($csv,'r');
fgetcsv($h,0,';');

$q=$db->prepare(
    "SELECT value FROM catalog_product_entity_varchar
     WHERE value_id=? AND entity_id=? AND store_id=?
     AND attribute_id=84"
);

$n=0;

while(($r=fgetcsv($h,0,';'))!==false) {
    $q->execute([
        (int)$r[2],
        (int)$r[1],
        (int)$r[3]
    ]);

    if($q->fetchColumn()!==$r[5])
        die("ABBRUCH: Abweichung bei SKU ".$r[0]."\n");

    $n++;
}

fclose($h);

if($n!==116)
    die("ABBRUCH: Anzahl $n\n");

echo "Gepruefte Korrekturen: $n\n";
echo "RINGMAGNET ROLLBACK DRY RUN BESTANDEN\n";
echo "KEINE DATENBANKAENDERUNG\n";
