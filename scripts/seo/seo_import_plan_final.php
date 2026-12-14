<?php
$p="var/seo_backups/seo_import_plan_8180.json";
$e="scripts/seo/seo_en_v46_9_2163_importvorschau.csv";
echo "Importplan: ".(is_file($p)?"OK":"FEHLT")."\n";
echo "Englische CSV: ".(is_file($e)?"OK":"FEHLT")."\n";
