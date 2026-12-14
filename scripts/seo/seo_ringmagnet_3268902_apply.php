<?php
declare(strict_types=1);

$root='/home/p-mj5p78/html/staging2/shop-staging';
$csv='var/seo_backups/seo_ringmagnet_3268902.csv';
$backup='var/seo_backups/seo_ringmagnet_3268902_backup.csv';
$manifest='var/seo_backups/seo_ringmagnet_3268902_manifest.json';
$hash='5738c035d05d324641437e614d7dddf619ed19d1e438065ecc2adaadea31f422';

if(realpath(getcwd())!==$root)
    die("ABBRUCH: Verzeichnis\n");

$env=include 'app/etc/env.php';
$d=$env['db']['connection']['default'];

if(($d['dbname']??'')!=='mysql_uta6zy')
    die("ABBRUCH: Datenbank\n");

if(!is_file($csv) || !is_file($backup) ||
   hash_file('sha256',$csv)!==$hash ||
   hash_file('sha256',$backup)!==$hash)
    die("ABBRUCH: CSV-Pruefsumme\n");

if(file_exists($manifest))
    die("ABBRUCH: Importprotokoll existiert\n");

if($argc!==1)
    die("ABBRUCH: Nur Dry Run freigegeben\n");

$db=new PDO(
    'mysql:host='.$d['host'].
    ';dbname='.$d['dbname'].
    ';charset=utf8mb4',
    $d['username'],$d['password'],
    [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]
);

$h=fopen($csv,'r');
if(!$h || fgetcsv($h,0,';')!==
   ['SKU','Entity_ID','Value_ID','Store','Bisher','Vorschlag'])
    die("ABBRUCH: CSV-Format\n");

$rows=[];
while(($r=fgetcsv($h,0,';'))!==false) {
    if(count($r)!==6 || $r[0]!=='3268902' ||
       !in_array($r[3],['0','2'],true))
        die("ABBRUCH: CSV-Daten\n");

    $rows[(int)$r[3]]=$r;
}
fclose($h);

if(count($rows)!==2 || !isset($rows[0],$rows[2]))
    die("ABBRUCH: Datensatzanzahl\n");

$q=$db->prepare(
    "SELECT v.value,p.sku
     FROM catalog_product_entity_varchar v
     JOIN catalog_product_entity p
       ON p.entity_id=v.entity_id
     WHERE v.value_id=? AND v.entity_id=?
       AND v.store_id=? AND v.attribute_id=84"
);

foreach($rows as $r) {
    $q->execute([
        (int)$r[2],(int)$r[1],(int)$r[3]
    ]);

    $current=$q->fetch(PDO::FETCH_ASSOC);

    if(!$current ||
       $current['sku']!==$r[0] ||
       $current['value']!==$r[4])
        die("ABBRUCH: Abweichung Store ".$r[3]."\n");

    echo "Store ".$r[3].": OK\n";
}

echo "Datenbank: mysql_uta6zy\n";
echo "CSV-Pruefsumme: OK\n";
echo "Gepruefte Titel: 2\n";
echo "DRY RUN BESTANDEN\n";
echo "KEINE DATENBANKAENDERUNG\n";
