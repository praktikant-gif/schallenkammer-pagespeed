<?php
declare(strict_types=1);

$root='/home/p-mj5p78/html/staging2/shop-staging';
$csv='var/seo_backups/seo_mm_korrektur_v3.csv';
$hash='20ea5a64ca90937237f52cd5f41c5b49d6ac321eb1cdbe0381c04e24a722a937';
$manifest='var/seo_backups/seo_mm_apply_manifest.json';

$env=include 'app/etc/env.php';
$d=$env['db']['connection']['default'];

if(realpath(getcwd())!==$root ||
   ($d['dbname']??'')!=='mysql_uta6zy' ||
   hash_file('sha256',$csv)!==$hash)
    exit("ABBRUCH: Sicherheitspruefung\n");

if(file_exists($manifest))
    exit("ABBRUCH: Korrekturprotokoll existiert\n");

echo "=== SEO MM-KORREKTUR STAGING2 ===\n";
echo "CSV-Pruefsumme: OK\n";
echo "Datenbank: mysql_uta6zy\n";
echo "SICHERHEITSPRUEFUNG BESTANDEN\n";
echo "KEINE DATENBANKAENDERUNG\n";

$apply=($argv[1]??'')==='--apply';
if(count($argv)>2 || (isset($argv[1])&&!$apply))
    exit("ABBRUCH: Parameter\n");

$lock=fopen('var/seo_backups/seo_import.lock','c');
if(!$lock || !flock($lock,LOCK_EX|LOCK_NB))
    exit("ABBRUCH: SEO-Sperre aktiv\n");

$h=fopen($csv,'r');
if(!$h) exit("ABBRUCH: CSV nicht lesbar\n");

$header=fgetcsv($h,0,';');
if($header!==['SKU','Entity_ID','Value_ID','Store','Bisher','Vorschlag'])
    exit("ABBRUCH: CSV-Spalten\n");

$rows=[];
while(($r=fgetcsv($h,0,';'))!==false){
    if(count($r)!==6 || !ctype_digit($r[1]) ||
       !ctype_digit($r[2]) || !in_array($r[3],['0','2'],true) ||
       (int)$r[1]<1 || (int)$r[2]<1 ||
       $r[4]===$r[5] || strlen($r[5])>255 ||
       isset($rows[$r[2]]))
        exit("ABBRUCH: CSV-Datensatz\n");
    $rows[$r[2]]=$r;
}
fclose($h);

if(count($rows)!==3169)
    exit("ABBRUCH: Anzahl stimmt nicht\n");

echo "CSV-Datensaetze geprueft: ".count($rows)."\n";

$prefix=$env['db']['table_prefix']??'';
if(!preg_match('/^[a-zA-Z0-9_]*$/',$prefix))
    exit("ABBRUCH: Tabellenpraefix\n");

$db=new PDO(
    'mysql:host='.$d['host'].';dbname='.$d['dbname'].';charset=utf8mb4',
    $d['username'],$d['password'],
    [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]
);

if($db->query('SELECT DATABASE()')->fetchColumn()!=='mysql_uta6zy' ||
   $db->query('SELECT CURRENT_USER()')->fetchColumn()!=='dbu_uta6zy@%')
    exit("ABBRUCH: Datenbankverbindung\n");

$table=$prefix.'catalog_product_entity_varchar';

$select=$db->prepare(
    "SELECT value FROM `$table`
     WHERE value_id=? AND entity_id=? AND store_id=?
     AND attribute_id=84 FOR UPDATE"
);

$db->beginTransaction();

try {
    foreach($rows as $r) {
        $select->execute([(int)$r[2],(int)$r[1],(int)$r[3]]);
        $actual=$select->fetchColumn();
        $select->closeCursor();

        if($actual!==$r[4])
            throw new RuntimeException("Titel abweichend: ".$r[0]);
    }

    echo "Datenbankabgleich bestanden: ".count($rows)."\n";

    if(!$apply) {
        $db->rollBack();
        echo "MM DRY RUN BESTANDEN\n";
        echo "KEINE DATENBANKAENDERUNG\n";
        exit(0);
    }

    $update=$db->prepare(
        "UPDATE `$table` SET value=?
         WHERE value_id=? AND entity_id=? AND store_id=?
         AND attribute_id=84 AND value=?"
    );

    foreach($rows as $r) {
        $update->execute([
            $r[5],(int)$r[2],(int)$r[1],(int)$r[3],$r[4]
        ]);

        if($update->rowCount()!==1)
            throw new RuntimeException("Update fehlgeschlagen: ".$r[0]);
    }

    $record=[
        'database'=>'mysql_uta6zy',
        'csv_sha256'=>$hash,
        'count'=>3169,
        'status'=>'committed'
    ];

    $json=json_encode($record,JSON_THROW_ON_ERROR);
    $fh=fopen($manifest,'x');
    if(!$fh) throw new RuntimeException("Manifest nicht erstellbar");

    if(fwrite($fh,$json)!==strlen($json) || !fflush($fh)) {
        fclose($fh);
        throw new RuntimeException("Manifest unvollstaendig");
    }
    fclose($fh);

    $db->commit();
    echo "MM-KORREKTUR ERFOLGREICH: 3169\n";
    echo "Protokoll: $manifest\n";


} catch(Throwable $ex) {
    if($db->inTransaction()) $db->rollBack();
    exit("ABBRUCH: ".$ex->getMessage()."\n");
}
