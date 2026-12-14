<?php
declare(strict_types=1);

$root='/home/p-mj5p78/html/staging2/shop-staging';
$csv='var/seo_backups/seo_ringmagnet_v1.csv';
$backup='var/seo_backups/seo_ringmagnet_v1_backup.csv';
$manifest='var/seo_backups/seo_ringmagnet_apply_manifest.json';
$hash='29af14a7ebb52d96ca64f907fa884ddc3d491b59f35d7de1b5922d64d8bc99b5';

if(realpath(getcwd())!==$root) die("ABBRUCH: Verzeichnis\n");

$env=include 'app/etc/env.php';
$d=$env['db']['connection']['default'];

if(($d['dbname']??'')!=='mysql_uta6zy')
    die("ABBRUCH: Falsche Datenbank\n");

if(!is_file($csv)||!is_file($backup)||
   hash_file('sha256',$csv)!==$hash||
   hash_file('sha256',$backup)!==$hash)
    die("ABBRUCH: CSV-Pruefsumme\n");

if(file_exists($manifest))
    die("ABBRUCH: Importprotokoll existiert\n");

$apply=($argc===2 && $argv[1]==='--apply');
if(!$apply && $argc!==1)
    die("ABBRUCH: Ungueltige Argumente\n");

$lock=fopen('var/seo_backups/seo_import.lock','c');
if(!$lock || !flock($lock,LOCK_EX|LOCK_NB))
    die("ABBRUCH: SEO-Importsperre\n");

$db=new PDO(
    'mysql:host='.$d['host'].';dbname='.$d['dbname'].';charset=utf8mb4',
    $d['username'],$d['password'],
    [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]
);

$h=fopen($csv,'r');
if(fgetcsv($h,0,';')!==['SKU','Entity_ID','Value_ID','Store','Bisher','Vorschlag'])
    die("ABBRUCH: CSV-Kopfzeile\n");

$rows=[];
$ids=[];
while(($r=fgetcsv($h,0,';'))!==false) {
    if(count($r)!==6 || !in_array($r[3],['0','2'],true) ||
       isset($ids[$r[2]]) || $r[4]===$r[5])
        die("ABBRUCH: CSV-Daten\n");
    $ids[$r[2]]=true;
    $rows[]=$r;
}
fclose($h);

if(count($rows)!==116) die("ABBRUCH: Anzahl\n");

try {
    $db->beginTransaction();

    $q=$db->prepare(
        "SELECT v.value,p.sku
         FROM catalog_product_entity_varchar v
         JOIN catalog_product_entity p ON p.entity_id=v.entity_id
         WHERE v.value_id=? AND v.entity_id=?
         AND v.store_id=? AND v.attribute_id=84
         FOR UPDATE"
    );

    foreach($rows as $r) {
        $q->execute([(int)$r[2],(int)$r[1],(int)$r[3]]);
        $current=$q->fetch(PDO::FETCH_ASSOC);
        if(!$current || $current['value']!==$r[4] ||
           $current['sku']!==$r[0])
            throw new RuntimeException("Abweichung SKU ".$r[0]);
    }

    echo "Datenbankabgleich bestanden: 116\n";

    if(!$apply) {
        $db->rollBack();
        echo "RINGMAGNET DRY RUN BESTANDEN\n";
        echo "KEINE DATENBANKAENDERUNG\n";
        exit(0);
    }

    $u=$db->prepare(
        "UPDATE catalog_product_entity_varchar SET value=?
         WHERE value_id=? AND entity_id=? AND store_id=?
         AND attribute_id=84 AND value=?"
    );

    foreach($rows as $r) {
        $u->execute([
            $r[5],(int)$r[2],(int)$r[1],(int)$r[3],$r[4]
        ]);
        if($u->rowCount()!==1)
            throw new RuntimeException("Update fehlgeschlagen: ".$r[0]);
    }

    $m=[
        'database'=>'mysql_uta6zy',
        'csv_sha256'=>$hash,
        'count'=>116,
        'status'=>'pending'
    ];

    $fh=fopen($manifest,'x');
    if(!$fh) throw new RuntimeException("Manifest nicht erstellbar");
    $json=json_encode($m,JSON_THROW_ON_ERROR);
    if(fwrite($fh,$json)!==strlen($json) || !fflush($fh)) {
        fclose($fh);
        throw new RuntimeException("Manifest unvollstaendig");
    }
    fclose($fh);

    $db->commit();

    $m['status']='committed';
    $json=json_encode($m,JSON_THROW_ON_ERROR);
    $tmp=$manifest.'.tmp';
    if(file_put_contents($tmp,$json,LOCK_EX)!==strlen($json) ||
       !rename($tmp,$manifest))
        throw new RuntimeException("Commit erfolgt, Manifeststatus pruefen");

    echo "RINGMAGNET-IMPORT ERFOLGREICH: 116\n";

} catch(Throwable $ex) {
    if($db->inTransaction()) $db->rollBack();
    fwrite(STDERR,"ABBRUCH: ".$ex->getMessage()."\n");
    exit(1);
}
