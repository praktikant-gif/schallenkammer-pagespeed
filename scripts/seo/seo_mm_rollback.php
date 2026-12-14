<?php
declare(strict_types=1);

$root='/home/p-mj5p78/html/staging2/shop-staging';
$csv='var/seo_backups/seo_mm_korrektur_v3_backup.csv';
$hash='20ea5a64ca90937237f52cd5f41c5b49d6ac321eb1cdbe0381c04e24a722a937';

$env=include 'app/etc/env.php';
$d=$env['db']['connection']['default'];

if(realpath(getcwd())!==$root ||
   ($d['dbname']??'')!=='mysql_uta6zy' ||
   hash_file('sha256',$csv)!==$hash)
    exit("ABBRUCH: Sicherheitspruefung\n");

$apply=($argv[1]??'')==='--apply';
if(count($argv)>2 || (isset($argv[1])&&!$apply))
    exit("ABBRUCH: Parameter\n");

if (!is_file("var/seo_backups/seo_mm_apply_manifest.json")) exit("ABBRUCH: MM-Korrekturprotokoll fehlt
");

$m=json_decode(file_get_contents('var/seo_backups/seo_mm_apply_manifest.json'),true);
if(($m['database']??'')!=='mysql_uta6zy' ||
   ($m['csv_sha256']??'')!==$hash ||
   ($m['count']??0)!==3169 ||
   ($m['status']??'')!=='committed')
    exit("ABBRUCH: MM-Protokoll ungueltig\n");
$lock=fopen('var/seo_backups/seo_import.lock','c');
if(!$lock || !flock($lock,LOCK_EX|LOCK_NB))
    exit("ABBRUCH: SEO-Sperre aktiv\n");

$db=new PDO(
    'mysql:host='.$d['host'].';dbname='.$d['dbname'].';charset=utf8mb4',
    $d['username'],$d['password'],
    [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]
);

if($db->query('SELECT DATABASE()')->fetchColumn()!=='mysql_uta6zy' ||
   $db->query('SELECT CURRENT_USER()')->fetchColumn()!=='dbu_uta6zy@%')
    exit("ABBRUCH: Datenbank\n");

$h=fopen($csv,'r');
fgetcsv($h,0,';');
$rows=[];

while(($r=fgetcsv($h,0,';'))!==false) {
    if(count($r)!==6 || isset($rows[(int)$r[2]]) ||
       !in_array((int)$r[3],[0,2],true))
        exit("ABBRUCH: CSV-Struktur\n");
    $rows[(int)$r[2]]=$r;
}
fclose($h);

if(count($rows)!==3169)
    exit("ABBRUCH: Anzahl\n");

$prefix=$env['db']['table_prefix']??'';
if(!preg_match('/^[a-zA-Z0-9_]*$/',$prefix))
    exit("ABBRUCH: Tabellenpraefix\n");

$table=$prefix.'catalog_product_entity_varchar';

$select=$db->prepare(
    "SELECT value FROM `$table`
     WHERE value_id=? AND entity_id=? AND store_id=?
     AND attribute_id=84 FOR UPDATE"
);

$update=$db->prepare(
    "UPDATE `$table` SET value=?
     WHERE value_id=? AND entity_id=? AND store_id=?
     AND attribute_id=84 AND value=?"
);

try {
    $db->beginTransaction();

    foreach($rows as $r) {
        $select->execute([(int)$r[2],(int)$r[1],(int)$r[3]]);
        $actual=$select->fetchColumn();
        $select->closeCursor();

        if($actual!==$r[5])
            throw new RuntimeException("Wert abweichend: ".$r[0]);
    }

    echo "Gepruefte Korrekturen: ".count($rows)."\n";

    if(!$apply) {
        $db->rollBack();
        echo "ROLLBACK DRY RUN BESTANDEN\n";
        exit(0);
    }

    foreach($rows as $r) {
        $update->execute([
            $r[4],(int)$r[2],(int)$r[1],(int)$r[3],$r[5]
        ]);
        if($update->rowCount()!==1)
            throw new RuntimeException("Update fehlgeschlagen: ".$r[0]);
    }

    $db->commit();
    echo "MM-ROLLBACK ERFOLGREICH: ".count($rows)."\n";

} catch(Throwable $ex) {
    if($db->inTransaction()) $db->rollBack();
    exit("ABBRUCH: ".$ex->getMessage()."\n");
}
