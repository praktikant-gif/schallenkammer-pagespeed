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
    die("ABBRUCH: Backup-Pruefsumme\n");

$mode=$argv[1]??'check';
if(!in_array($mode,['check','--apply','--rollback'],true) ||
   $argc>2)
    die("ABBRUCH: Argumente\n");

if($mode!=='--rollback' && file_exists($manifest))
    die("ABBRUCH: Importprotokoll existiert\n");

if($mode==='--rollback') {
    if(!is_file($manifest))
        die("ABBRUCH: Kein Importprotokoll\n");

    $m=json_decode(file_get_contents($manifest),true);
    if(!is_array($m) ||
       ($m['database']??'')!=='mysql_uta6zy' ||
       ($m['csv_sha256']??'')!==$hash ||
       ($m['count']??0)!==2 ||
       ($m['status']??'')!=='committed')
        die("ABBRUCH: Importprotokoll ungueltig\n");
}

$lock=fopen('var/seo_backups/seo_import.lock','c');
if(!$lock || !flock($lock,LOCK_EX|LOCK_NB))
    die("ABBRUCH: SEO-Importsperre\n");

$db=new PDO(
    'mysql:host='.$d['host'].';dbname='.$d['dbname'].';charset=utf8mb4',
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
       !in_array($r[3],['0','2'],true) ||
       isset($rows[$r[3]]))
        die("ABBRUCH: CSV-Daten\n");
    $rows[$r[3]]=$r;
}
fclose($h);

if(count($rows)!==2 || !isset($rows[0],$rows[2]))
    die("ABBRUCH: Anzahl\n");

try {
    $db->beginTransaction();

    $q=$db->prepare(
        "SELECT v.value,p.sku
         FROM catalog_product_entity_varchar v
         JOIN catalog_product_entity p
         ON p.entity_id=v.entity_id
         WHERE v.value_id=? AND v.entity_id=?
         AND v.store_id=? AND v.attribute_id=84
         FOR UPDATE"
    );

    foreach($rows as $r) {
        $q->execute([(int)$r[2],(int)$r[1],(int)$r[3]]);
        $current=$q->fetch(PDO::FETCH_ASSOC);
        $expected=$mode==='--rollback'?$r[5]:$r[4];

        if(!$current || $current['sku']!==$r[0] ||
           $current['value']!==$expected)
            throw new RuntimeException("Abweichung Store ".$r[3]);
    }

    echo "Datenbankabgleich bestanden: 2\n";

    if($mode==='check') {
        $db->rollBack();
        echo "DRY RUN BESTANDEN\n";
        echo "KEINE DATENBANKAENDERUNG\n";
        exit(0);
    }

    $u=$db->prepare(
        "UPDATE catalog_product_entity_varchar SET value=?
         WHERE value_id=? AND entity_id=? AND store_id=?
         AND attribute_id=84 AND value=?"
    );

    foreach($rows as $r) {
        $old=$mode==='--rollback'?$r[5]:$r[4];
        $new=$mode==='--rollback'?$r[4]:$r[5];

        $u->execute([
            $new,(int)$r[2],(int)$r[1],(int)$r[3],$old
        ]);

        if($u->rowCount()!==1)
            throw new RuntimeException("Update fehlgeschlagen");
    }

    if($mode==='--apply') {
        $m=[
            'database'=>'mysql_uta6zy',
            'csv_sha256'=>$hash,
            'count'=>2,
            'status'=>'pending'
        ];

        $json=json_encode($m,JSON_THROW_ON_ERROR);
        $fh=fopen($manifest,'x');
        if(!$fh) throw new RuntimeException("Manifest fehlt");

        if(fwrite($fh,$json)!==strlen($json) || !fflush($fh)) {
            fclose($fh);
            throw new RuntimeException("Manifest unvollstaendig");
        }
        fclose($fh);
    }

    $db->commit();

    if($mode==='--apply') {
        $m['status']='committed';
        $json=json_encode($m,JSON_THROW_ON_ERROR);
        $tmp=$manifest.'.tmp';

        if(file_put_contents($tmp,$json,LOCK_EX)!==strlen($json) ||
           !rename($tmp,$manifest))
            throw new RuntimeException(
                "DB-Commit erfolgt: Manifeststatus pruefen"
            );
    }

    echo $mode==='--apply'
        ? "IMPORT ERFOLGREICH: 2\n"
        : "ROLLBACK ERFOLGREICH: 2\n";

} catch(Throwable $ex) {
    if($db->inTransaction()) $db->rollBack();
    fwrite(STDERR,"ABBRUCH: ".$ex->getMessage()."\n");
    exit(1);
}
