#!/bin/bash
# Prepare an operator-reviewed candidate. Never switch the active service here.
set -euo pipefail
umask 077
D=/home/p-btsd26/.pagespeed-a-w11wuc
src=$(cd -P -- "$(dirname -- "$0")" && pwd -P)
[[ "$(cd -P "$D" && pwd -P)" == "$D" && -O "$D" && ! -e "$D/pending" ]]
cd "$D"
[[ ! -e admin.hosted && ! -L admin.hosted && ! -L admin && -d admin ]]
mkdir -m 700 admin.hosted
for file in pull.php worker.php pull.sh forced-command.sh preflight.sh verify.sh; do
    cp "$src/$file" admin.hosted/
done
chmod 700 admin.hosted/*.sh
chmod 600 admin.hosted/*.php
php -l admin.hosted/pull.php
php -l admin.hosted/worker.php
php -r '
$source=file_get_contents("admin.hosted/worker.php");
$old=file_get_contents("admin/worker.php");
$keys=[];
foreach (["ISOLATION_PIN","RELEASE_PIN"] as $name) {
    $q=chr(39);
    $needle="const ".$name." = ".$q;
    if (!preg_match("~".preg_quote($needle,"~")."([a-f0-9]{64})".$q.";~",$old,$m)) {
        fwrite(STDERR,"Missing verified ".$name." in installed version. Candidate remains locked.\n");
        exit(1);
    }
    $keys[]=$m[1];
    $source=str_replace($needle.$q.";",$needle.$m[1].$q.";",$source,$n);
    if ($n!==1) exit(1);
}
if ($keys[0]===$keys[1]) exit(1);
if (file_put_contents("admin.hosted/worker.php",$source)===false) exit(1);
'
php -l admin.hosted/worker.php
echo 'Candidate prepared. No service switch performed.'
