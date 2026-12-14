<?php

/**
 * ============================================================
 * SCHALLENKAMMER SEO DIAGNOSE V18
 *
 * nutzt den bestehenden V17 Preview
 * KEINE SCHREIBVORGÄNGE
 * STAGING2-Sicherheit kommt weiterhin aus seo_preview.php
 * ============================================================
 */

$previewFile = __DIR__ . '/seo_preview.php';

if (!file_exists($previewFile)) {
    die("ABBRUCH: seo_preview.php nicht gefunden.\n");
}


/**
 * V17 ausführen, Ausgabe aber nicht ins Terminal schreiben.
 */
ob_start();

include $previewFile;

$output = ob_get_clean();


/**
 * Sicherheitsabbruch aus V17 durchreichen.
 */
if (strpos($output, 'ABBRUCH:') !== false) {
    echo $output;
    exit(1);
}


/**
 * Zusätzliche Sicherheitskontrolle.
 */
if (
    strpos(
        $output,
        'Pfad: /home/p-mj5p78/html/staging2/shop-staging'
    ) === false
    ||
    strpos(
        $output,
        'DB:   mysql_uta6zy'
    ) === false
    ||
    strpos(
        $output,
        'READ ONLY'
    ) === false
) {
    die(
        "ABBRUCH: Staging2-/READ-ONLY-Prüfung nicht eindeutig.\n"
    );
}


/**
 * ============================================================
 * RECORDS AUS V17-AUSGABE LESEN
 * ============================================================
 */

$records = [];

$blocks = preg_split(
    '/={20,}/',
    $output
);

foreach ($blocks as $block) {

    if (
        strpos($block, 'SKU:') === false
        ||
        strpos($block, 'FAMILIE:') === false
        ||
        strpos($block, 'VORSCHLAG TITLE:') === false
    ) {
        continue;
    }


    preg_match(
        '/SKU:\s*(.+)/',
        $block,
        $skuMatch
    );

    preg_match(
        '/TYPE:\s*(.+)/',
        $block,
        $typeMatch
    );

    preg_match(
        '/FAMILIE:\s*(.+)/',
        $block,
        $familyMatch
    );

    preg_match(
        '/NAME:\s*(.+)/',
        $block,
        $nameMatch
    );

    preg_match(
        '/VORSCHLAG TITLE:\s*\R(.+)/',
        $block,
        $titleMatch
    );

    preg_match(
        '/VORSCHLAG DESCRIPTION:\s*\R(.+)/',
        $block,
        $descriptionMatch
    );


    $records[] = [

        'sku' =>
            trim(
                $skuMatch[1]
                ?? ''
            ),

        'type' =>
            trim(
                $typeMatch[1]
                ?? ''
            ),

        'family' =>
            trim(
                $familyMatch[1]
                ?? ''
            ),

        'name' =>
            trim(
                $nameMatch[1]
                ?? ''
            ),

        'title' =>
            trim(
                $titleMatch[1]
                ?? ''
            ),

        'description' =>
            trim(
                $descriptionMatch[1]
                ?? ''
            )
    ];
}


/**
 * ============================================================
 * FALLBACK-NAMEN GRUPPIEREN
 * ============================================================
 */

function skFallbackGroup(
    string $name
): string {

    $name = trim($name);


    /**
     * Häufige bekannte Kandidaten explizit gruppieren.
     */
    $patterns = [

        'Lasthebemagnet' =>
            '/Lasthebemagnet/iu',

        'SHERPA Sichttafelsystem' =>
            '/SHERPA/iu',

        'Werkzeughalter' =>
            '/Werkzeughalter/iu',

        'Magnetetiketten' =>
            '/Magnetetiketten/iu',

        'Magnetfilter' =>
            '/Magnetfilter/iu',

        'Magnetleiste' =>
            '/Magnetleiste/iu',

        'Magnetische Tasche' =>
            '/Magnet(?:ische)?\s+Tasche/iu',

        'Magnettasche' =>
            '/Magnettasche/iu',

        'Magnetrahmen' =>
            '/Magnetrahmen/iu',

        'Magnetclip' =>
            '/Magnetclip/iu',

        'Magnetklemme' =>
            '/Magnetklemme/iu',

        'Magnethalter' =>
            '/Magnethalter/iu',

        'Magnetgreifer' =>
            '/Magnetgreifer/iu',

        'Magnetabscheider' =>
            '/Magnetabscheider/iu',

        'Magnetgitter' =>
            '/Magnetgitter/iu',

        'Magnetstab' =>
            '/Magnetstab/iu',

        'Magnetfilterstab' =>
            '/Magnetfilterstab/iu',

        'Topfmagnet' =>
            '/Topfmagnet/iu',

        'Haftmagnet' =>
            '/Haftmagnet/iu',

        'Flachgreifer' =>
            '/Flachgreifer/iu',

        'Stabgreifer' =>
            '/Stabgreifer/iu',

        'Handmagnet' =>
            '/Handmagnet/iu',

        'Suchmagnet' =>
            '/Suchmagnet/iu',

        'Schweißwinkel' =>
            '/Schwei(?:ß|ss)winkel/iu',

        'Winkelmagnet' =>
            '/Winkelmagnet/iu',

        'Kennzeichnung' =>
            '/Kennzeichnung/iu',

        'Etiketten' =>
            '/Etikett/iu'
    ];


    foreach (
        $patterns
        as $group => $regex
    ) {

        if (
            preg_match(
                $regex,
                $name
            )
        ) {

            return $group;
        }
    }


    /**
     * Automatischer Fallback:
     * erste zwei sinnvollen Wörter.
     */
    $clean = preg_replace(
        '/[®,;:()\/]+/u',
        ' ',
        $name
    );


    $clean = preg_replace(
        '/\s+/u',
        ' ',
        trim($clean)
    );


    $words = preg_split(
        '/\s+/u',
        $clean
    );


    return implode(
        ' ',
        array_slice(
            $words,
            0,
            2
        )
    );
}


/**
 * ============================================================
 * DATEN SAMMELN
 * ============================================================
 */

$fallbackGroups = [];

$titleGroups = [];

$descriptionGroups = [];


foreach ($records as $record) {

    if (
        $record['family']
        ===
        'fallback'
    ) {

        $group =
            skFallbackGroup(
                $record['name']
            );


        if (
            !isset(
                $fallbackGroups[$group]
            )
        ) {

            $fallbackGroups[$group] = [];
        }


        $fallbackGroups[$group][] =
            $record;
    }


    if (
        $record['title']
        !== ''
    ) {

        $titleGroups[
            $record['title']
        ][] =
            $record;
    }


    if (
        $record['description']
        !== ''
    ) {

        $descriptionGroups[
            $record['description']
        ][] =
            $record;
    }
}


/**
 * Nur tatsächliche Duplikatgruppen behalten.
 */

$titleGroups = array_filter(
    $titleGroups,
    fn($items) =>
        count($items) > 1
);


$descriptionGroups = array_filter(
    $descriptionGroups,
    fn($items) =>
        count($items) > 1
);


/**
 * Größte Gruppen zuerst.
 */

uasort(
    $fallbackGroups,
    fn($a, $b) =>
        count($b)
        <=>
        count($a)
);


uasort(
    $titleGroups,
    fn($a, $b) =>
        count($b)
        <=>
        count($a)
);


uasort(
    $descriptionGroups,
    fn($a, $b) =>
        count($b)
        <=>
        count($a)
);


/**
 * ============================================================
 * V17-GESAMTZAHLEN ÜBERNEHMEN
 * ============================================================
 */

preg_match(
    '/Aktive Produkte geprüft:\s*(\d+)/',
    $output,
    $totalMatch
);

preg_match(
    '/Produkte mit Warnungen:\s*(\d+)/',
    $output,
    $warningMatch
);

preg_match(
    '/UNBEKANNTE PRODUKTFAMILIE \/ FALLBACK\s*:\s*(\d+)/',
    $output,
    $fallbackMatch
);

preg_match(
    '/Doppelter TITLE-Vorschlag\s*:\s*(\d+)/',
    $output,
    $titleDuplicateMatch
);

preg_match(
    '/Doppelter DESCRIPTION-Vorschlag\s*:\s*(\d+)/',
    $output,
    $descriptionDuplicateMatch
);


/**
 * ============================================================
 * OUTPUT
 * ============================================================
 */

echo "============================================================\n";
echo " SCHALLENKAMMER SEO DIAGNOSE V18 - READ ONLY\n";
echo "============================================================\n";
echo "Pfad: /home/p-mj5p78/html/staging2/shop-staging\n";
echo "DB:   mysql_uta6zy\n";
echo "MODUS: READ ONLY\n\n";


echo "V17 KOMPLETTKATALOG:\n";

echo
    "Aktive Produkte: "
    . (
        $totalMatch[1]
        ?? '?'
    )
    . "\n";

echo
    "Produkte mit Warnungen: "
    . (
        $warningMatch[1]
        ?? '?'
    )
    . "\n";

echo
    "Fallback-Produkte: "
    . (
        $fallbackMatch[1]
        ?? '?'
    )
    . "\n";

echo
    "Produkte mit doppeltem Title: "
    . (
        $titleDuplicateMatch[1]
        ?? '?'
    )
    . "\n";

echo
    "Produkte mit doppelter Description: "
    . (
        $descriptionDuplicateMatch[1]
        ?? '?'
    )
    . "\n\n";


/**
 * ============================================================
 * FALLBACK-GRUPPEN
 * ============================================================
 */

echo "============================================================\n";
echo " GRÖSSTE FALLBACK-GRUPPEN\n";
echo "============================================================\n\n";


$counter = 0;

foreach (
    $fallbackGroups
    as $group => $items
) {

    $counter++;

    if ($counter > 30) {
        break;
    }


    echo
        $counter
        . ". "
        . $group
        . " -> "
        . count($items)
        . " Produkte\n";


    foreach (
        array_slice(
            $items,
            0,
            3
        )
        as $item
    ) {

        echo
            "   SKU "
            . $item['sku']
            . " | "
            . $item['name']
            . "\n";
    }


    if (
        count($items) > 3
    ) {

        echo
            "   ... +"
            . (
                count($items)
                -
                3
            )
            . " weitere\n";
    }


    echo "\n";
}


/**
 * ============================================================
 * TITLE-DUPLIKATE
 * ============================================================
 */

echo "============================================================\n";
echo " GRÖSSTE DOPPELTE META TITLES\n";
echo "============================================================\n\n";


$counter = 0;

foreach (
    $titleGroups
    as $title => $items
) {

    $counter++;

    if ($counter > 25) {
        break;
    }


    echo
        $counter
        . ". "
        . count($items)
        . "x\n";

    echo
        "   "
        . $title
        . "\n";


    foreach (
        array_slice(
            $items,
            0,
            4
        )
        as $item
    ) {

        echo
            "   - "
            . $item['sku']
            . " | "
            . $item['family']
            . " | "
            . $item['name']
            . "\n";
    }


    if (
        count($items) > 4
    ) {

        echo
            "   ... +"
            . (
                count($items)
                -
                4
            )
            . " weitere\n";
    }


    echo "\n";
}


/**
 * ============================================================
 * DESCRIPTION-DUPLIKATE
 * ============================================================
 */

echo "============================================================\n";
echo " GRÖSSTE DOPPELTE META DESCRIPTIONS\n";
echo "============================================================\n\n";


$counter = 0;

foreach (
    $descriptionGroups
    as $description => $items
) {

    $counter++;

    if ($counter > 20) {
        break;
    }


    echo
        $counter
        . ". "
        . count($items)
        . "x\n";

    echo
        "   "
        . $description
        . "\n";


    foreach (
        array_slice(
            $items,
            0,
            3
        )
        as $item
    ) {

        echo
            "   - "
            . $item['sku']
            . " | "
            . $item['family']
            . " | "
            . $item['name']
            . "\n";
    }


    if (
        count($items) > 3
    ) {

        echo
            "   ... +"
            . (
                count($items)
                -
                3
            )
            . " weitere\n";
    }


    echo "\n";
}


echo "============================================================\n";
echo "FERTIG.\n";
echo "V18 ist reine Diagnose. Keine Magento-Daten verändert.\n";
