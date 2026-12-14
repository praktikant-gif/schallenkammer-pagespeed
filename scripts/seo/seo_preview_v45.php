<?php

use Magento\Framework\App\Bootstrap;

require __DIR__ . '/../../app/bootstrap.php';

/**
 * SCHALLENKAMMER SEO PREVIEW V32
 * Basis: V31
 * STAGING2 ONLY / READ ONLY
 *
 * V32:
 * - gummierte Magnetsysteme differenzierter
 * - Innengewinde / 2x Innengewinde berücksichtigt
 * - Bohrung / 2x Bohrung + Senkung berücksichtigt
 * - Farbe, Maße, Gewinde und Bohrungs-Ø besser genutzt
 * - GraviFlex kompakter und semantisch sauber
 * - Whiteboards neu normalisiert
 * - virtuelle Whiteboard-Varianten kompakter
 * - doppelte Begriffe wie "weiß weiß" verhindert
 * - Plattenmagnete kompakter
 *
 * Keine save()
 * Keine SQL-Schreibzugriffe
 * Kein Reindex
 * Kein Cache-Flush
 */

$expectedPath = '/home/p-mj5p78/html/staging2/shop-staging';
$expectedDb   = 'mysql_uta6zy';

$currentPath = realpath(__DIR__ . '/../..');

if ($currentPath !== $expectedPath) {
    die(
        "ABBRUCH: Falscher Magento-Pfad.\n"
        . "Ist: {$currentPath}\n"
        . "Soll: {$expectedPath}\n"
    );
}

$env = include $currentPath . '/app/etc/env.php';

$currentDb =
    $env['db']['connection']['default']['dbname']
    ?? '';

if ($currentDb !== $expectedDb) {
    die(
        "ABBRUCH: Falsche Datenbank.\n"
        . "Ist: {$currentDb}\n"
        . "Soll: {$expectedDb}\n"
    );
}

echo "============================================================\n";
echo " SCHALLENKAMMER SEO PREVIEW V38 - READ ONLY\n";
echo "============================================================\n";
echo "Pfad: {$currentPath}\n";
echo "DB:   {$currentDb}\n";
echo "SICHERHEIT: STAGING2 erkannt.\n";
echo "MODUS: READ ONLY - KEINE SCHREIBVORGAENGE.\n\n";

$bootstrap = Bootstrap::create(
    BP,
    $_SERVER
);

$om =
    $bootstrap
        ->getObjectManager();

try {
    $om
        ->get(
            \Magento\Framework\App\State::class
        )
        ->setAreaCode(
            'adminhtml'
        );
} catch (\Throwable $e) {
}

$collection =
    $om
        ->get(
            \Magento\Catalog\Model\ResourceModel\Product\CollectionFactory::class
        )
        ->create()
        ->setStoreId(0)
        ->addAttributeToFilter(
            'status',
            1
        )
        ->addAttributeToSelect('*');


function skClean($value): string
{
    if (
        $value === null
        ||
        $value === false
        ||
        is_array($value)
    ) {
        return '';
    }

    return trim(
        preg_replace(
            '/\s+/u',
            ' ',
            strip_tags(
                (string)$value
            )
        )
    );
}


function skNormalize(
    string $text
): string {

    $text =
        html_entity_decode(
            $text,
            ENT_QUOTES | ENT_HTML5,
            'UTF-8'
        );

    $text =
        str_ireplace(
            [
                'AINiCo',
                'AIniCo',
                'NdFeb',
                'Ndfeb',
                'Aussengewinde',
                'Suedpol',
                'weiss',
                'gruen'
            ],
            [
                'AlNiCo',
                'AlNiCo',
                'NdFeB',
                'NdFeB',
                'Außengewinde',
                'Südpol',
                'weiß',
                'grün'
            ],
            $text
        );

    return trim(
        preg_replace(
            '/\s+/u',
            ' ',
            $text
        )
    );
}


/**
 * Keine rohen Select-IDs in SEO-Texte übernehmen.
 */
function skReadable(
    $product,
    string $code
): string {

    $raw =
        $product->getData(
            $code
        );

    if (
        $raw === null
        ||
        $raw === ''
        ||
        $raw === false
    ) {
        return '';
    }

    $attribute =
        $product
            ->getResource()
            ->getAttribute(
                $code
            );

    if ($attribute) {

        try {

            $value =
                $attribute
                    ->getFrontend()
                    ->getValue(
                        $product
                    );

            if (
                is_array(
                    $value
                )
            ) {

                $value =
                    implode(
                        ', ',
                        $value
                    );
            }

            $value =
                skNormalize(
                    skClean(
                        $value
                    )
                );

            if (
                $value !== ''
                &&
                !preg_match(
                    '/^\d+(?:\s*,\s*\d+)*$/',
                    $value
                )
            ) {
                return $value;
            }

            if (
                method_exists(
                    $attribute,
                    'usesSource'
                )
                &&
                $attribute->usesSource()
            ) {
                return '';
            }

        } catch (\Throwable $e) {

            if (
                method_exists(
                    $attribute,
                    'usesSource'
                )
                &&
                $attribute->usesSource()
            ) {
                return '';
            }
        }
    }

    $raw =
        skNormalize(
            skClean(
                $raw
            )
        );

    if (
        preg_match(
            '/^\d+(?:\s*,\s*\d+)*$/',
            $raw
        )
    ) {
        return '';
    }

    return $raw;
}


function skHasBalancedQuotes(
    string $text
): bool {

    return (
        substr_count(
            $text,
            '"'
        ) % 2
    ) === 0;
}


function skFirstUnquotedCommaPosition(
    string $text
): ?int {

    $insideQuote = false;

    $length =
        mb_strlen(
            $text
        );

    for (
        $i = 0;
        $i < $length;
        $i++
    ) {

        $char =
            mb_substr(
                $text,
                $i,
                1
            );

        if ($char === '"') {

            $insideQuote =
                !$insideQuote;

            continue;
        }

        if (
            $char === ','
            &&
            !$insideQuote
        ) {
            return $i;
        }
    }

    return null;
}


function skBase(
    string $name
): string {

    $working =
        $name;

    if (
        !skHasBalancedQuotes(
            $working
        )
    ) {

        if (
            preg_match(
                '/^(.+?)(?:,\s*Format\s*:)/iu',
                $working,
                $m
            )
        ) {

            $working =
                trim(
                    $m[1]
                );
        }

        $working =
            str_replace(
                '"',
                '',
                $working
            );
    }

    $pos =
        skFirstUnquotedCommaPosition(
            $working
        );

    if ($pos !== null) {

        $working =
            mb_substr(
                $working,
                0,
                $pos
            );
    }

    $working =
        preg_replace(
            '/\s+\d+(?:[.,]\d+)?'
            . '\s*[x×]\s*'
            . '\d+(?:[.,]\d+)?'
            . '(?:\s*[x×]\s*'
            . '\d+(?:[.,]\d+)?)?'
            . '\s*mm\b.*$/iu',
            '',
            $working
        );

    return trim(
        $working
    );
}


function skNameNumber(
    string $value
): string {

    $value =
        trim(
            $value
        );

    if (
        preg_match(
            '/^\d{1,3}(?:\.\d{3})+$/',
            $value
        )
    ) {

        return str_replace(
            '.',
            '',
            $value
        );
    }

    return str_replace(
        '.',
        ',',
        $value
    );
}


function skNumber($value): string
{
    $value =
        skClean(
            $value
        );

    if ($value === '') {
        return '';
    }

    $value =
        skNameNumber(
            $value
        );

    $numeric =
        str_replace(
            ',',
            '.',
            $value
        );

    if (
        !is_numeric(
            $numeric
        )
    ) {
        return $value;
    }

    $number =
        (float)$numeric;

    if (
        floor(
            $number
        ) == $number
    ) {

        return
            (string)(int)$number;
    }

    return
        rtrim(
            rtrim(
                number_format(
                    $number,
                    2,
                    ',',
                    ''
                ),
                '0'
            ),
            ','
        );
}


/**
 * D und d bewusst case-sensitive.
 */
function skLabelMmValue(
    string $name,
    string $label
): string {

    $label =
        preg_quote(
            $label,
            '/'
        );

    if (
        preg_match(
            '/(?:^|[,;.]\s*|\s+)'
            . $label
            . '\s*:?\s*'
            . '(\d+(?:[.,]\d+)?)'
            . '\s*mm\b/u',
            $name,
            $m
        )
    ) {

        return
            skNameNumber(
                $m[1]
            );
    }

    if (
        preg_match(
            '/(?:^|[,;.]\s*|\s+)'
            . $label
            . '\s*:?\s*'
            . '(\d+(?:[.,]\d+)?)'
            . '(?=\s*(?:,|;|$))/u',
            $name,
            $m
        )
    ) {

        return
            skNameNumber(
                $m[1]
            );
    }

    return '';
}


function skNameDiameter(
    string $name
): string {

    return
        skLabelMmValue(
            $name,
            'D'
        );
}


function skInnerDiameter(
    string $name
): string {

    return
        skLabelMmValue(
            $name,
            'd'
        );
}


function skNameLength(
    string $name
): string {

    return
        skLabelMmValue(
            $name,
            'L'
        );
}


function skNameWidth(
    string $name
): string {

    return
        skLabelMmValue(
            $name,
            'B'
        );
}


function skNameHeight(
    string $name
): string {

    return
        skLabelMmValue(
            $name,
            'H'
        );
}


function skRollLengthMeters(
    string $name
): string {

    if (
        preg_match(
            '/(?:Rolle\s+)?'
            . 'L\s*:?\s*'
            . '(\d+(?:[.,]\d+)?)'
            . '\s*m\b(?!m)/iu',
            $name,
            $m
        )
    ) {

        return
            skNameNumber(
                $m[1]
            );
    }

    return '';
}


function skThicknessFromName(
    string $name
): string {

    if (
        preg_match(
            '/(?:Stärke|Staerke|Dicke)'
            . '\s*:?\s*'
            . '(\d+(?:[.,]\d+)?)'
            . '\s*mm\b/iu',
            $name,
            $m
        )
    ) {

        return
            skNameNumber(
                $m[1]
            );
    }

    return '';
}


function skThreadFromName(
    string $name
): string {

    if (
        preg_match(
            '/\b((?:2\s*[x×]\s*)?'
            . 'M\d+'
            . '(?:\s*[x×]\s*'
            . '\d+(?:[.,]\d+)?)?)/iu',
            $name,
            $m
        )
    ) {

        return
            preg_replace(
                '/\s*[x×]\s*/u',
                ' × ',
                trim(
                    $m[1]
                )
            );
    }

    return '';
}


function skCompactThread(
    string $thread
): string {

    return
        preg_replace(
            '/\s*×\s*/u',
            '×',
            $thread
        );
}


function skNormalizeFormat(
    string $format
): string {

    $format =
        trim(
            $format
        );

    $format =
        preg_replace(
            '/\s*\/\s*/u',
            '/',
            $format
        );

    $format =
        preg_replace(
            '/\bA(\d+)h\b/iu',
            'A$1 hoch',
            $format
        );

    $format =
        preg_replace(
            '/\bA(\d+)q\b/iu',
            'A$1 quer',
            $format
        );

    $format =
        preg_replace(
            '/\bA(\d+)(hoch|quer)\b/iu',
            'A$1 $2',
            $format
        );

    return
        skNormalize(
            $format
        );
}


function skFormatFromName(
    string $name
): string {

    if (
        preg_match(
            '/(?:Format\s*:\s*)?'
            . '(?:für\s+|f\.\s*)?'
            . '((?:\d+\s*\/\s*\d+\s+)?'
            . 'DIN\s+A\d+'
            . '(?:\s*(?:hoch|quer))?)/iu',
            $name,
            $m
        )
    ) {

        return
            skNormalizeFormat(
                $m[1]
            );
    }

    if (
        preg_match(
            '/(?:für\s+|f\.\s*)'
            . '(A\d+\s*(?:hoch|quer)?)/iu',
            $name,
            $m
        )
    ) {

        return
            skNormalizeFormat(
                $m[1]
            );
    }

    if (
        preg_match(
            '/Format\s*:\s*'
            . '(A\d+[hq]?)/iu',
            $name,
            $m
        )
    ) {

        return
            skNormalizeFormat(
                $m[1]
            );
    }

    if (
        preg_match(
            '/Format\s*:\s*'
            . '(\d+(?:[.,]\d+)?)'
            . '\s*[x×]\s*'
            . '(\d+(?:[.,]\d+)?)'
            . '\s*mm\b/iu',
            $name,
            $m
        )
    ) {

        return
            skNameNumber(
                $m[1]
            )
            . ' × '
            . skNameNumber(
                $m[2]
            )
            . ' mm';
    }

    return '';
}


function skTextContainsFormat(
    string $text,
    string $format
): bool {

    if ($format === '') {
        return false;
    }

    $a =
        mb_strtolower(
            preg_replace(
                '/\s+/u',
                '',
                str_replace(
                    'DIN',
                    '',
                    $text
                )
            )
        );

    $b =
        mb_strtolower(
            preg_replace(
                '/\s+/u',
                '',
                str_replace(
                    'DIN',
                    '',
                    $format
                )
            )
        );

    return
        strpos(
            $a,
            $b
        ) !== false;
}


function skContainsToken(
    string $text,
    string $token
): bool {

    return
        (bool)preg_match(
            '/(?<![\p{L}\p{N}])'
            . preg_quote(
                $token,
                '/'
            )
            . '(?![\p{L}\p{N}])/iu',
            $text
        );
}


function skColorFromName(
    string $name
): string {

    $colors = [

        'leuchtrot' =>
            'leuchtrot',

        'leuchtgrün' =>
            'leuchtgrün',

        'haselnußbraun' =>
            'haselnußbraun',

        'haselnussbraun' =>
            'haselnussbraun',

        'dunkelgrün' =>
            'dunkelgrün',

        'dunkelgruen' =>
            'dunkelgrün',

        'dunkelblau' =>
            'dunkelblau',

        'lichtblau' =>
            'lichtblau',

        'hellblau' =>
            'hellblau',

        'hellgrau' =>
            'hellgrau',

        'goldgelb' =>
            'goldgelb',

        'graphit' =>
            'graphit',

        'flieder' =>
            'flieder',

        'magenta' =>
            'magenta',

        'violett' =>
            'violett',

        'türkis' =>
            'türkis',

        'tuerkis' =>
            'türkis',

        'orange' =>
            'orange',

        'schwarz' =>
            'schwarz',

        'white' =>
            'weiß',

        'weiss' =>
            'weiß',

        'weiß' =>
            'weiß',

        'grün' =>
            'grün',

        'gruen' =>
            'grün',

        'blau' =>
            'blau',

        'gelb' =>
            'gelb',

        'grau' =>
            'grau',

        'braun' =>
            'braun',

        'silber' =>
            'silber',

        'gold' =>
            'gold',

        'pink' =>
            'pink',

        'mint' =>
            'mint',

        'rot' =>
            'rot'
    ];

    foreach (
        $colors
        as $needle => $result
    ) {

        if (
            skContainsToken(
                $name,
                $needle
            )
        ) {
            return $result;
        }
    }

    return '';
}


function skMaterial(
    $product,
    string $name
): string {

    $source =
        skReadable(
            $product,
            'magnetwerkstoff'
        )
        . ' '
        . $name;

    if (
        stripos(
            $source,
            'NdFeB'
        ) !== false
        ||
        stripos(
            $source,
            'Neodym'
        ) !== false
    ) {
        return 'Neodym';
    }

    if (
        stripos(
            $source,
            'Ferrit'
        ) !== false
    ) {
        return 'Ferrit';
    }

    if (
        stripos(
            $source,
            'SmCo'
        ) !== false
        ||
        stripos(
            $source,
            'Samarium'
        ) !== false
        ||
        preg_match(
            '/\bSm\d+Co\d+\b/iu',
            $source
        )
    ) {
        return 'Samarium-Cobalt';
    }

    if (
        stripos(
            $source,
            'AlNiCo'
        ) !== false
    ) {
        return 'AlNiCo';
    }

    return '';
}


function skGradeFromName(
    string $name
): string {

    if (
        preg_match(
            '/\bN\d{2}[A-Z]*\b/u',
            $name,
            $m
        )
    ) {
        return $m[0];
    }

    if (
        preg_match(
            '/\bSm\d+Co\d+\b/iu',
            $name,
            $m
        )
    ) {
        return $m[0];
    }

    return '';
}


function skSurfaceFeature(
    string $name
): string {

    foreach (
        [
            'verzinkt',
            'vernickelt',
            'verzinnt',
            'Ni',
            'Zn'
        ]
        as $token
    ) {

        if (
            skContainsToken(
                $name,
                $token
            )
        ) {
            return $token;
        }
    }

    if (
        preg_match(
            '/(?:^|,)\s*VA\s*(?:,|$)/u',
            $name
        )
    ) {
        return 'VA';
    }

    return '';
}


function skVariantFeatureFromName(
    string $name
): string {

    $features = [

        'mit Schaumkleber' =>
            'Schaumkleber',

        'selbstklebend' =>
            'selbstklebend',

        'magnethaftend' =>
            'magnethaftend',

        'Gummimantel' =>
            'Gummimantel',

        'gummiert' =>
            'gummiert',

        'glasklar' =>
            'glasklar',

        'transparent' =>
            'transparent',

        'extra stark' =>
            'extra stark',

        'lackierter Stahl' =>
            'Stahl',

        'Keramik' =>
            'Keramik'
    ];

    foreach (
        $features
        as $needle => $result
    ) {

        if (
            mb_stripos(
                $name,
                $needle
            ) !== false
        ) {
            return $result;
        }
    }

    return '';
}


function skPocketFeature(
    string $name
): string {

    $features = [

        '2 Seiten offen' =>
            '2 Seiten offen',

        'Schmalseite offen' =>
            'Schmalseite offen',

        'Längsseite offen' =>
            'Längsseite offen',

        'Laengsseite offen' =>
            'Längsseite offen',

        'mit Ausschnitt' =>
            'mit Ausschnitt',

        'Auss.' =>
            'mit Ausschnitt',

        'U-Form' =>
            'U-Form'
    ];

    foreach (
        $features
        as $needle => $result
    ) {

        if (
            mb_stripos(
                $name,
                $needle
            ) !== false
        ) {
            return $result;
        }
    }

    return '';
}


function skHousing(
    string $name
): string {

    foreach (
        [
            'Edelstahlgehäuse',
            'Messinggehäuse',
            'Metallgehäuse',
            'Kunststoffgehäuse',
            'Holzgehäuse'
        ]
        as $v
    ) {

        if (
            stripos(
                $name,
                $v
            ) !== false
        ) {
            return $v;
        }
    }

    return '';
}


function skFrameFeature(
    string $name
): string {

    $map = [

        'schwarzer Rahmen' =>
            'Rahmen schwarz',

        'schwarzem Rahmen' =>
            'Rahmen schwarz',

        'weißer Rahmen' =>
            'Rahmen weiß',

        'weisser Rahmen' =>
            'Rahmen weiß',

        'blauer Rahmen' =>
            'Rahmen blau',

        'grauer Rahmen' =>
            'Rahmen grau',

        'Alurahmen' =>
            'Alurahmen',

        'Aluminiumrahmen' =>
            'Aluminiumrahmen'
    ];

    foreach (
        $map
        as $needle => $result
    ) {

        if (
            mb_stripos(
                $name,
                $needle
            ) !== false
        ) {
            return $result;
        }
    }

    return '';
}


function skDimensionsFromName(
    string $name
): string {

    $d =
        skNameDiameter(
            $name
        );

    $l =
        skNameLength(
            $name
        );

    $b =
        skNameWidth(
            $name
        );

    $h =
        skNameHeight(
            $name
        );

    if (
        $l !== ''
        &&
        $b !== ''
        &&
        $h !== ''
    ) {

        return
            $l
            . ' × '
            . $b
            . ' × '
            . $h
            . ' mm';
    }

    if (
        $d !== ''
        &&
        $l !== ''
    ) {

        return
            'Ø '
            . $d
            . ' × '
            . $l
            . ' mm';
    }

    if (
        $d !== ''
        &&
        $h !== ''
    ) {

        return
            'Ø '
            . $d
            . ' × '
            . $h
            . ' mm';
    }

    if (
        $l !== ''
        &&
        $b !== ''
    ) {

        return
            $l
            . ' × '
            . $b
            . ' mm';
    }

    if (
        $b !== ''
        &&
        $h !== ''
    ) {

        return
            $b
            . ' × '
            . $h
            . ' mm';
    }

    if (
        preg_match(
            '/\b(\d+(?:[.,]\d+)?)'
            . '\s*[x×]\s*'
            . '(\d+(?:[.,]\d+)?)'
            . '\s*[x×]\s*'
            . '(\d+(?:[.,]\d+)?)'
            . '\s*mm\b/iu',
            $name,
            $m
        )
    ) {

        return
            skNameNumber(
                $m[1]
            )
            . ' × '
            . skNameNumber(
                $m[2]
            )
            . ' × '
            . skNameNumber(
                $m[3]
            )
            . ' mm';
    }

    if (
        preg_match(
            '/\b(\d+(?:[.,]\d+)?)'
            . '\s*[x×]\s*'
            . '(\d+(?:[.,]\d+)?)'
            . '\s*mm\b/iu',
            $name,
            $m
        )
    ) {

        return
            skNameNumber(
                $m[1]
            )
            . ' × '
            . skNameNumber(
                $m[2]
            )
            . ' mm';
    }

    if ($d !== '') {

        return
            'Ø '
            . $d
            . ' mm';
    }

    return '';
}


function skDimensionsFromEav(
    $product
): string {

    $l =
        skNumber(
            skReadable(
                $product,
                'laenge_l_in_mm'
            )
        );

    $b =
        skNumber(
            skReadable(
                $product,
                'breite_b_in_mm'
            )
        );

    $h =
        skNumber(
            skReadable(
                $product,
                'hoehe_h_in_mm'
            )
        );

    $d =
        skNumber(
            skReadable(
                $product,
                'durchmesser_d_in_m'
            )
        );

    if (
        $l !== ''
        &&
        $b !== ''
        &&
        $h !== ''
    ) {

        return
            $l
            . ' × '
            . $b
            . ' × '
            . $h
            . ' mm';
    }

    if (
        $d !== ''
        &&
        $h !== ''
    ) {

        return
            'Ø '
            . $d
            . ' × '
            . $h
            . ' mm';
    }

    if (
        $l !== ''
        &&
        $b !== ''
    ) {

        return
            $l
            . ' × '
            . $b
            . ' mm';
    }

    if ($d !== '') {

        return
            'Ø '
            . $d
            . ' mm';
    }

    return '';
}


function skCompactDims(
    string $dims
): string {

    return trim(
        str_replace(
            [
                'Ø ',
                ' × ',
                ' mm'
            ],
            [
                'Ø',
                '×',
                ''
            ],
            $dims
        )
    );
}


function skPolarityFromName(
    string $name
): string {

    if (
        stripos(
            $name,
            'Nordpol'
        ) !== false
    ) {
        return 'Nordpol';
    }

    if (
        stripos(
            $name,
            'Südpol'
        ) !== false
    ) {
        return 'Südpol';
    }

    return '';
}


function skForceFromName(
    string $name
): string {

    if (
        preg_match(
            '/(\d+(?:[.,]\d+)?)'
            . '\s*N\b/u',
            $name,
            $m
        )
    ) {

        return
            skNameNumber(
                $m[1]
            )
            . ' N';
    }

    return '';
}


function skFamily(
    $product,
    string $name
): string {

    if (
        preg_match(
            '/^\s*Metallscheibe\b/iu',
            $name
        )
    ) {
        return 'metallscheibe';
    }

    $patterns = [

        'magnetpfeil' => ['Magnetpfeil'],
        'sensorfolie' => ['Sensorfolie'],
        'polanzeiger' => ['Magnet-Polanzeiger', 'Magnetpolanzeiger'],
        'polpruefer' => ['Elektronischer Polprüfer'],
        'kvp_erfolgsausweis' => ['KVP-Erfolgsausweis'],
        'wohlfuehlbarometer' => ['Wohlfühlbarometer'],
        'magnetschild' => ['Magnetschild'],
        'knieschutz' => ['Magnetisch haftender Knieschutz'],
        'stifthalter' => ['Magnetischer Stifthalter'],
        'ideenspeicher' => ['Ideenspeicher'],
        'aufbewahrungsbox' => ['Aufbewahrungsbox'],
        'reinigungszubehoer' => [
            'Reinigungsspray',
            'Reinigungstuch',
            'Schreib- und Reinigungs-Set'
        ],
        'magnetwrite' => ['MagnetWrite'],
        'kombiboard' => ['Kombiboard', 'Kombi Projekionstafel'],
        'metallscheibe' => ['Metallscheiben'],


        'wertstrom_magnet' =>
            ['Wertstrom-Magnet'],

        'todo_board' =>
            [
                'ToDo - Board',
                'ToDo-Board'
            ],

        'beschriftungsbogen' =>
            ['Beschriftungsbogen'],

        'schutzstreifen' =>
            ['Schutzstreifen'],

        'dekorationsmagnet' =>
            ['Dekorationsmagnet'],

        'magnetfilterstab' =>
            ['Magnetfilterstab'],

        'kunststoffgriff' =>
            ['Kunststoffgriff'],

        'metallklammer' =>
            ['Metallklammer'],

        'werkzeughalter' =>
            ['Werkzeughalter'],

        'lasthebemagnet' =>
            ['Lasthebemagnet'],

        'einsteckhuelle' =>
            ['Einsteckhülle'],

        'prospektbox' =>
            ['Prospektbox'],

        'magnettasche' =>
            [
                'Magnettasche',
                'Magnett. transp.'
            ],

        'klemmschiene' =>
            ['Klemmschiene'],

        'magnetgummi' =>
            ['Magnetgummi'],

        'drehtafel' =>
            ['Drehtafel'],

        'graviflex' =>
            ['GraviFlex'],

        'magnetsystem' =>
            [
                'Magnetsystem',
                'Topfmagnet'
            ],

        'magnetfolie' =>
            ['Magnetfolie'],

        'magnetband' =>
            ['Magnetband'],

        'ferropad' =>
            ['FerroPad'],

        'ferro_smiley' =>
            ['Ferro-Smiley'],

        'whiteboard' =>
            [
                'Whiteboard',
                'Whiteboad'
            ],

        'magnetpapier' =>
            ['Magnetpapier'],

        'haftnotiz' =>
            ['Haftnotiz'],

        'magnetsymbol' =>
            ['Magnetsymbol'],

        'wendemagnet' =>
            ['Wendemagnet'],

        'magnetplaettchen' =>
            ['Magnetplättchen'],

        'magnetpunkte' =>
            ['Magnetpunkte'],

        'profilmagnet' =>
            ['Profilmagnet'],

        'c_profil' =>
            ['C-Profil'],

        'metallband' =>
            ['Metallband'],

        'sherpa' =>
            ['SHERPA'],

        'ampel' =>
            ['Ampel'],

        'metallleiste' =>
            ['Metallleiste'],

        'ablagewinkel' =>
            ['Ablagewinkel'],

        'work_board' =>
            ['Work Board'],

        'magnetetiketten' =>
            ['MAGNETETIKETTEN'],

        'register' =>
            ['Register für'],

        'stifte_set' =>
            ['Stifte-Set']
    ];

    foreach (
        $patterns
        as $family => $items
    ) {

        foreach (
            $items
            as $item
        ) {

            if (
                stripos(
                    $name,
                    $item
                ) !== false
            ) {
                return $family;
            }
        }
    }

    $material =
        skMaterial(
            $product,
            $name
        );

    if ($material === 'Neodym') {
        return 'neodym';
    }

    if ($material === 'Ferrit') {
        return 'ferrit';
    }

    if ($material === 'Samarium-Cobalt') {
        return 'smco';
    }

    if ($material === 'AlNiCo') {
        return 'alnico';
    }

    return 'fallback';
}


function skCta($product): string
{
    return
        in_array(
            $product->getTypeId(),
            [
                'configurable',
                'grouped'
            ],
            true
        )
        ?
        'Jetzt konfigurieren und bestellen.'
        :
        'Jetzt online bestellen.';
}


function skSuffix(): string
{
    return
        ' | B2B Schallenkammer';
}


function skTitleFromCore(
    string $core
): string {

    return
        skNormalize(
            $core
        )
        . skSuffix();
}


function skChooseTitle(
    array $cores
): string {

    $clean = [];

    foreach (
        $cores
        as $core
    ) {

        $core =
            skNormalize(
                trim(
                    (string)$core
                )
            );

        if (
            $core !== ''
            &&
            !in_array(
                $core,
                $clean,
                true
            )
        ) {
            $clean[] =
                $core;
        }
    }

    foreach (
        $clean
        as $core
    ) {

        $title =
            skTitleFromCore(
                $core
            );

        if (
            mb_strlen(
                $title
            ) <= 60
        ) {
            return $title;
        }
    }

    foreach (
        $clean
        as $core
    ) {

        $title =
            skTitleFromCore(
                $core
            );

        if (
            mb_strlen(
                $title
            ) <= 65
        ) {
            return $title;
        }
    }

    return
        !empty(
            $clean
        )
        ?
        skTitleFromCore(
            $clean[0]
        )
        :
        'Produkt'
        . skSuffix();
}


/**
 * Priorisiert semantisch stärkere Kandidaten bis 65 Zeichen.
 */
function skChoosePriorityTitle(
    array $cores
): string {

    $clean = [];

    foreach (
        $cores
        as $core
    ) {

        $core =
            skNormalize(
                trim(
                    (string)$core
                )
            );

        if (
            $core !== ''
            &&
            !in_array(
                $core,
                $clean,
                true
            )
        ) {
            $clean[] =
                $core;
        }
    }

    foreach (
        $clean
        as $core
    ) {

        $title =
            skTitleFromCore(
                $core
            );

        if (
            mb_strlen(
                $title
            ) <= 65
        ) {
            return $title;
        }
    }

    return
        skChooseTitle(
            $clean
        );
}


function skFinishDescription(
    string $body,
    string $cta
): string {

    $body =
        rtrim(
            skNormalize(
                $body
            ),
            " .,:;-"
        );

    return
        $body
        . '. '
        . $cta;
}


function skMagFeatures(
    string $name
): array {

    $features = [];

    foreach (
        [
            'Innengewinde',
            'Außengewinde',
            'Gewindebuchse'
        ]
        as $v
    ) {

        if (
            stripos(
                $name,
                $v
            ) !== false
        ) {
            $features[] =
                $v;
        }
    }

    if (
        stripos(
            $name,
            'Senkung'
        ) !== false
    ) {
        $features[] =
            'Senkung';
    }

    if (
        stripos(
            $name,
            'Durchgangsbohrung'
        ) !== false
    ) {

        $features[] =
            'Durchgangsbohrung';

    } elseif (
        stripos(
            $name,
            'Bohrung'
        ) !== false
        &&
        !in_array(
            'Senkung',
            $features,
            true
        )
    ) {

        $features[] =
            'Bohrung';
    }

    if (
        stripos(
            $name,
            'Passungstoleranz h6'
        ) !== false
        ||
        stripos(
            $name,
            'PT h6'
        ) !== false
    ) {
        $features[] =
            'h6';
    }

    return
        array_values(
            array_unique(
                $features
            )
        );
}


function skPrimaryFeature(
    array $features
): string {

    foreach (
        [
            'Gewindebuchse',
            'Innengewinde',
            'Außengewinde',
            'Durchgangsbohrung',
            'Senkung',
            'Bohrung',
            'h6'
        ]
        as $f
    ) {

        if (
            in_array(
                $f,
                $features,
                true
            )
        ) {
            return $f;
        }
    }

    return '';
}


function skSenkungDescription(
    string $name
): string {

    if (
        stripos(
            $name,
            'Senkung'
        ) === false
    ) {
        return '';
    }

    if (
        preg_match(
            '/90\s*°/u',
            $name
        )
        ||
        preg_match(
            '/90\s*Grad/iu',
            $name
        )
    ) {
        return
            'mit Bohrung und 90°-Senkung';
    }

    return
        'mit Bohrung und Senkung';
}


/**
 * ============================================================
 * V32 - GUMMIERTE MAGNETSYSTEME
 * ============================================================
 */

function skIsRubberMagnetsystem(
    string $name
): bool {

    return
        stripos(
            $name,
            'Magnetsystem gummiert'
        ) !== false;
}


function skMagInnerThreadVariant(
    string $name
): string {

    if (
        preg_match(
            '/\b2\s*[x×]\s*Innengew\.?/iu',
            $name
        )
    ) {
        return '2×Innengew.';
    }

    if (
        preg_match(
            '/\bInnengew\.?/iu',
            $name
        )
        ||
        stripos(
            $name,
            'Innengewinde'
        ) !== false
    ) {
        return 'Innengew.';
    }

    return '';
}


function skMagSenkungCount(
    string $name
): string {

    if (
        stripos(
            $name,
            'Senkung'
        ) === false
    ) {
        return '';
    }

    if (
        preg_match(
            '/\b2\s*[x×]\s*Bohrung/iu',
            $name
        )
    ) {
        return '2×Senkung';
    }

    return 'Senkung';
}


function skLooseHoleDiameter(
    string $name
): string {

    if (
        preg_match(
            '/Ø\s*:?\s*'
            . '(\d+(?:[.,]\d+)?)'
            . '(?:\s*mm)?/u',
            $name,
            $m
        )
    ) {

        return
            skNameNumber(
                $m[1]
            );
    }

    return '';
}


function skRubberMagnetsystemTitle(
    $product,
    string $name
): string {

    $threadVariant =
        skMagInnerThreadVariant(
            $name
        );

    $senkung =
        skMagSenkungCount(
            $name
        );

    $thread =
        skCompactThread(
            skThreadFromName(
                $name
            )
        );

    $l =
        skNameLength(
            $name
        );

    $b =
        skNameWidth(
            $name
        );

    $color =
        skColorFromName(
            $name
        );

    $hole =
        skLooseHoleDiameter(
            $name
        );

    $size = '';

    if (
        $l !== ''
        &&
        $b !== ''
    ) {

        $size =
            $l
            . '×'
            . $b;
    }

    $cores = [];

    /**
     * Varianten mit Innengewinde.
     */
    if ($threadVariant !== '') {

        if (
            $thread !== ''
            &&
            $size !== ''
            &&
            $color !== ''
        ) {

            $cores[] =
                'Magnetsystem '
                . $threadVariant
                . ' '
                . $thread
                . ' '
                . $size
                . ' '
                . $color;
        }

        if (
            $thread !== ''
            &&
            $size !== ''
        ) {

            $cores[] =
                'Magnetsystem '
                . $threadVariant
                . ' '
                . $thread
                . ' '
                . $size;
        }

        if (
            $thread !== ''
            &&
            $color !== ''
        ) {

            $cores[] =
                'Magnetsystem '
                . $threadVariant
                . ' '
                . $thread
                . ' '
                . $color;
        }

        if (
            $threadVariant !== ''
            &&
            $size !== ''
        ) {

            $cores[] =
                'Magnetsystem '
                . $threadVariant
                . ' '
                . $size;
        }
    }

    /**
     * Varianten mit Senkung.
     */
    if ($senkung !== '') {

        if (
            $size !== ''
            &&
            $hole !== ''
            &&
            $color !== ''
        ) {

            $cores[] =
                'Magnetsystem '
                . $senkung
                . ' '
                . $size
                . ' Ø'
                . $hole
                . ' '
                . $color;
        }

        if (
            $size !== ''
            &&
            $hole !== ''
        ) {

            $cores[] =
                'Magnetsystem '
                . $senkung
                . ' '
                . $size
                . ' Ø'
                . $hole;
        }

        if (
            $size !== ''
            &&
            $color !== ''
        ) {

            $cores[] =
                'Magnetsystem '
                . $senkung
                . ' '
                . $size
                . ' '
                . $color;
        }

        if ($size !== '') {

            $cores[] =
                'Magnetsystem '
                . $senkung
                . ' '
                . $size;
        }

        if (
            $hole !== ''
            &&
            $color !== ''
        ) {

            $cores[] =
                'Magnetsystem '
                . $senkung
                . ' Ø'
                . $hole
                . ' '
                . $color;
        }
    }

    if (
        $size !== ''
        &&
        $color !== ''
    ) {

        $cores[] =
            'Magnetsystem gummiert '
            . $size
            . ' '
            . $color;
    }

    if ($size !== '') {

        $cores[] =
            'Magnetsystem gummiert '
            . $size;
    }

    if ($color !== '') {

        $cores[] =
            'Magnetsystem gummiert '
            . $color;
    }

    $cores[] =
        'Magnetsystem gummiert';

    return
        skChoosePriorityTitle(
            $cores
        );
}


function skRubberMagnetsystemDescription(
    $product,
    string $name
): string {

    $material =
        skMaterial(
            $product,
            $name
        );

    $threadVariant =
        skMagInnerThreadVariant(
            $name
        );

    $senkung =
        skMagSenkungCount(
            $name
        );

    $thread =
        skThreadFromName(
            $name
        );

    $dims =
        skDimensionsFromName(
            $name
        );

    $color =
        skColorFromName(
            $name
        );

    $hole =
        skLooseHoleDiameter(
            $name
        );

    $body =
        'Gummiertes Magnetsystem';

    if ($threadVariant !== '') {

        if (
            $threadVariant ===
            '2×Innengew.'
        ) {

            $body .=
                ' mit 2 Innengewinden';

        } else {

            $body .=
                ' mit Innengewinde';
        }
    }

    if ($senkung !== '') {

        if (
            $senkung ===
            '2×Senkung'
        ) {

            $body .=
                ' mit 2 Bohrungen und Senkung';

        } else {

            $body .=
                ' mit Bohrung und Senkung';
        }
    }

    if ($material !== '') {

        $body .=
            ' aus '
            . $material;
    }

    if ($dims !== '') {

        $body .=
            ', '
            . $dims;
    }

    if (
        $hole !== ''
        &&
        $senkung !== ''
    ) {

        $body .=
            ', Bohrung Ø '
            . $hole
            . ' mm';
    }

    if ($thread !== '') {

        $body .=
            ', '
            . $thread;
    }

    if ($color !== '') {

        $body .=
            ', '
            . $color;
    }

    return
        skFinishDescription(
            $body,
            skCta(
                $product
            )
        );
}


/**
 * ============================================================
 * STANDARD MAGNETSYSTEME
 * ============================================================
 */

function skMagnetsystemTitle(
    $product,
    string $name
): string {

    if (
        skIsRubberMagnetsystem(
            $name
        )
    ) {

        return
            skRubberMagnetsystemTitle(
                $product,
                $name
            );
    }

    $material =
        skMaterial(
            $product,
            $name
        );

    $features =
        skMagFeatures(
            $name
        );

    $feature =
        skPrimaryFeature(
            $features
        );

    $thread =
        skCompactThread(
            skThreadFromName(
                $name
            )
        );

    $d =
        skNameDiameter(
            $name
        );

    $inner =
        skInnerDiameter(
            $name
        );

    $l =
        skNameLength(
            $name
        );

    $surface =
        skSurfaceFeature(
            $name
        );

    $type =
        stripos(
            $name,
            'Topfmagnet'
        ) !== false
        ?
        'Topfmagnet'
        :
        'Magnetsystem';

    $root =
        (
            $material !== ''
            ?
            $material . ' '
            :
            ''
        )
        . $type;

    $cores = [];

    if (
        $feature === 'Senkung'
        ||
        $feature === 'Durchgangsbohrung'
    ) {

        if (
            $d !== ''
            &&
            $inner !== ''
        ) {

            $cores[] =
                $root
                . ' Senkung Ø'
                . $d
                . '/'
                . $inner;
        }

        if ($d !== '') {

            $cores[] =
                $root
                . ' Senkung Ø'
                . $d;
        }
    }

    if ($feature === 'h6') {

        if (
            $d !== ''
            &&
            $l !== ''
        ) {

            $cores[] =
                $root
                . ' h6 Ø'
                . $d
                . '×'
                . $l;
        }

        if ($d !== '') {

            $cores[] =
                $root
                . ' h6 Ø'
                . $d;
        }

        $cores[] =
            $root
            . ' h6';
    }

    if (
        in_array(
            $feature,
            [
                'Innengewinde',
                'Außengewinde',
                'Gewindebuchse'
            ],
            true
        )
    ) {

        if (
            $thread !== ''
            &&
            $d !== ''
        ) {

            $cores[] =
                $root
                . ' '
                . $feature
                . ' '
                . $thread
                . ' Ø'
                . $d;
        }

        if ($thread !== '') {

            $cores[] =
                $root
                . ' '
                . $feature
                . ' '
                . $thread;
        }

        if ($d !== '') {

            $cores[] =
                $root
                . ' '
                . $feature
                . ' Ø'
                . $d;
        }
    }

    if (
        $d !== ''
        &&
        $l !== ''
    ) {

        $cores[] =
            $root
            . ' Ø'
            . $d
            . '×'
            . $l;
    }

    if ($feature !== '') {

        $cores[] =
            $root
            . ' '
            . $feature;
    }

    if (
        $surface === 'VA'
    ) {

        $cores[] =
            $root
            . ' VA';
    }

    $cores[] =
        $root;

    return
        skChoosePriorityTitle(
            $cores
        );
}


function skMagnetsystemDescription(
    $product,
    string $name
): string {

    if (
        skIsRubberMagnetsystem(
            $name
        )
    ) {

        return
            skRubberMagnetsystemDescription(
                $product,
                $name
            );
    }

    $material =
        skMaterial(
            $product,
            $name
        );

    $features =
        skMagFeatures(
            $name
        );

    $dims =
        skDimensionsFromName(
            $name
        );

    $inner =
        skInnerDiameter(
            $name
        );

    $thread =
        skThreadFromName(
            $name
        );

    $housing =
        skHousing(
            $name
        );

    $surface =
        skSurfaceFeature(
            $name
        );

    $body =
        stripos(
            $name,
            'Topfmagnet'
        ) !== false
        ?
        'Topfmagnet'
        :
        'Magnetsystem';

    foreach (
        [
            'Gewindebuchse',
            'Innengewinde',
            'Außengewinde'
        ]
        as $f
    ) {

        if (
            in_array(
                $f,
                $features,
                true
            )
        ) {

            $body .=
                ' mit '
                . $f;
        }
    }

    if (
        in_array(
            'Durchgangsbohrung',
            $features,
            true
        )
    ) {

        $body .=
            ' mit Durchgangsbohrung';
    }

    $senkung =
        skSenkungDescription(
            $name
        );

    if ($senkung !== '') {

        $body .=
            ' '
            . $senkung;

    } elseif (
        in_array(
            'Bohrung',
            $features,
            true
        )
    ) {

        $body .=
            ' mit Bohrung';
    }

    if (
        in_array(
            'h6',
            $features,
            true
        )
    ) {

        $body .=
            ', Passungstoleranz h6';
    }

    if ($material !== '') {

        $body .=
            ' aus '
            . $material;
    }

    if ($dims !== '') {

        $body .=
            ', '
            . $dims;
    }

    if ($inner !== '') {

        $body .=
            ', Bohrung Ø '
            . $inner
            . ' mm';
    }

    if ($thread !== '') {

        $body .=
            ', '
            . $thread;
    }

    if ($housing !== '') {

        $body .=
            ', '
            . $housing;
    }

    if (
        $surface === 'VA'
        &&
        stripos(
            $body,
            'VA'
        ) === false
    ) {

        $body .=
            ', VA';
    }

    return
        skFinishDescription(
            $body,
            skCta(
                $product
            )
        );
}


/**
 * ============================================================
 * V32 - GRAVIFLEX
 * ============================================================
 */

function skGraviflexTitle(
    $product,
    string $name
): string {

    $d =
        skNameDiameter(
            $name
        );

    $h =
        skNameHeight(
            $name
        );

    $thread =
        skCompactThread(
            skThreadFromName(
                $name
            )
        );

    $cores = [];

    $size = '';

    if (
        $d !== ''
        &&
        $h !== ''
    ) {

        $size =
            'Ø'
            . $d
            . '×'
            . $h;
    }

    if (
        stripos(
            $name,
            'beidseitig haftend'
        ) !== false
    ) {

        if ($size !== '') {

            $cores[] =
                'GraviFlex® beidseitig '
                . $size;
        }

        $cores[] =
            'GraviFlex® beidseitig haftend';
    }

    if (
        stripos(
            $name,
            'Bohrung'
        ) !== false
        &&
        stripos(
            $name,
            'Senkung'
        ) !== false
    ) {

        $cores[] =
            'GraviFlex® Bohrung & Senkung';
    }

    if (
        stripos(
            $name,
            'Gewindebuchse'
        ) !== false
    ) {

        if ($thread !== '') {

            $cores[] =
                'GraviFlex® Gewindebuchse '
                . $thread;
        }

        $cores[] =
            'GraviFlex® Gewindebuchse';
    }

    if (
        stripos(
            $name,
            'Innengewinde'
        ) !== false
        ||
        preg_match(
            '/\bInnengew\.?/iu',
            $name
        )
    ) {

        if ($thread !== '') {

            $cores[] =
                'GraviFlex® Innengewinde '
                . $thread;
        }

        $cores[] =
            'GraviFlex® Innengewinde';
    }

    if (
        stripos(
            $name,
            'Außengewinde'
        ) !== false
    ) {

        if ($thread !== '') {

            $cores[] =
                'GraviFlex® Außengewinde '
                . $thread;
        }

        $cores[] =
            'GraviFlex® Außengewinde';
    }

    if (
        stripos(
            $name,
            'Saugnapf'
        ) !== false
    ) {

        $cores[] =
            'GraviFlex® mit Saugnapf';
    }

    if ($size !== '') {

        $cores[] =
            'GraviFlex® '
            . $size;
    }

    $cores[] =
        'GraviFlex®';

    return
        skChoosePriorityTitle(
            $cores
        );
}


function skGraviflexDescription(
    $product,
    string $name
): string {

    $material =
        skMaterial(
            $product,
            $name
        );

    $dims =
        skDimensionsFromName(
            $name
        );

    $thread =
        skThreadFromName(
            $name
        );

    $color =
        skColorFromName(
            $name
        );

    $body =
        'GraviFlex®';

    if (
        stripos(
            $name,
            'beidseitig haftend'
        ) !== false
    ) {

        $body .=
            ' Magnet beidseitig haftend';

    } elseif (
        stripos(
            $name,
            'Gewindebuchse'
        ) !== false
    ) {

        $body .=
            ' mit Gewindebuchse';

    } elseif (
        stripos(
            $name,
            'Innengewinde'
        ) !== false
        ||
        preg_match(
            '/\bInnengew\.?/iu',
            $name
        )
    ) {

        $body .=
            ' mit Innengewinde';

    } elseif (
        stripos(
            $name,
            'Außengewinde'
        ) !== false
    ) {

        $body .=
            ' mit Außengewinde';
    }

    if (
        stripos(
            $name,
            'Bohrung'
        ) !== false
        &&
        stripos(
            $name,
            'Senkung'
        ) !== false
    ) {

        $body .=
            ' mit Bohrung und Senkung';
    }

    if (
        stripos(
            $name,
            'Saugnapf'
        ) !== false
    ) {

        $body .=
            ' mit Saugnapf';
    }

    if (
        $material !== ''
        &&
        stripos(
            $body,
            $material
        ) === false
    ) {

        $body .=
            ', Magnetkern aus '
            . $material;
    }

    if ($dims !== '') {

        $body .=
            ', '
            . $dims;
    }

    if ($thread !== '') {

        $body .=
            ', '
            . $thread;
    }

    if (
        $color !== ''
        &&
        stripos(
            $body,
            $color
        ) === false
    ) {

        $body .=
            ', '
            . $color;
    }

    if (
        stripos(
            $name,
            'gummiert'
        ) !== false
    ) {

        $body .=
            ', gummiert';
    }

    return
        skFinishDescription(
            $body,
            skCta(
                $product
            )
        );
}


/**
 * ============================================================
 * RINGMAGNETE
 * ============================================================
 */

function skRingmagnetTitle(
    $product,
    string $name
): string {

    $material =
        skMaterial(
            $product,
            $name
        );

    $d =
        skNameDiameter(
            $name
        );

    $inner =
        skInnerDiameter(
            $name
        );

    $h =
        skNameHeight(
            $name
        );

    $polarity =
        skPolarityFromName(
            $name
        );

    $hasSenkung =
        stripos(
            $name,
            'Senkung'
        ) !== false;

    $cores = [];
    $size = '';

    if (
        $d !== ''
        &&
        $inner !== ''
    ) {

        $size =
            $d
            . '/'
            . $inner;

        if ($h !== '') {

            $size .=
                '×'
                . $h;
        }
    }

    if (
        $size !== ''
        &&
        $hasSenkung
        &&
        $polarity !== ''
    ) {

        $cores[] =
            'Ringmagnet '
            . $size
            . ' Senkung '
            . $polarity;
    }

    if (
        $size !== ''
        &&
        $hasSenkung
    ) {

        $cores[] =
            'Ringmagnet '
            . $size
            . ' Senkung';
    }

    if (
        $size !== ''
        &&
        $polarity !== ''
    ) {

        $cores[] =
            'Ringmagnet '
            . $size
            . ' '
            . $polarity;
    }

    if (
        $material !== ''
        &&
        $size !== ''
    ) {

        $cores[] =
            $material
            . ' Ringmagnet '
            . $size;
    }

    if ($size !== '') {

        $cores[] =
            'Ringmagnet '
            . $size;
    }

    $cores[] =
        (
            $material !== ''
            ?
            $material . ' '
            :
            ''
        )
        . 'Ringmagnet';

    return
        skChoosePriorityTitle(
            $cores
        );
}


function skRingmagnetDescription(
    $product,
    string $name
): string {

    $material =
        skMaterial(
            $product,
            $name
        );

    $d =
        skNameDiameter(
            $name
        );

    $inner =
        skInnerDiameter(
            $name
        );

    $h =
        skNameHeight(
            $name
        );

    $grade =
        skGradeFromName(
            $name
        );

    $polarity =
        skPolarityFromName(
            $name
        );

    $body =
        'Ringmagnet';

    if ($material !== '') {

        $body .=
            ' aus '
            . $material;
    }

    if (
        $grade !== ''
        &&
        stripos(
            $grade,
            'Sm'
        ) !== 0
    ) {

        $body .=
            ' '
            . $grade;
    }

    if ($d !== '') {

        $body .=
            ', Außen-Ø '
            . $d
            . ' mm';
    }

    if ($inner !== '') {

        $body .=
            ', Innen-Ø '
            . $inner
            . ' mm';
    }

    if ($h !== '') {

        $body .=
            ', Höhe '
            . $h
            . ' mm';
    }

    $senkung =
        skSenkungDescription(
            $name
        );

    if ($senkung !== '') {

        $body .=
            ', '
            . $senkung;
    }

    if ($polarity !== '') {

        $body .=
            ', '
            . $polarity;
    }

    return
        skFinishDescription(
            $body,
            skCta(
                $product
            )
        );
}


/**
 * ============================================================
 * METALLSCHEIBEN
 * ============================================================
 */

function skMetallscheibeFeature(
    string $name
): string {

    if (
        stripos(
            $name,
            'Anschlagkante'
        ) !== false
    ) {
        return 'Anschlagkante';
    }

    if (
        stripos(
            $name,
            'Senkung'
        ) !== false
    ) {
        return 'Senkung';
    }

    if (
        stripos(
            $name,
            'Bohrung'
        ) !== false
    ) {
        return 'Bohrung';
    }

    return '';
}


function skMetallscheibeTitle(
    $product,
    string $name
): string {

    $d =
        skNameDiameter(
            $name
        );

    $h =
        skNameHeight(
            $name
        );

    $feature =
        skMetallscheibeFeature(
            $name
        );

    $color =
        skColorFromName(
            $name
        );

    $variant =
        skVariantFeatureFromName(
            $name
        );

    $surface =
        skSurfaceFeature(
            $name
        );

    $size = '';

    if ($d !== '') {

        $size =
            'Ø'
            . $d;

        if ($h !== '') {

            $size .=
                '×'
                . $h;
        }
    }

    $cores = [];

    if (
        $size !== ''
        &&
        $color !== ''
    ) {

        $cores[] =
            'Metallscheibe '
            . $size
            . ' '
            . $color;
    }

    if (
        $size !== ''
        &&
        $surface !== ''
    ) {

        $cores[] =
            'Metallscheibe '
            . $size
            . ' '
            . $surface;
    }

    if (
        $size !== ''
        &&
        $feature !== ''
    ) {

        $cores[] =
            'Metallscheibe '
            . $size
            . ' '
            . $feature;
    }

    if (
        $size !== ''
        &&
        $variant !== ''
    ) {

        $cores[] =
            'Metallscheibe '
            . $size
            . ' '
            . $variant;
    }

    if ($size !== '') {

        $cores[] =
            'Metallscheibe '
            . $size;
    }

    $cores[] =
        'Metallscheibe';

    return
        skChoosePriorityTitle(
            $cores
        );
}


function skMetallscheibeDescription(
    $product,
    string $name
): string {

    $d =
        skNameDiameter(
            $name
        );

    $inner =
        skInnerDiameter(
            $name
        );

    $h =
        skNameHeight(
            $name
        );

    $color =
        skColorFromName(
            $name
        );

    $variant =
        skVariantFeatureFromName(
            $name
        );

    $surface =
        skSurfaceFeature(
            $name
        );

    $body =
        'Metallscheibe';

    if (
        $d !== ''
        &&
        $h !== ''
    ) {

        $body .=
            ', Ø '
            . $d
            . ' × '
            . $h
            . ' mm';

    } elseif ($d !== '') {

        $body .=
            ', Ø '
            . $d
            . ' mm';
    }

    if ($inner !== '') {

        $body .=
            ', Bohrung Ø '
            . $inner
            . ' mm';
    }

    if (
        stripos(
            $name,
            'Anschlagkante'
        ) !== false
    ) {

        $body .=
            ', mit Bohrung, Senkung und Anschlagkante';

    } elseif (
        stripos(
            $name,
            'Senkung'
        ) !== false
    ) {

        $body .=
            ', '
            . skSenkungDescription(
                $name
            );

    } elseif (
        stripos(
            $name,
            'Bohrung'
        ) !== false
    ) {

        $body .=
            ', mit Bohrung';
    }

    if ($variant !== '') {

        $body .=
            ', '
            . $variant;
    }

    if ($surface !== '') {

        $body .=
            ', '
            . $surface;
    }

    if ($color !== '') {

        $body .=
            ', '
            . $color;
    }

    return
        skFinishDescription(
            $body,
            skCta(
                $product
            )
        );
}


function skIsOrganisationsmagnet(
    string $name
): bool {

    return
        stripos(
            $name,
            'Organisationsmagnet'
        ) !== false;
}


function skOrganisationTitle(
    $product,
    string $name
): string {

    $material =
        skMaterial(
            $product,
            $name
        );

    $d =
        skNameDiameter(
            $name
        );

    $l =
        skNameLength(
            $name
        );

    $b =
        skNameWidth(
            $name
        );

    $color =
        skColorFromName(
            $name
        );

    $base =
        (
            $material !== ''
            ?
            $material . ' '
            :
            ''
        )
        . 'Organisationsmagnet';

    $cores = [];

    if (
        $d !== ''
        &&
        $color !== ''
    ) {

        $cores[] =
            $base
            . ' Ø'
            . $d
            . ' '
            . $color;
    }

    if (
        $l !== ''
        &&
        $b !== ''
        &&
        $color !== ''
    ) {

        $cores[] =
            $base
            . ' '
            . $l
            . '×'
            . $b
            . ' '
            . $color;
    }

    if ($d !== '') {

        $cores[] =
            $base
            . ' Ø'
            . $d;
    }

    if ($color !== '') {

        $cores[] =
            $base
            . ' '
            . $color;
    }

    $cores[] =
        $base;

    return
        skChooseTitle(
            $cores
        );
}


function skFerroPadRoot(
    string $name
): string {

    return
        stripos(
            $name,
            'Whiteboard'
        ) !== false
        ?
        'FerroPad® Whiteboard'
        :
        'FerroPad® Haftfläche';
}


function skFerroPadFeature(
    string $name
): string {

    if (
        stripos(
            $name,
            'Schaumkleber'
        ) !== false
    ) {
        return 'Schaumkleber';
    }

    if (
        stripos(
            $name,
            'lösbar'
        ) !== false
    ) {
        return 'lösbar';
    }

    if (
        stripos(
            $name,
            'selbstklebend'
        ) !== false
    ) {
        return 'selbstklebend';
    }

    if (
        preg_match(
            '/,\s*magnetisch(?:,|$)/iu',
            $name
        )
    ) {
        return 'magnetisch';
    }

    return '';
}


function skFerroPadTitle(
    $product,
    string $name
): string {

    $root =
        skFerroPadRoot(
            $name
        );

    $b =
        skNameWidth(
            $name
        );

    $h =
        skNameHeight(
            $name
        );

    $color =
        skColorFromName(
            $name
        );

    $feature =
        skFerroPadFeature(
            $name
        );

    $size = '';

    if (
        $b !== ''
        &&
        $h !== ''
    ) {

        $size =
            $b
            . '×'
            . $h;
    }

    $format = skFormatFromName($name);

    $cores = [];

    if ($format !== '' && $feature !== '') {
        $cores[] = $root . ' ' . $format . ' ' . $feature;
    }

    if ($format !== '') {
        $cores[] = $root . ' ' . $format;
    }

    if (
        $size !== ''
        &&
        $color !== ''
        &&
        $feature !== ''
    ) {

        $cores[] =
            'FerroPad® '
            . $size
            . ' '
            . $color
            . ' '
            . $feature;
    }

    if (
        $size !== ''
        &&
        $color !== ''
    ) {

        $cores[] =
            $root
            . ' '
            . $size
            . ' '
            . $color;
    }

    if (
        $size !== ''
        &&
        $feature !== ''
    ) {

        $cores[] =
            'FerroPad® '
            . $size
            . ' '
            . $feature;
    }

    if ($size !== '') {

        $cores[] =
            $root
            . ' '
            . $size;
    }

    if (
        $color !== ''
        &&
        $feature !== ''
    ) {

        $cores[] =
            'FerroPad® '
            . $color
            . ' '
            . $feature;
    }

    if ($color !== '') {

        $cores[] =
            $root
            . ' '
            . $color;
    }

    $cores[] =
        $root;

    return
        skChoosePriorityTitle(
            $cores
        );
}


function skFerroPadDescription(
    $product,
    string $name
): string {

    $root =
        skFerroPadRoot(
            $name
        );

    $b =
        skNameWidth(
            $name
        );

    $h =
        skNameHeight(
            $name
        );

    $color =
        skColorFromName(
            $name
        );

    $feature =
        skFerroPadFeature(
            $name
        );

    $format = skFormatFromName($name);

    $body = $root;

    if ($format !== '') {
        $body .= ', ' . $format;
    }

    if (
        $b !== ''
        &&
        $h !== ''
    ) {

        $body .=
            ', '
            . $b
            . ' × '
            . $h
            . ' mm';
    }

    if ($color !== '') {

        $body .=
            ', '
            . $color;
    }

    if ($feature !== '') {

        $body .=
            ', '
            . $feature;
    }

    return
        skFinishDescription(
            $body,
            skCta(
                $product
            )
        );
}


function skMagnetbandTitle(
    $product,
    string $name
): string {

    $base =
        skBase(
            $name
        );

    $width =
        skNameWidth(
            $name
        );

    $thickness =
        skThicknessFromName(
            $name
        );

    $roll =
        skRollLengthMeters(
            $name
        );

    $variant =
        skVariantFeatureFromName(
            $name
        );

    $cores = [];

    if (
        $width !== ''
        &&
        $thickness !== ''
        &&
        $variant !== ''
    ) {

        $cores[] =
            $base
            . ' '
            . $width
            . '×'
            . $thickness
            . ' mm '
            . $variant;
    }

    if (
        $width !== ''
        &&
        $thickness !== ''
    ) {

        $cores[] =
            $base
            . ' '
            . $width
            . '×'
            . $thickness
            . ' mm';
    }

    if (
        $width !== ''
        &&
        $thickness !== ''
        &&
        $roll !== ''
    ) {

        $cores[] =
            $base
            . ' '
            . $width
            . '×'
            . $thickness
            . ' mm '
            . $roll
            . ' m';
    }

    if ($variant !== '') {

        $cores[] =
            $base
            . ' '
            . $variant;
    }

    $cores[] =
        $base;

    return
        skChooseTitle(
            $cores
        );
}


function skMagnetbandDescription(
    $product,
    string $name
): string {

    $base =
        skBase(
            $name
        );

    $width =
        skNameWidth(
            $name
        );

    $thickness =
        skThicknessFromName(
            $name
        );

    $roll =
        skRollLengthMeters(
            $name
        );

    $variant =
        skVariantFeatureFromName(
            $name
        );

    $body =
        $base;

    if ($roll !== '') {

        $body .=
            ', '
            . $roll
            . '-m-Rolle';
    }

    if ($width !== '') {

        $body .=
            ', '
            . $width
            . ' mm breit';
    }

    if ($thickness !== '') {

        $body .=
            ', '
            . $thickness
            . ' mm stark';
    }

    if ($variant !== '') {

        $body .=
            ', '
            . $variant;
    }

    return
        skFinishDescription(
            $body,
            skCta(
                $product
            )
        );
}


function skIsRollProduct(
    string $name
): bool {

    return
        skRollLengthMeters(
            $name
        ) !== '';
}


function skMagnetfolieTitle(
    $product,
    string $name
): string {

    $base =
        skBase(
            $name
        );

    $width =
        skNameWidth(
            $name
        );

    $length =
        skNameLength(
            $name
        );

    $thickness =
        skThicknessFromName(
            $name
        );

    $roll =
        skRollLengthMeters(
            $name
        );

    $color =
        skColorFromName(
            $name
        );

    $variant =
        skVariantFeatureFromName(
            $name
        );

    $cores = [];

    if ($roll !== '') {

        if (
            $width !== ''
            &&
            $thickness !== ''
            &&
            $color !== ''
        ) {

            $cores[] =
                $base
                . ' '
                . $width
                . '×'
                . $thickness
                . ' '
                . $color;
        }

        if (
            $width !== ''
            &&
            $thickness !== ''
            &&
            $variant !== ''
        ) {

            $cores[] =
                $base
                . ' '
                . $width
                . '×'
                . $thickness
                . ' '
                . $variant;
        }

        if (
            $width !== ''
            &&
            $color !== ''
        ) {

            $cores[] =
                $base
                . ' '
                . $width
                . ' '
                . $color;
        }

        if (
            $width !== ''
            &&
            $variant !== ''
        ) {

            $cores[] =
                $base
                . ' '
                . $width
                . ' '
                . $variant;
        }

        if (
            $width !== ''
            &&
            $thickness !== ''
        ) {

            $cores[] =
                $base
                . ' '
                . $width
                . '×'
                . $thickness;
        }

        if ($color !== '') {

            $cores[] =
                $base
                . ' '
                . $color;
        }

        if ($variant !== '') {

            $cores[] =
                $base
                . ' '
                . $variant;
        }

        $cores[] =
            $base;

        return
            skChooseTitle(
                $cores
            );
    }

    $compactDims = '';

    if (
        $length !== ''
        &&
        $width !== ''
    ) {

        $compactDims =
            $length
            . '×'
            . $width;

    } else {

        $dims =
            skDimensionsFromName(
                $name
            );

        if ($dims === '') {

            $dims =
                skDimensionsFromEav(
                    $product
                );
        }

        if ($dims !== '') {

            $compactDims =
                skCompactDims(
                    $dims
                );
        }
    }

    if (
        $compactDims !== ''
        &&
        $color !== ''
    ) {

        $cores[] =
            $base
            . ' '
            . $compactDims
            . ' '
            . $color;
    }

    if (
        $compactDims !== ''
        &&
        $variant !== ''
    ) {

        $cores[] =
            $base
            . ' '
            . $compactDims
            . ' '
            . $variant;
    }

    if (
        $compactDims !== ''
        &&
        $thickness !== ''
        &&
        $color !== ''
    ) {

        $cores[] =
            $base
            . ' '
            . $compactDims
            . '×'
            . $thickness
            . ' '
            . $color;
    }

    if (
        $compactDims !== ''
        &&
        $thickness !== ''
        &&
        $variant !== ''
    ) {

        $cores[] =
            $base
            . ' '
            . $compactDims
            . '×'
            . $thickness
            . ' '
            . $variant;
    }

    if ($compactDims !== '') {

        $cores[] =
            $base
            . ' '
            . $compactDims;
    }

    if ($color !== '') {

        $cores[] =
            $base
            . ' '
            . $color;
    }

    if ($variant !== '') {

        $cores[] =
            $base
            . ' '
            . $variant;
    }

    $cores[] =
        $base;

    return
        skChoosePriorityTitle(
            $cores
        );
}


function skMagnetfolieDescription(
    $product,
    string $name
): string {

    $base =
        skBase(
            $name
        );

    $roll =
        skRollLengthMeters(
            $name
        );

    $width =
        skNameWidth(
            $name
        );

    $thickness =
        skThicknessFromName(
            $name
        );

    $color =
        skColorFromName(
            $name
        );

    $variant =
        skVariantFeatureFromName(
            $name
        );

    $body =
        $base;

    if ($roll !== '') {

        $body .=
            ', '
            . $roll
            . '-m-Rolle';

        if ($width !== '') {

            $body .=
                ', '
                . $width
                . ' mm breit';
        }

        if ($thickness !== '') {

            $body .=
                ', '
                . $thickness
                . ' mm stark';
        }

    } else {

        $dims =
            skDimensionsFromName(
                $name
            );

        if ($dims === '') {

            $dims =
                skDimensionsFromEav(
                    $product
                );
        }

        if ($dims !== '') {

            $body .=
                ', '
                . $dims;
        }
    }

    if ($color !== '') {

        $body .=
            ', '
            . $color;
    }

    if (
        $variant !== ''
        &&
        mb_stripos(
            $body,
            $variant
        ) === false
    ) {

        $body .=
            ', '
            . $variant;
    }

    return
        skFinishDescription(
            $body,
            skCta(
                $product
            )
        );
}


function skMagnettascheTitle(
    $product,
    string $name
): string {

    $base =
        skBase(
            $name
        );

    if (
        stripos(
            $base,
            'Magnett. transp.'
        ) === 0
    ) {

        $base =
            'Magnettasche transparent';
    }

    $format =
        skFormatFromName(
            $name
        );

    $color =
        skColorFromName(
            $name
        );

    $feature =
        skPocketFeature(
            $name
        );

    $cores = [];

    $formatNeeded =
        (
            $format !== ''
            &&
            !skTextContainsFormat(
                $base,
                $format
            )
        );

    if (
        $formatNeeded
        &&
        $feature !== ''
        &&
        $color !== ''
    ) {

        $cores[] =
            $base
            . ' '
            . $format
            . ' '
            . $feature
            . ' '
            . $color;
    }

    if (
        $formatNeeded
        &&
        $feature !== ''
    ) {

        $cores[] =
            $base
            . ' '
            . $format
            . ' '
            . $feature;
    }

    if (
        $formatNeeded
        &&
        $color !== ''
    ) {

        $cores[] =
            $base
            . ' '
            . $format
            . ' '
            . $color;
    }

    if ($formatNeeded) {

        $cores[] =
            $base
            . ' '
            . $format;
    }

    if (
        $feature !== ''
        &&
        $color !== ''
    ) {

        $cores[] =
            $base
            . ' '
            . $feature
            . ' '
            . $color;
    }

    if ($feature !== '') {

        $cores[] =
            $base
            . ' '
            . $feature;
    }

    if ($color !== '') {

        $cores[] =
            $base
            . ' '
            . $color;
    }

    $cores[] =
        $base;

    return
        skChooseTitle(
            $cores
        );
}


function skMagnettascheDescription(
    $product,
    string $name
): string {

    $base =
        skBase(
            $name
        );

    if (
        stripos(
            $base,
            'Magnett. transp.'
        ) === 0
    ) {

        $base =
            'Magnettasche transparent';
    }

    $format =
        skFormatFromName(
            $name
        );

    $dims =
        skDimensionsFromName(
            $name
        );

    $color =
        skColorFromName(
            $name
        );

    $feature =
        skPocketFeature(
            $name
        );

    $body =
        $base;

    if (
        $format !== ''
        &&
        !skTextContainsFormat(
            $body,
            $format
        )
    ) {

        $body .=
            ', '
            . $format;
    }

    if ($dims !== '') {

        $body .=
            ', '
            . $dims;
    }

    if (
        $feature !== ''
        &&
        mb_stripos(
            $body,
            $feature
        ) === false
    ) {

        $body .=
            ', '
            . $feature;
    }

    if (
        $color !== ''
        &&
        mb_stripos(
            $body,
            $color
        ) === false
    ) {

        $body .=
            ', '
            . $color;
    }

    return
        skFinishDescription(
            $body,
            skCta(
                $product
            )
        );
}


function skWertstromTitle(
    $product,
    string $name
): string {

    $base =
        skBase(
            $name
        );

    $format =
        skFormatFromName(
            $name
        );

    $cores = [];

    if (
        $format !== ''
        &&
        !skTextContainsFormat(
            $base,
            $format
        )
    ) {

        $cores[] =
            $base
            . ' '
            . $format;
    }

    $cores[] =
        $base;

    return
        skChooseTitle(
            $cores
        );
}


function skWertstromDescription(
    $product,
    string $name
): string {

    $base =
        skBase(
            $name
        );

    $format =
        skFormatFromName(
            $name
        );

    $body =
        $base;

    if (
        $format !== ''
        &&
        !skTextContainsFormat(
            $body,
            $format
        )
    ) {

        $body .=
            ', '
            . $format;
    }

    return
        skFinishDescription(
            $body,
            skCta(
                $product
            )
        );
}


function skSchutzstreifenTitle(
    $product,
    string $name
): string {

    $b =
        skNameWidth(
            $name
        );

    $h =
        skNameHeight(
            $name
        );

    $cores = [];

    if (
        $b !== ''
        &&
        $h !== ''
    ) {

        $cores[] =
            'Schutzstreifen Etikettenleiste '
            . $b
            . '×'
            . $h;
    }

    if ($h !== '') {

        $cores[] =
            'Schutzstreifen Etikettenleiste '
            . $h
            . ' mm';
    }

    $cores[] =
        'Schutzstreifen Etikettenleiste';

    return
        skChoosePriorityTitle(
            $cores
        );
}


function skBeschriftungsbogenTitle(
    $product,
    string $name
): string {

    $format =
        skFormatFromName(
            $name
        );

    $color =
        skColorFromName(
            $name
        );

    $cores = [];

    $root =
        'Beschriftungsbogen Magnettaschen';

    if (
        $format !== ''
        &&
        $color !== ''
    ) {

        $cores[] =
            $root
            . ' '
            . $format
            . ' '
            . $color;
    }

    if ($format !== '') {

        $cores[] =
            $root
            . ' '
            . $format;
    }

    if ($color !== '') {

        $cores[] =
            $root
            . ' '
            . $color;
    }

    $cores[] =
        $root;

    return
        skChoosePriorityTitle(
            $cores
        );
}


function skProspektboxTitle(
    $product,
    string $name
): string {

    $variant =
        skVariantFeatureFromName(
            $name
        );

    $format =
        skFormatFromName(
            $name
        );

    if (
        preg_match(
            '/DIN\s*A6\s*quer\s*\/\s*DIN\s*lang/iu',
            $name
        )
    ) {

        $format =
            'A6 quer/DIN lang';
    }

    $cores = [];

    if (
        $format !== ''
        &&
        $variant !== ''
    ) {

        $cores[] =
            'Prospektbox '
            . $format
            . ' '
            . $variant;
    }

    if ($format !== '') {

        $cores[] =
            'Prospektbox '
            . $format;
    }

    if ($variant !== '') {

        $cores[] =
            'Prospektbox '
            . $variant;
    }

    $cores[] =
        'Prospektbox';

    return
        skChoosePriorityTitle(
            $cores
        );
}


function skSherpaTitle(
    $product,
    string $name
): string {

    $color =
        skColorFromName(
            $name
        );

    $format =
        skFormatFromName(
            $name
        );

    $cores = [];

    if (
        stripos(
            $name,
            'Sichttafel'
        ) !== false
    ) {

        if (
            $format !== ''
            &&
            $color !== ''
        ) {

            $cores[] =
                'SHERPA® Sichttafel '
                . $format
                . ' '
                . $color;
        }

        if ($format !== '') {

            $cores[] =
                'SHERPA® Sichttafel '
                . $format;
        }

        if ($color !== '') {

            $cores[] =
                'SHERPA® Sichttafel '
                . $color;
        }

        $cores[] =
            'SHERPA® Sichttafel';

    } elseif (
        stripos(
            $name,
            'Wandhalter'
        ) !== false
    ) {

        $cores[] =
            'SHERPA® Wandhalter Sichttafeln';

    } else {

        $cores[] =
            skBase(
                $name
            );
    }

    return
        skChoosePriorityTitle(
            $cores
        );
}


function skLasthebemagnetTitle(
    $product,
    string $name
): string {

    $cores = [];

    if (
        stripos(
            $name,
            'Produktion'
        ) !== false
        &&
        stripos(
            $name,
            'Logistik'
        ) !== false
    ) {

        $cores[] =
            'Lasthebemagnet Produktion & Logistik';
    }

    $force =
        skForceFromName(
            $name
        );

    if ($force !== '') {

        $cores[] =
            'Lasthebemagnet '
            . $force;
    }

    $cores[] =
        'Lasthebemagnet';

    return
        skChoosePriorityTitle(
            $cores
        );
}


/**
 * ============================================================
 * V32 - WHITEBOARDS
 * ============================================================
 */

function skWhiteboardSize(
    string $name
): string {

    if (
        preg_match(
            '/(\d+(?:[.,]\d+)?)'
            . '\s*[x×]\s*'
            . '(\d+(?:[.,]\d+)?)'
            . '\s*cm\b/iu',
            $name,
            $m
        )
    ) {

        return
            skNameNumber(
                $m[1]
            )
            . '×'
            . skNameNumber(
                $m[2]
            );
    }

    if (
        preg_match(
            '/-'
            . '(\d+(?:[.,]\d+)?)'
            . '\s*[x×]\s*'
            . '(\d+(?:[.,]\d+)?)'
            . '(?:-|$)/u',
            $name,
            $m
        )
    ) {

        return
            skNameNumber(
                $m[1]
            )
            . '×'
            . skNameNumber(
                $m[2]
            );
    }

    return '';
}


function skWhiteboardMaterial(
    string $name
): string {

    if (
        stripos(
            $name,
            'Keramik'
        ) !== false
    ) {
        return 'Keramik';
    }

    if (
        stripos(
            $name,
            'lackierter Stahl'
        ) !== false
    ) {
        return 'Stahl';
    }

    return '';
}


function skWhiteboardFrameV32(
    string $name
): string {

    $frame =
        skFrameFeature(
            $name
        );

    if ($frame !== '') {
        return $frame;
    }

    /**
     * Virtuelle Varianten:
     * Classic Whiteboards-Keramik-120 x 400-Schwarz
     */
    if (
        preg_match(
            '/-Schwarz\s*$/iu',
            $name
        )
    ) {
        return 'Rahmen schwarz';
    }

    if (
        preg_match(
            '/-Aluminium\s*$/iu',
            $name
        )
    ) {
        return 'Rahmen Aluminium';
    }

    return '';
}


function skWhiteboardSurfaceColor(
    string $name
): string {

    /**
     * Bei virtuellen Varianten ist -Schwarz meist die
     * Rahmenausführung und nicht die Whiteboardfläche.
     */
    if (
        preg_match(
            '/-Schwarz\s*$/iu',
            $name
        )
        ||
        preg_match(
            '/-Aluminium\s*$/iu',
            $name
        )
    ) {

        if (
            stripos(
                $name,
                'weiß'
            ) !== false
        ) {
            return 'weiß';
        }

        return '';
    }

    if (
        stripos(
            $name,
            'weiß'
        ) !== false
    ) {
        return 'weiß';
    }

    return '';
}


function skIsClassicWhiteboard(
    string $name
): bool {

    return
        stripos(
            $name,
            'Classic Whiteboard'
        ) !== false;
}


function skWhiteboardTitle(
    $product,
    string $name
): string {

    if (
        !skIsClassicWhiteboard(
            $name
        )
    ) {

        $base =
            skBase(
                $name
            );

        $frame =
            skFrameFeature(
                $name
            );

        $variant =
            skVariantFeatureFromName(
                $name
            );

        $color =
            skColorFromName(
                $name
            );

        $cores = [];

        if (
            $frame !== ''
            &&
            stripos(
                $base,
                $frame
            ) === false
        ) {

            $cores[] =
                $base
                . ' '
                . $frame;
        }

        if (
            $variant !== ''
            &&
            $variant !== 'Stahl'
            &&
            stripos(
                $base,
                $variant
            ) === false
        ) {

            $cores[] =
                $base
                . ' '
                . $variant;
        }

        if (
            $color !== ''
            &&
            stripos(
                $base,
                $color
            ) === false
        ) {

            $cores[] =
                $base
                . ' '
                . $color;
        }

        if (
            $variant === 'Stahl'
            &&
            stripos(
                $base,
                'Stahl'
            ) === false
        ) {

            $cores[] =
                $base
                . ' Stahl';
        }

        $cores[] =
            $base;

        return
            skChoosePriorityTitle(
                $cores
            );
    }

    $size =
        skWhiteboardSize(
            $name
        );

    $material =
        skWhiteboardMaterial(
            $name
        );

    $frame =
        skWhiteboardFrameV32(
            $name
        );

    $color =
        skWhiteboardSurfaceColor(
            $name
        );

    /**
     * "Classic Whiteboard" statt "Classic Whiteboards":
     * kürzer und verhindert unnötige 66-83-Zeichen-Titel.
     */
    $root =
        'Classic Whiteboard';

    $cores = [];

    if (
        $size !== ''
        &&
        $material !== ''
        &&
        $frame !== ''
    ) {

        $cores[] =
            $root
            . ' '
            . $size
            . ' '
            . $material
            . ' '
            . $frame;
    }

    if (
        $size !== ''
        &&
        $frame !== ''
    ) {

        $cores[] =
            $root
            . ' '
            . $size
            . ' '
            . $frame;
    }

    if (
        $size !== ''
        &&
        $material !== ''
        &&
        $color !== ''
    ) {

        $cores[] =
            $root
            . ' '
            . $size
            . ' '
            . $material
            . ' '
            . $color;
    }

    if (
        $size !== ''
        &&
        $material !== ''
    ) {

        $cores[] =
            $root
            . ' '
            . $size
            . ' '
            . $material;
    }

    if (
        $size !== ''
        &&
        $color !== ''
    ) {

        $cores[] =
            $root
            . ' '
            . $size
            . ' '
            . $color;
    }

    if ($size !== '') {

        $cores[] =
            $root
            . ' '
            . $size;
    }

    if (
        $material !== ''
        &&
        $frame !== ''
    ) {

        $cores[] =
            $root
            . ' '
            . $material
            . ' '
            . $frame;
    }

    $cores[] =
        $root;

    return
        skChoosePriorityTitle(
            $cores
        );
}


function skWhiteboardDescription(
    $product,
    string $name
): string {

    if (
        !skIsClassicWhiteboard(
            $name
        )
    ) {

        $body =
            skBase(
                $name
            );

        $dims =
            skDimensionsFromName(
                $name
            );

        $color =
            skColorFromName(
                $name
            );

        $variant =
            skVariantFeatureFromName(
                $name
            );

        $frame =
            skFrameFeature(
                $name
            );

        if (
            $dims !== ''
            &&
            mb_stripos(
                $body,
                $dims
            ) === false
        ) {

            $body .=
                ', '
                . $dims;
        }

        if (
            $color !== ''
            &&
            mb_stripos(
                $body,
                $color
            ) === false
        ) {

            $body .=
                ', '
                . $color;
        }

        if (
            $variant !== ''
            &&
            mb_stripos(
                $body,
                $variant
            ) === false
        ) {

            $body .=
                ', '
                . $variant;
        }

        if (
            $frame !== ''
            &&
            mb_stripos(
                $body,
                $frame
            ) === false
        ) {

            $body .=
                ', '
                . $frame;
        }

        return
            skFinishDescription(
                $body,
                skCta(
                    $product
                )
            );
    }

    $size =
        skWhiteboardSize(
            $name
        );

    $material =
        skWhiteboardMaterial(
            $name
        );

    $frame =
        skWhiteboardFrameV32(
            $name
        );

    $color =
        skWhiteboardSurfaceColor(
            $name
        );

    $body =
        'Classic Whiteboard';

    if ($size !== '') {

        $body .=
            ', '
            . str_replace(
                '×',
                ' × ',
                $size
            )
            . ' cm';
    }

    if ($material !== '') {

        $body .=
            ', '
            . $material;
    }

    if ($color !== '') {

        $body .=
            ', '
            . $color;
    }

    if ($frame !== '') {

        $body .=
            ', '
            . $frame;
    }

    return
        skFinishDescription(
            $body,
            skCta(
                $product
            )
        );
}


/**
 * ============================================================
 * V32 - PLATTENMAGNETE
 * ============================================================
 */

function skIsPlattenmagnet(
    string $name
): bool {

    return
        stripos(
            $name,
            'Plattenmagnet'
        ) !== false;
}


function skPlattenmagnetTitle(
    $product,
    string $name
): string {

    $material =
        skMaterial(
            $product,
            $name
        );

    $dims =
        skDimensionsFromName(
            $name
        );

    $compactDims =
        $dims !== ''
        ?
        skCompactDims(
            $dims
        )
        :
        '';

    $cores = [];

    if (
        $material !== ''
        &&
        $compactDims !== ''
    ) {

        $cores[] =
            $material
            . ' Plattenmagnet '
            . $compactDims;
    }

    if ($compactDims !== '') {

        $cores[] =
            'Plattenmagnet '
            . $compactDims;
    }

    if ($material !== '') {

        $cores[] =
            $material
            . ' Plattenmagnet';
    }

    $cores[] =
        'Plattenmagnet';

    return
        skChoosePriorityTitle(
            $cores
        );
}


function skPlattenmagnetDescription(
    $product,
    string $name
): string {

    $material =
        skMaterial(
            $product,
            $name
        );

    $dims =
        skDimensionsFromName(
            $name
        );

    $body =
        'Plattenmagnet';

    if ($material !== '') {

        $body .=
            ' aus '
            . $material;
    }

    if ($dims !== '') {

        $body .=
            ', '
            . $dims;
    }

    return
        skFinishDescription(
            $body,
            skCta(
                $product
            )
        );
}


/**
 * ============================================================
 * BUILD TITLE
 * ============================================================
 */


/**
 * V33: Technische Merkmale für vier Produktgruppen.
 */

function skV38Core($product, string $name, string $family): string
{
    $core = '';
    $d = skNameDiameter($name);
    $l = skNameLength($name);
    $b = skNameWidth($name);
    $h = skNameHeight($name);
    $color = skColorFromName($name);

    if ($family === 'sherpa'
        && preg_match('/für\s+(\d+)\s+Sichttafeln/iu', $name, $m)) {
        $core = 'SHERPA® Halter ' . $m[1] . ' Sichttafeln';
        if ($color !== '') $core .= ' ' . $color;
    }

    if ($family === 'schutzstreifen' && $b !== '' && $h !== '') {
        $core = 'Schutzstreifen Etikettenleisten ' . $b . '×' . $h;
    }

    if ($family === 'werkzeughalter' && $l !== '' && $h !== '') {
        $core = 'Werkzeughalter ' . $l . '×' . $h;
        if (mb_stripos($name, 'Holzgehäuse') !== false) {
            $core .= ' Holz';
        } elseif (mb_stripos($name, 'Kunststoffgehäuse') !== false) {
            $core .= ' Kunststoff';
        }
    }

    if ($family === 'magnettasche'
        && preg_match('/\bA\s*([345])\s*(hoch|quer)/iu', $name, $m)) {
        $core = 'Magnettasche A' . $m[1] . ' ' . mb_strtolower($m[2]);
        if (mb_stripos($name, 'Zipp') !== false) $core .= ' Zipp';
    }

    if ($family === 'magnetsymbol'
        && mb_stripos($name, 'Wolke') !== false) {
        $core = 'Magnetsymbol Wolke';
        if ($b !== '' && $h !== '') $core .= ' ' . $b . '×' . $h;
        if (mb_stripos($name, '5-farbig') !== false) {
            $core .= ' 5-farbig';
        } elseif (mb_stripos($name, 'leuchtgelb') !== false) {
            $core .= ' leuchtgelb';
        }
    }

    if ($family === 'alnico' && mb_stripos($name, 'Stabmagnet') !== false) {
        if (mb_stripos($name, 'rechteckig') !== false) {
            $core = 'AlNiCo Stabmagnet rechteckig';
        } elseif (mb_stripos($name, 'rund') !== false) {
            $core = 'AlNiCo Stabmagnet rund';
        }
    }

    if ($family === 'metallscheibe') {
        if (mb_stripos($name, 'Anschlagkante') !== false) {
            $core = 'Metallscheibe Bohrung Anschlagkante';
        } elseif (mb_stripos($name, 'selbstklebend') !== false) {
            $core = 'Metallscheiben selbstklebend';
        } elseif (mb_stripos($name, 'Bohrung') !== false) {
            $core = 'Metallscheibe mit Bohrung';
        }
    }

    if ($family === 'lasthebemagnet') {
        if (preg_match('/MaxX\s+(\d+)/iu', $name, $m)) {
            $core = 'Lasthebemagnet MaxX ' . $m[1];
        } elseif (mb_stripos($name, 'dünnwandige') !== false) {
            $core = 'Lasthebemagnete für dünnwandige Teile';
        }
    }

    if ($family === 'whiteboard'
        && preg_match(
            '/Classic Whiteboards-(Keramik|Lackierter Stahl)-(\d+)\s*x\s*(\d+)-(\w+)/iu',
            $name,
            $m
        )) {
        $surface = mb_strtolower($m[1]) === 'keramik' ? 'Keramik' : 'Stahl';
        $core = 'Classic Whiteboard '
            . $m[2] . '×' . $m[3] . ' '
            . $surface . ' ' . mb_strtolower($m[4]);
    }

    if ($family === 'graviflex'
        && preg_match('/4-fach Ringbuchmechanik\s+D25/iu', $name)
        && $d !== '') {
        $core = 'GraviFlex® Ringbuch 4-fach D25 Ø' . $d;
        if ($color !== '') $core .= ' ' . $color;
    }

    if ($family === 'magnetsystem'
        && mb_stripos($name, 'Senkung') !== false
        && mb_stripos($name, 'VA') !== false
        && $d !== '' && $l !== '') {
        $core = 'Magnetsystem Senkung Ø' . $d . '×' . $l . ' VA';
    }

    if ($family === 'ferrit'
        && mb_stripos($name, 'Kegelgriff') !== false) {
        $core = 'Ferritmagnet mit Kegelgriff';
    }

    if ($family === 'ferropad'
        && mb_stripos($name, 'Schaumkleber') !== false
        && $b !== '' && $h !== '') {
        $core = 'FerroPad® ' . $b . '×' . $h . ' Schaumkleber';
        if ($color !== ''
            && mb_strlen(skTitleFromCore($core . ' ' . $color)) <= 65) {
            $core .= ' ' . $color;
        }
    }

    if ($family === 'prospektbox'
        && mb_stripos($name, 'Visitenkarten quer') !== false) {
        $core = 'Prospektbox Visitenkarten quer';
        if ($b !== '' && $h !== '') $core .= ' ' . $b . '×' . $h;
        if (mb_stripos($name, 'selbstklebend') !== false) {
            $core .= ' selbstklebend';
        }
    }

    if ($family === 'dekorationsmagnet'
        && mb_stripos($name, 'Senkung') !== false
        && $d !== '' && $h !== '') {
        $core = 'Dekorationsmagnet Senkung Ø' . $d . '×' . $h;
        if ($color !== '') $core .= ' ' . $color;
    }

    return $core !== ''
        && mb_strlen(skTitleFromCore($core)) <= 65
        ? $core : '';
}

function skV38Description($product, string $name, string $family): string
{

    // V39: Vorhandene Variantenmerkmale nicht verlieren.
    if ($family === 'magnettasche') {
        if (preg_match('/\b(?:DIN\s*)?A\s*([345])\s*(hoch|quer)/iu', $name, $m)) {
            $body = 'Magnettasche DIN A' . $m[1] . ' ' . mb_strtolower($m[2]);

            if (mb_stripos($name, 'transparent') !== false
                || preg_match('/\btransp\./iu', $name)) {
                $body .= ', transparent';
            }
            if (mb_stripos($name, 'U-Form') !== false) {
                $body .= ', U-Form';
            }
            if (mb_stripos($name, 'Ausschnitt') !== false) {
                $body .= ', mit Ausschnitt';
            }
            if (mb_stripos($name, 'Zipp') !== false) {
                $body .= ', mit Zipp-Verschluss';
            }

            $w = skNameWidth($name);
            $h = skNameHeight($name);
            if ($w !== '' && $h !== '') {
                $body .= ', ' . $w . ' × ' . $h . ' mm';
            }

            return skFinishDescription($body, skCta($product));
        }
    }

    if ($family === 'magnetsymbol'
        && mb_stripos($name, 'Wolke') !== false) {
        $body = 'Magnetsymbol Wolke';
        $w = skNameWidth($name);
        $h = skNameHeight($name);

        if ($w !== '' && $h !== '') {
            $body .= ', ' . $w . ' × ' . $h . ' mm';
        }

        if (mb_stripos($name, '5-farbig') !== false) {
            $body .= ', 5-farbig sortiert';
        } else {
            $color = skColorFromName($name);

            if ($color === ''
                && mb_stripos($name, 'leuchtgelb') !== false) {
                $color = 'leuchtgelb';
            }

            if ($color !== '') {
                $body .= ', ' . $color;
            }
        }

        return skFinishDescription($body, skCta($product));
    }

    if ($family === 'neodym'
        && mb_stripos($name, 'Kegelmagnet') !== false
        && mb_stripos($name, 'Öse') !== false) {
        $body = 'Kegelmagnet aus Neodym mit Öse';
        $dims = skDimensionsFromName($name);

        if ($dims !== '') {
            $body .= ', ' . $dims;
        }

        $color = skColorFromName($name);
        if ($color !== '') {
            $body .= ', ' . $color;
        }

        return skFinishDescription($body, skCta($product));
    }

    $body = '';
    $l = skNameLength($name);
    $b = skNameWidth($name);
    $h = skNameHeight($name);

    if ($family === 'werkzeughalter' && $l !== '' && $h !== '') {
        $body = 'Werkzeughalter, ' . $l . ' × ' . $h . ' mm';
        if (mb_stripos($name, 'Holzgehäuse') !== false) {
            $body .= ', Holzgehäuse';
        } elseif (mb_stripos($name, 'Kunststoffgehäuse') !== false) {
            $body .= ', Kunststoffgehäuse';
        }
    }

    if ($family === 'magnettasche'
        && preg_match('/\bA\s*([345])\s*(hoch|quer)/iu', $name, $m)) {
        $body = 'Magnettasche, DIN A' . $m[1]
            . ' ' . mb_strtolower($m[2]);
        if (mb_stripos($name, 'Zipp') !== false) {
            $body .= ', mit Zipp-Verschluss';
        }
    }

    if ($family === 'magnetsymbol'
        && mb_stripos($name, 'Wolke') !== false) {
        $body = 'Magnetsymbol Wolke';
        if ($b !== '' && $h !== '') {
            $body .= ', ' . $b . ' × ' . $h . ' mm';
        }
        if (mb_stripos($name, '5-farbig') !== false) {
            $body .= ', 5-farbig sortiert';
        } elseif (mb_stripos($name, 'leuchtgelb') !== false) {
            $body .= ', leuchtgelb';
        }
    }

    if ($family === 'alnico' && mb_stripos($name, 'Stabmagnet') !== false) {
        if (mb_stripos($name, 'rechteckig') !== false) {
            $body = 'Rechteckiger Stabmagnet aus AlNiCo';
        } elseif (mb_stripos($name, 'rund') !== false) {
            $body = 'Runder Stabmagnet aus AlNiCo';
        }
    }

    if ($family === 'neodym'
        && mb_stripos($name, 'Kegelmagnet') !== false
        && mb_stripos($name, 'Öse') !== false) {
        $body = 'Kegelmagnet aus Neodym mit Öse';
        $dims = skDimensionsFromName($name);
        if ($dims !== '') $body .= ', ' . $dims;
    }

    if ($family === 'sensorfolie'
        && mb_stripos($name, 'Polwechsel') !== false) {
        $body = 'Sensorfolie zur Anzeige von Polwechsel und Magnetisierungsart';
    }

    if ($family === 'wendemagnet'
        && mb_stripos($name, 'rot/grün') !== false) {
        $body = 'Wendemagnet rot/grün';
        if (preg_match('/Ø\s*(\d+(?:[.,]\d+)?)\s*x\s*(\d+(?:[.,]\d+)?)/iu', $name, $m)) {
            $body .= ', Ø ' . $m[1] . ' × ' . $m[2] . ' mm';
        }
    }

    if ($family === 'reinigungszubehoer'
        && mb_stripos($name, 'Reinigungsspray') !== false) {
        $body = 'Reinigungsspray für die Reinigung';
    }

    if ($family === 'dekorationsmagnet'
        && $l !== '' && $b !== '' && $h !== '') {
        $material = skMaterial($product, $name);
        $body = 'Dekorationsmagnet';
        if ($material !== '') $body .= ' aus ' . $material;
        $body .= ', ' . $l . ' × ' . $b . ' × ' . $h . ' mm';
    }

    return $body !== ''
        ? skFinishDescription($body, skCta($product))
        : '';
}
function skV33FocusCore($product, string $name, string $family): string
{

    // V36: Magnetpfeile nach Richtung und Farbe
    if ($family === 'magnetpfeil') {
        $base = skBase($name);
        $direction = '';

        if (mb_stripos($name, 'nach links') !== false) {
            $direction = 'links';
        } elseif (mb_stripos($name, 'nach rechts') !== false) {
            $direction = 'rechts';
        }

        if ($direction !== '') {
            $core = $base . ' ' . $direction;
            $color = skColorFromName($name);

            if ($color !== '') $core .= ' ' . $color;

            if (mb_strlen(skTitleFromCore($core)) <= 65) {
                return $core;
            }
        }
    }


    // V35: Magnetfolie mit und ohne Raster, kompakte Titles
    if ($family === 'magnetfolie'
        && mb_stripos($name, 'Beschreibbare Magnetfolie') !== false) {

        $b = skNameWidth($name);
        $h = skNameHeight($name);

        if ($b !== '' && $h !== '') {
            $core = 'Magnetfolie ' . $b . '×' . $h;

            if (mb_stripos($name, 'ohne Raster') !== false) {
                $core .= ' ohne Raster';
            } elseif (preg_match('/mit Raster\s*(\d+)\s*[x×]\s*(\d+)/iu', $name, $m)) {
                $core .= ' Raster ' . $m[1] . '×' . $m[2];
            } else {
                $core = '';
            }

            if ($core !== ''
                && mb_strlen(skTitleFromCore($core)) <= 65) {
                return $core;
            }
        }
    }

    // V35: Gummierte Magnetsysteme mit Aussengewinde
    if ($family === 'magnetsystem'
        && skIsRubberMagnetsystem($name)
        && mb_stripos($name, 'Außengewinde') !== false) {

        $d = skNameDiameter($name);
        $l = skNameLength($name);
        $thread = skCompactThread(skThreadFromName($name));
        $color = skColorFromName($name);

        if ($d !== '' && $l !== '') {
            $base = 'Magnetsystem Außengew. Ø' . $d . '×' . $l;

            $options = [
                $base . ($thread !== '' ? ' ' . $thread : '')
                      . ($color !== '' ? ' ' . $color : ''),
                $base . ($color !== '' ? ' ' . $color : ''),
                $base . ($thread !== '' ? ' ' . $thread : ''),
                $base
            ];

            foreach ($options as $candidate) {
                if (mb_strlen(skTitleFromCore($candidate)) <= 65) {
                    return $candidate;
                }
            }
        }
    }

    // V35: Weitere eindeutig benannte GraviFlex-Varianten
    if ($family === 'graviflex') {
        $feature = '';

        if (mb_stripos($name, 'Kabelbinder') !== false) {
            $feature = 'Kabelbinder';
        } elseif (mb_stripos($name, 'Gewindezapfen') !== false) {
            $feature = 'Gewindezapfen';
        } elseif (mb_stripos($name, 'Bohrung') !== false
            && mb_stripos($name, 'Senkung') === false) {
            $feature = 'mit Bohrung';
        }

        if ($feature !== '') {
            $core = 'GraviFlex® ' . $feature;
            $thread = skCompactThread(skThreadFromName($name));

            if ($thread !== ''
                && mb_strlen(skTitleFromCore($core . ' ' . $thread)) <= 65) {
                $core .= ' ' . $thread;
            }

            return $core;
        }
    }


    // V34: Gummierte Magnetsysteme mit Innengewinde
    if ($family === 'magnetsystem'
        && skIsRubberMagnetsystem($name)
        && mb_stripos($name, 'Innengewinde') !== false) {

        $d = skNameDiameter($name);
        $l = skNameLength($name);
        $thread = skCompactThread(skThreadFromName($name));
        $color = skColorFromName($name);

        if ($d !== '' && $l !== '') {
            $core = 'Magnetsystem gummiert Ø' . $d . '×' . $l;

            if ($thread !== '') $core .= ' ' . $thread;
            if ($color !== '') $core .= ' ' . $color;

            if (mb_strlen(skTitleFromCore($core)) <= 65) {
                return $core;
            }

            return 'Magnetsystem Innengew. Ø' . $d . '×' . $l
                . ($thread !== '' ? ' ' . $thread : '')
                . ($color !== '' ? ' ' . $color : '');
        }
    }

    // V34: Magnetsysteme mit Senkung und eindeutigem Mass
    if ($family === 'magnetsystem'
        && !skIsRubberMagnetsystem($name)
        && mb_stripos($name, 'Senkung') !== false) {

        $d = skNameDiameter($name);
        $l = skNameLength($name);
        $inner = skInnerDiameter($name);
        $material = skMaterial($product, $name);

        if ($d !== '' && $l !== '') {
            $core = ($material !== '' ? $material . ' ' : '')
                . 'Magnetsystem Senkung Ø' . $d . '×' . $l;

            if ($inner !== '') $core .= '/' . $inner;

            if (mb_strlen(skTitleFromCore($core)) <= 65) {
                return $core;
            }
        }
    }

    // V34: GraviFlex nach Ausfuehrung, Mass und Farbe
    if ($family === 'graviflex') {
        $feature = '';

        if (preg_match('/(Doppelgriff|Doppelhaken|Vierfachhaken)/iu', $name, $m)) {
            $feature = $m[1];
        } elseif (preg_match('/\b([24])\s*-\s*fach\s+Ringbuchmechanik/iu', $name, $m)) {
            $feature = 'Ringbuch ' . $m[1] . '-fach';
        }

        if ($feature !== '') {
            $core = 'GraviFlex® ' . $feature;
            $width = skNameWidth($name);
            $color = skColorFromName($name);

            if ($width !== '') $core .= ' ' . $width;
            if ($color !== '') $core .= ' ' . $color;

            if (mb_strlen(skTitleFromCore($core)) <= 65) {
                return $core;
            }
        }
    }

    // V34: Beschreibbare Magnetfolie mit/ohne Raster
    if ($family === 'magnetfolie'
        && mb_stripos($name, 'Beschreibbare Magnetfolie') !== false) {

        $raster = '';

        if (mb_stripos($name, 'ohne Raster') !== false) {
            $raster = 'ohne Raster';
        } elseif (preg_match('/mit Raster\s*(\d+)\s*[x×]\s*(\d+)/iu', $name, $m)) {
            $raster = 'Raster ' . $m[1] . '×' . $m[2];
        }

        if ($raster !== '') {
            $b = skNameWidth($name);
            $h = skNameHeight($name);

            if ($b !== '' && $h !== '') {
                return 'Magnetfolie beschreibbar '
                    . $b . '×' . $h . ' ' . $raster;
            }
        }
    }

    $d = skNameDiameter($name);
    $l = skNameLength($name);
    $b = skNameWidth($name);
    $thickness = skThicknessFromName($name);
    $color = skColorFromName($name);
    $thread = skCompactThread(skThreadFromName($name));

    if ($family === 'magnetsystem'
        && skIsRubberMagnetsystem($name)
        && mb_stripos($name, 'Gewindebuchse') !== false
        && $d !== '' && $l !== '') {

        $core = 'Magnetsystem gummiert Ø' . $d . '×' . $l;

        if ($thread !== '') $core .= ' ' . $thread;

        if ($color !== '' && mb_strlen(skTitleFromCore($core . ' ' . $color)) <= 65) {
            $core .= ' ' . $color;
        }

        return $core;
    }

    if ($family === 'magnetfilterstab' && $d !== '' && $l !== '') {
        $material = skMaterial($product, $name);
        $core = 'Magnetfilterstab Ø' . $d . '×' . $l;

        if ($material !== '') $core .= ' ' . $material;

        if ($thread !== '' && mb_strlen(skTitleFromCore($core . ' ' . $thread)) <= 65) {
            $core .= ' ' . $thread;
        }

        return $core;
    }

    if ($family === 'graviflex'
        && preg_match('/(Doppelgriff|Doppelhaken|Vierfachhaken|Ringbuchmechanik(?:\s+4D-\d+)?)/iu', $name, $m)) {

        $core = 'GraviFlex® ' . $m[1];
        $size = $b !== '' ? $b : skNameHeight($name);

        if ($size !== '') $core .= ' ' . $size . ' mm';

        return $core;
    }

    if ($family === 'magnetgummi' && $thickness !== ''
        && preg_match('/Magnetgummi\s+(\d+)/iu', $name, $m)) {

        $core = 'Magnetgummi ' . $m[1] . ', ' . $thickness . ' mm';

        if (preg_match('/\bTyp\s+([A-Z])\b/iu', $name, $t)) {
            $core .= ' Typ ' . strtoupper($t[1]);
        }

        return $core;
    }

    return '';
}

function skV33FocusDescription($product, string $name, string $family): string
{

    // V36: Magnetpfeile mit eindeutiger Zeigerichtung
    if ($family === 'magnetpfeil') {
        $direction = '';

        if (mb_stripos($name, 'nach links') !== false) {
            $direction = 'links';
        } elseif (mb_stripos($name, 'nach rechts') !== false) {
            $direction = 'rechts';
        }

        if ($direction !== '') {
            $body = skBase($name) . ', Spitze nach ' . $direction;
            $color = skColorFromName($name);

            if ($color !== '') $body .= ', ' . $color;

            return skFinishDescription($body, skCta($product));
        }
    }


    // V35: Eindeutige GraviFlex-Ausfuehrungen beschreiben
    if ($family === 'graviflex') {
        $feature = '';

        if (mb_stripos($name, 'Kabelbinder') !== false) {
            $feature = 'für Kabelbinder';
        } elseif (mb_stripos($name, 'Gewindezapfen') !== false) {
            $feature = 'mit Gewindezapfen';
        } elseif (mb_stripos($name, 'Bohrung') !== false
            && mb_stripos($name, 'Senkung') === false) {
            $feature = 'mit Bohrung';
        }

        if ($feature !== '') {
            $body = 'GraviFlex® Magnet ' . $feature;
            $material = skMaterial($product, $name);
            $thread = skThreadFromName($name);
            $color = skColorFromName($name);

            if ($material !== '') $body .= ', ' . $material;
            if ($thread !== '') $body .= ', ' . $thread;
            if ($color !== '') $body .= ', ' . $color;

            return skFinishDescription($body, skCta($product));
        }
    }


    // V34: GraviFlex Descriptions nach Farbe und Ausfuehrung
    if ($family === 'graviflex') {
        $feature = '';

        if (preg_match('/(Doppelgriff|Doppelhaken|Vierfachhaken)/iu', $name, $m)) {
            $feature = $m[1];
        } elseif (preg_match('/\b([24])\s*-\s*fach\s+Ringbuchmechanik/iu', $name, $m)) {
            $feature = $m[1] . '-fach Ringbuchmechanik';
        }

        if ($feature !== '') {
            $body = 'GraviFlex® mit ' . $feature;
            $b = skNameWidth($name);
            $h = skNameHeight($name);
            $color = skColorFromName($name);

            if ($b !== '') $body .= ', Breite ' . $b . ' mm';
            if ($h !== '') $body .= ', Höhe ' . $h . ' mm';
            if ($color !== '') $body .= ', ' . $color;
            if (mb_stripos($name, 'gummiert') !== false) {
                $body .= ', gummiert';
            }

            return skFinishDescription($body, skCta($product));
        }
    }

    // V34: Raster-Unterschied auch in der Description
    if ($family === 'magnetfolie'
        && mb_stripos($name, 'Beschreibbare Magnetfolie') !== false) {

        $raster = '';

        if (mb_stripos($name, 'ohne Raster') !== false) {
            $raster = 'ohne Raster';
        } elseif (preg_match('/mit Raster\s*(\d+)\s*[x×]\s*(\d+)/iu', $name, $m)) {
            $raster = 'mit Raster ' . $m[1] . '×' . $m[2] . ' mm';
        }

        if ($raster !== '') {
            $body = 'Beschreibbare Magnetfolie';
            $b = skNameWidth($name);
            $h = skNameHeight($name);

            if ($b !== '' && $h !== '') {
                $body .= ', ' . $b . ' × ' . $h . ' mm';
            }

            $body .= ', ' . $raster;

            return skFinishDescription($body, skCta($product));
        }
    }

    if (skV33FocusCore($product, $name, $family) === '') return '';

    $d = skNameDiameter($name);
    $l = skNameLength($name);
    $b = skNameWidth($name);
    $thickness = skThicknessFromName($name);

    if ($family === 'magnetfilterstab') {
        $body = 'Magnetfilterstab, Ø ' . $d . ' × ' . $l . ' mm';
        $material = skMaterial($product, $name);

        if ($material !== '') $body .= ', ' . $material;

        $thread = skThreadFromName($name);
        if ($thread !== '') $body .= ', Gewinde ' . $thread;

        return skFinishDescription($body, skCta($product));
    }

    if ($family === 'graviflex') {
        preg_match('/(Doppelgriff|Doppelhaken|Vierfachhaken|Ringbuchmechanik(?:\s+4D-\d+)?)/iu', $name, $m);

        $body = 'GraviFlex® mit ' . $m[1];

        if ($b !== '') $body .= ', Breite ' . $b . ' mm';
        elseif (skNameHeight($name) !== '') {
            $body .= ', Höhe ' . skNameHeight($name) . ' mm';
        }

        return skFinishDescription($body, skCta($product));
    }

    if ($family === 'magnetgummi') {
        preg_match('/Magnetgummi\s+(\d+)/iu', $name, $m);
        $body = 'Magnetgummi ' . $m[1] . ', Stärke ' . $thickness . ' mm';

        if (preg_match('/\bTyp\s+([A-Z])\b/iu', $name, $t)) {
            $body .= ', Typ ' . strtoupper($t[1]);
        }

        return skFinishDescription($body, skCta($product));
    }

    return '';
}
function skBuildTitle($product): string
{
    $v = skV42Title($product);
    if ($v !== null) return skTitleFromCore($v);

    $v41 = skV41OverrideTitle($product);
    if ($v41 !== null) return skTitleFromCore($v41);

    $name =
        skNormalize(
            skClean(
                $product->getName()
            )
        );

    $family =
        skFamily(
            $product,
            $name
        );

    $v38 = skV38Core($product, $name, $family);
    if ($v38 !== '') return skTitleFromCore($v38);

$focusCore = skV33FocusCore($product, $name, $family);
    if ($focusCore !== '') return skTitleFromCore($focusCore);

    if (
        stripos(
            $name,
            'Ringmagnet'
        ) !== false
    ) {

        return
            skRingmagnetTitle(
                $product,
                $name
            );
    }

    if (
        skIsOrganisationsmagnet(
            $name
        )
    ) {

        return
            skOrganisationTitle(
                $product,
                $name
            );
    }

    if (
        skIsPlattenmagnet(
            $name
        )
    ) {

        return
            skPlattenmagnetTitle(
                $product,
                $name
            );
    }

    switch ($family) {

        case 'schutzstreifen':

            return
                skSchutzstreifenTitle(
                    $product,
                    $name
                );

        case 'beschriftungsbogen':

            return
                skBeschriftungsbogenTitle(
                    $product,
                    $name
                );

        case 'prospektbox':

            return
                skProspektboxTitle(
                    $product,
                    $name
                );

        case 'sherpa':

            return
                skSherpaTitle(
                    $product,
                    $name
                );

        case 'lasthebemagnet':

            return
                skLasthebemagnetTitle(
                    $product,
                    $name
                );

        case 'graviflex':

            return
                skGraviflexTitle(
                    $product,
                    $name
                );

        case 'magnetsystem':

            return
                skMagnetsystemTitle(
                    $product,
                    $name
                );

        case 'metallscheibe':

            return
                skMetallscheibeTitle(
                    $product,
                    $name
                );

        case 'magnetband':

            return
                skMagnetbandTitle(
                    $product,
                    $name
                );

        case 'magnetfolie':

            return
                skMagnetfolieTitle(
                    $product,
                    $name
                );

        case 'ferropad':

            return
                skFerroPadTitle(
                    $product,
                    $name
                );

        case 'magnettasche':

            return
                skMagnettascheTitle(
                    $product,
                    $name
                );

        case 'wertstrom_magnet':

            return
                skWertstromTitle(
                    $product,
                    $name
                );

        case 'whiteboard':

            return
                skWhiteboardTitle(
                    $product,
                    $name
                );
    }

    $base =
        skBase(
            $name
        );

    $material =
        skMaterial(
            $product,
            $name
        );

    $dims =
        skDimensionsFromName(
            $name
        );

    if (
        $dims === ''
        &&
        !skIsRollProduct(
            $name
        )
    ) {

        $dims =
            skDimensionsFromEav(
                $product
            );
    }

    $compactDims =
        $dims !== ''
        ?
        skCompactDims(
            $dims
        )
        :
        '';

    $format =
        skFormatFromName(
            $name
        );

    $color =
        skColorFromName(
            $name
        );

    $thread =
        skThreadFromName(
            $name
        );

    $variant =
        skVariantFeatureFromName(
            $name
        );

    $grade =
        skGradeFromName(
            $name
        );

    $surface =
        skSurfaceFeature(
            $name
        );

    if (
        in_array(
            $family,
            [
                'neodym',
                'ferrit',
                'smco',
                'alnico'
            ],
            true
        )
        &&
        $material !== ''
        &&
        stripos(
            $base,
            $material
        ) === false
    ) {

        $base =
            $material
            . ' '
            . $base;
    }

    $cores = [];

    if (
        $compactDims !== ''
        &&
        $variant !== ''
    ) {

        $cores[] =
            $base
            . ' '
            . $compactDims
            . ' '
            . $variant;
    }

    if (
        $compactDims !== ''
        &&
        $grade !== ''
        &&
        stripos(
            $grade,
            'Sm'
        ) !== 0
    ) {

        $cores[] =
            $base
            . ' '
            . $compactDims
            . ' '
            . $grade;
    }

    if (
        $compactDims !== ''
        &&
        $surface !== ''
    ) {

        $cores[] =
            $base
            . ' '
            . $compactDims
            . ' '
            . $surface;
    }

    if (
        $compactDims !== ''
        &&
        $color !== ''
    ) {

        $cores[] =
            $base
            . ' '
            . $compactDims
            . ' '
            . $color;
    }

    if ($thread !== '') {

        $cores[] =
            $base
            . ' '
            . skCompactThread(
                $thread
            );
    }

    if (
        $format !== ''
        &&
        !skTextContainsFormat(
            $base,
            $format
        )
        &&
        $color !== ''
    ) {

        $cores[] =
            $base
            . ' '
            . $format
            . ' '
            . $color;
    }

    if (
        $format !== ''
        &&
        !skTextContainsFormat(
            $base,
            $format
        )
    ) {

        $cores[] =
            $base
            . ' '
            . $format;
    }

    if ($compactDims !== '') {

        $cores[] =
            $base
            . ' '
            . $compactDims;
    }

    if ($color !== '') {

        $cores[] =
            $base
            . ' '
            . $color;
    }

    if ($variant !== '') {

        $cores[] =
            $base
            . ' '
            . $variant;
    }

    if ($surface !== '') {

        $cores[] =
            $base
            . ' '
            . $surface;
    }

    $cores[] =
        $base;

    return
        skChoosePriorityTitle(
            $cores
        );
}


/**
 * ============================================================
 * BUILD DESCRIPTION
 * ============================================================
 */

function skBuildDescription($product): string
{
    $v = skV42Description($product);
    if ($v !== null) return $v;

    $v41 = skV41OverrideDescription($product);
    if ($v41 !== null) return $v41;

    $name =
        skNormalize(
            skClean(
                $product->getName()
            )
        );

    $family =
        skFamily(
            $product,
            $name
        );

    $v38 = skV38Description($product, $name, $family);
    if ($v38 !== '') return $v38;

$focusDescription = skV33FocusDescription($product, $name, $family);
    if ($focusDescription !== '') return $focusDescription;

    if (
        stripos(
            $name,
            'Ringmagnet'
        ) !== false
    ) {

        return
            skRingmagnetDescription(
                $product,
                $name
            );
    }

    if (
        skIsPlattenmagnet(
            $name
        )
    ) {

        return
            skPlattenmagnetDescription(
                $product,
                $name
            );
    }

    switch ($family) {

        case 'graviflex':

            return
                skGraviflexDescription(
                    $product,
                    $name
                );

        case 'magnetsystem':

            return
                skMagnetsystemDescription(
                    $product,
                    $name
                );

        case 'metallscheibe':

            return
                skMetallscheibeDescription(
                    $product,
                    $name
                );

        case 'magnetband':

            return
                skMagnetbandDescription(
                    $product,
                    $name
                );

        case 'magnetfolie':

            return
                skMagnetfolieDescription(
                    $product,
                    $name
                );

        case 'ferropad':

            return
                skFerroPadDescription(
                    $product,
                    $name
                );

        case 'magnettasche':

            return
                skMagnettascheDescription(
                    $product,
                    $name
                );

        case 'wertstrom_magnet':

            return
                skWertstromDescription(
                    $product,
                    $name
                );

        case 'whiteboard':

            return
                skWhiteboardDescription(
                    $product,
                    $name
                );
    }

    $body =
        skBase(
            $name
        );

    $material =
        skMaterial(
            $product,
            $name
        );

    $dims =
        skDimensionsFromName(
            $name
        );

    if (
        $dims === ''
        &&
        !skIsRollProduct(
            $name
        )
    ) {

        $dims =
            skDimensionsFromEav(
                $product
            );
    }

    if (
        in_array(
            $family,
            [
                'neodym',
                'ferrit',
                'smco',
                'alnico'
            ],
            true
        )
        &&
        $material !== ''
        &&
        stripos(
            $body,
            $material
        ) === false
    ) {

        $body .=
            ' aus '
            . $material;
    }

    if ($dims !== '') {

        $body .=
            ', '
            . $dims;
    }

    $format =
        skFormatFromName(
            $name
        );

    if (
        $format !== ''
        &&
        !skTextContainsFormat(
            $body,
            $format
        )
    ) {

        $body .=
            ', '
            . $format;
    }

    $thread =
        skThreadFromName(
            $name
        );

    if (
        $thread !== ''
        &&
        mb_strlen(
            $body
        ) < 115
    ) {

        $body .=
            ', '
            . $thread;
    }

    $force =
        skForceFromName(
            $name
        );

    if (
        $force !== ''
        &&
        mb_strlen(
            $body
        ) < 115
    ) {

        $body .=
            ', Haftkraft '
            . $force;
    }

    $grade =
        skGradeFromName(
            $name
        );

    if (
        $grade !== ''
        &&
        stripos(
            $grade,
            'Sm'
        ) !== 0
        &&
        mb_stripos(
            $body,
            $grade
        ) === false
        &&
        mb_strlen(
            $body
        ) < 115
    ) {

        $body .=
            ', '
            . $grade;
    }

    $surface =
        skSurfaceFeature(
            $name
        );

    if (
        $surface !== ''
        &&
        mb_stripos(
            $body,
            $surface
        ) === false
        &&
        mb_strlen(
            $body
        ) < 115
    ) {

        $body .=
            ', '
            . $surface;
    }

    $color =
        skColorFromName(
            $name
        );

    if (
        $color !== ''
        &&
        mb_strlen(
            $body
        ) < 115
    ) {

        $body .=
            ', '
            . $color;
    }

    $variant =
        skVariantFeatureFromName(
            $name
        );

    if (
        $variant !== ''
        &&
        mb_stripos(
            $body,
            $variant
        ) === false
        &&
        mb_strlen(
            $body
        ) < 115
    ) {

        $body .=
            ', '
            . $variant;
    }

    $frame =
        skFrameFeature(
            $name
        );

    if (
        $frame !== ''
        &&
        mb_stripos(
            $body,
            $frame
        ) === false
        &&
        mb_strlen(
            $body
        ) < 115
    ) {

        $body .=
            ', '
            . $frame;
    }

    return
        skFinishDescription(
            $body,
            skCta(
                $product
            )
        );
}


/**
 * ============================================================
 * DUPLIKAT-KANDIDATEN
 * Basis unverändert aus V31.
 * ============================================================
 */

function skDuplicateCores(
    $product,
    string $name,
    string $family
): array {

    $out = [];
    $focusCore = skV33FocusCore($product, $name, $family);
    if ($focusCore !== '') $out[] = $focusCore;

    $base =
        skBase(
            $name
        );

    $format =
        skFormatFromName(
            $name
        );

    $color =
        skColorFromName(
            $name
        );

    $variant =
        skVariantFeatureFromName(
            $name
        );

    $width =
        skNameWidth(
            $name
        );

    $height =
        skNameHeight(
            $name
        );

    $length =
        skNameLength(
            $name
        );

    $diameter =
        skNameDiameter(
            $name
        );

    $thickness =
        skThicknessFromName(
            $name
        );

    $roll =
        skRollLengthMeters(
            $name
        );

    $thread =
        skCompactThread(
            skThreadFromName(
                $name
            )
        );

    $grade =
        skGradeFromName(
            $name
        );

    $surface =
        skSurfaceFeature(
            $name
        );

    $frame =
        skFrameFeature(
            $name
        );

    /**
     * V32: Für bereits speziell behandelte gummierte
     * Magnetsysteme zunächst dieselben semantischen
     * Kerndaten anbieten.
     */
    if (
        $family === 'magnetsystem'
        &&
        skIsRubberMagnetsystem(
            $name
        )
    ) {

        $innerVariant =
            skMagInnerThreadVariant(
                $name
            );

        $senkung =
            skMagSenkungCount(
                $name
            );

        $hole =
            skLooseHoleDiameter(
                $name
            );

        $size =
            (
                $length !== ''
                &&
                $width !== ''
            )
            ?
            $length
            . '×'
            . $width
            :
            '';

        if (
            $innerVariant !== ''
            &&
            $thread !== ''
            &&
            $size !== ''
            &&
            $color !== ''
        ) {

            $out[] =
                'Magnetsystem '
                . $innerVariant
                . ' '
                . $thread
                . ' '
                . $size
                . ' '
                . $color;
        }

        if (
            $innerVariant !== ''
            &&
            $thread !== ''
            &&
            $size !== ''
        ) {

            $out[] =
                'Magnetsystem '
                . $innerVariant
                . ' '
                . $thread
                . ' '
                . $size;
        }

        if (
            $senkung !== ''
            &&
            $size !== ''
            &&
            $hole !== ''
            &&
            $color !== ''
        ) {

            $out[] =
                'Magnetsystem '
                . $senkung
                . ' '
                . $size
                . ' Ø'
                . $hole
                . ' '
                . $color;
        }

        if (
            $senkung !== ''
            &&
            $size !== ''
            &&
            $color !== ''
        ) {

            $out[] =
                'Magnetsystem '
                . $senkung
                . ' '
                . $size
                . ' '
                . $color;
        }

        if (
            $size !== ''
            &&
            $color !== ''
        ) {

            $out[] =
                'Magnetsystem gummiert '
                . $size
                . ' '
                . $color;
        }

        if ($size !== '') {

            $out[] =
                'Magnetsystem gummiert '
                . $size;
        }

        return
            array_values(
                array_unique(
                    $out
                )
            );
    }

    if (
        $family ===
        'magnetfolie'
    ) {

        if ($roll !== '') {

            if (
                $width !== ''
                &&
                $thickness !== ''
                &&
                $color !== ''
            ) {

                $out[] =
                    $base
                    . ' '
                    . $width
                    . '×'
                    . $thickness
                    . ' '
                    . $color;
            }

            if (
                $width !== ''
                &&
                $thickness !== ''
                &&
                $variant !== ''
            ) {

                $out[] =
                    $base
                    . ' '
                    . $width
                    . '×'
                    . $thickness
                    . ' '
                    . $variant;
            }

            if (
                $width !== ''
                &&
                $color !== ''
            ) {

                $out[] =
                    $base
                    . ' '
                    . $width
                    . ' '
                    . $color;
            }

            if (
                $width !== ''
                &&
                $variant !== ''
            ) {

                $out[] =
                    $base
                    . ' '
                    . $width
                    . ' '
                    . $variant;
            }

            return
                array_values(
                    array_unique(
                        $out
                    )
                );
        }

        $compactDims = '';

        if (
            $length !== ''
            &&
            $width !== ''
        ) {

            $compactDims =
                $length
                . '×'
                . $width;

        } else {

            $dims =
                skDimensionsFromName(
                    $name
                );

            if ($dims === '') {

                $dims =
                    skDimensionsFromEav(
                        $product
                    );
            }

            if ($dims !== '') {

                $compactDims =
                    skCompactDims(
                        $dims
                    );
            }
        }

        if (
            $compactDims !== ''
            &&
            $color !== ''
        ) {

            $out[] =
                $base
                . ' '
                . $compactDims
                . ' '
                . $color;
        }

        if (
            $compactDims !== ''
            &&
            $variant !== ''
        ) {

            $out[] =
                $base
                . ' '
                . $compactDims
                . ' '
                . $variant;
        }

        if (
            $compactDims !== ''
            &&
            $thickness !== ''
            &&
            $color !== ''
        ) {

            $out[] =
                $base
                . ' '
                . $compactDims
                . '×'
                . $thickness
                . ' '
                . $color;
        }

        if (
            $compactDims !== ''
            &&
            $thickness !== ''
            &&
            $variant !== ''
        ) {

            $out[] =
                $base
                . ' '
                . $compactDims
                . '×'
                . $thickness
                . ' '
                . $variant;
        }

        return
            array_values(
                array_unique(
                    $out
                )
            );
    }

    if (
        $family ===
        'magnetband'
    ) {

        if (
            $width !== ''
            &&
            $thickness !== ''
            &&
            $variant !== ''
        ) {

            $out[] =
                $base
                . ' '
                . $width
                . '×'
                . $thickness
                . ' '
                . $variant;
        }

        if (
            $width !== ''
            &&
            $thickness !== ''
        ) {

            $out[] =
                $base
                . ' '
                . $width
                . '×'
                . $thickness
                . ' mm';
        }

        if (
            $width !== ''
            &&
            $thickness !== ''
            &&
            $roll !== ''
        ) {

            $out[] =
                $base
                . ' '
                . $width
                . '×'
                . $thickness
                . ' '
                . $roll
                . ' m';
        }

        return
            array_values(
                array_unique(
                    $out
                )
            );
    }

    if (
        $family ===
        'magnettasche'
    ) {

        $feature =
            skPocketFeature(
                $name
            );

        if (
            $format !== ''
            &&
            !skTextContainsFormat(
                $base,
                $format
            )
            &&
            $feature !== ''
        ) {

            $out[] =
                $base
                . ' '
                . $format
                . ' '
                . $feature;
        }

        if (
            $format !== ''
            &&
            !skTextContainsFormat(
                $base,
                $format
            )
            &&
            $color !== ''
        ) {

            $out[] =
                $base
                . ' '
                . $format
                . ' '
                . $color;
        }

        if (
            $feature !== ''
            &&
            $color !== ''
        ) {

            $out[] =
                $base
                . ' '
                . $feature
                . ' '
                . $color;
        }

        if ($feature !== '') {

            $out[] =
                $base
                . ' '
                . $feature;
        }

        if (
            $width !== ''
            &&
            $height !== ''
        ) {

            $out[] =
                $base
                . ' '
                . $width
                . '×'
                . $height;
        }

        return
            array_values(
                array_unique(
                    $out
                )
            );
    }

    if (
        $family ===
        'metallscheibe'
    ) {

        $feature =
            skMetallscheibeFeature(
                $name
            );

        $size = '';

        if ($diameter !== '') {

            $size =
                'Ø'
                . $diameter;

            if ($height !== '') {

                $size .=
                    '×'
                    . $height;
            }
        }

        if (
            $size !== ''
            &&
            $color !== ''
        ) {

            $out[] =
                'Metallscheibe '
                . $size
                . ' '
                . $color;
        }

        if (
            $size !== ''
            &&
            $surface !== ''
        ) {

            $out[] =
                'Metallscheibe '
                . $size
                . ' '
                . $surface;
        }

        if (
            $size !== ''
            &&
            $feature !== ''
        ) {

            $out[] =
                'Metallscheibe '
                . $size
                . ' '
                . $feature;
        }

        if (
            $size !== ''
            &&
            $variant !== ''
        ) {

            $out[] =
                'Metallscheibe '
                . $size
                . ' '
                . $variant;
        }

        return
            array_values(
                array_unique(
                    $out
                )
            );
    }

    if (
        $family ===
        'ferropad'
    ) {

        $feature =
            skFerroPadFeature(
                $name
            );

        if ($format !== '' && $feature !== '') {
            $out[] = skFerroPadRoot($name) . ' ' . $format . ' ' . $feature;
        }

        if ($format !== '') {
            $out[] = skFerroPadRoot($name) . ' ' . $format;
        }

        if ($feature !== '') {
            $out[] = skFerroPadRoot($name) . ' ' . $feature;
        }

        $size =
            (
                $width !== ''
                &&
                $height !== ''
            )
            ?
            $width
            . '×'
            . $height
            :
            '';

        if (
            $size !== ''
            &&
            $color !== ''
            &&
            $feature !== ''
        ) {

            $out[] =
                'FerroPad® '
                . $size
                . ' '
                . $color
                . ' '
                . $feature;
        }

        if (
            $size !== ''
            &&
            $color !== ''
        ) {

            $out[] =
                'FerroPad® Haftfläche '
                . $size
                . ' '
                . $color;
        }

        if (
            $size !== ''
            &&
            $feature !== ''
        ) {

            $out[] =
                'FerroPad® '
                . $size
                . ' '
                . $feature;
        }

        return
            array_values(
                array_unique(
                    $out
                )
            );
    }

    if (
        skIsOrganisationsmagnet(
            $name
        )
    ) {

        $material =
            skMaterial(
                $product,
                $name
            );

        $root =
            (
                $material !== ''
                ?
                $material . ' '
                :
                ''
            )
            . 'Organisationsmagnet';

        if (
            $diameter !== ''
            &&
            $color !== ''
        ) {

            $out[] =
                $root
                . ' Ø'
                . $diameter
                . ' '
                . $color;
        }

        if (
            $length !== ''
            &&
            $width !== ''
            &&
            $color !== ''
        ) {

            $out[] =
                $root
                . ' '
                . $length
                . '×'
                . $width
                . ' '
                . $color;
        }

        return
            array_values(
                array_unique(
                    $out
                )
            );
    }

    $dims =
        skDimensionsFromName(
            $name
        );

    $compactDims =
        $dims !== ''
        ?
        skCompactDims(
            $dims
        )
        :
        '';

    if (
        $compactDims !== ''
        &&
        $variant !== ''
    ) {

        $out[] =
            $base
            . ' '
            . $compactDims
            . ' '
            . $variant;
    }

    if (
        $compactDims !== ''
        &&
        $grade !== ''
        &&
        stripos(
            $grade,
            'Sm'
        ) !== 0
    ) {

        $out[] =
            $base
            . ' '
            . $compactDims
            . ' '
            . $grade;
    }

    if (
        $compactDims !== ''
        &&
        $surface !== ''
    ) {

        $out[] =
            $base
            . ' '
            . $compactDims
            . ' '
            . $surface;
    }

    if (
        $compactDims !== ''
        &&
        $color !== ''
    ) {

        $out[] =
            $base
            . ' '
            . $compactDims
            . ' '
            . $color;
    }

    if ($thread !== '') {

        $out[] =
            $base
            . ' '
            . $thread;
    }

    if (
        $format !== ''
        &&
        !skTextContainsFormat(
            $base,
            $format
        )
    ) {

        $out[] =
            $base
            . ' '
            . $format;
    }

    if ($frame !== '') {

        $out[] =
            $base
            . ' '
            . $frame;
    }

    if ($color !== '') {

        $out[] =
            $base
            . ' '
            . $color;
    }

    if ($variant !== '') {

        $out[] =
            $base
            . ' '
            . $variant;
    }

    if ($surface !== '') {

        $out[] =
            $base
            . ' '
            . $surface;
    }

    if ($compactDims !== '') {

        $out[] =
            $base
            . ' '
            . $compactDims;
    }

    return
        array_values(
            array_unique(
                $out
            )
        );
}


/**
 * ============================================================
 * PRODUKTE EINLESEN
 * ============================================================
 */

$records = [];

foreach (
    $collection
    as $product
) {

    $name =
        skNormalize(
            skClean(
                $product->getName()
            )
        );

    $family =
        skFamily(
            $product,
            $name
        );

    $records[] = [

        'product' =>
            $product,

        'sku' =>
            skClean(
                $product->getSku()
            ),

        'type' =>
            skClean(
                $product->getTypeId()
            ),

        'name' =>
            $name,

        'family' =>
            $family,

        'source_quotes_ok' =>
            skHasBalancedQuotes(
                $name
            ),

        'title' =>
            skBuildTitle(
                $product
            ),

        'description' =>
            skBuildDescription(
                $product
            )
    ];
}


/**
 * ============================================================
 * TITEL-DUPLIKATE AUFLÖSEN
 * ============================================================
 */

for (
    $round = 1;
    $round <= 4;
    $round++
) {

    $groups = [];

    foreach (
        $records
        as $index => $record
    ) {

        $groups[
            mb_strtolower(
                $record['title']
            )
        ][] =
            $index;
    }

    $duplicateGroups =
        array_filter(
            $groups,
            fn($indexes) =>
                count(
                    $indexes
                ) > 1
        );

    if (
        empty(
            $duplicateGroups
        )
    ) {
        break;
    }

    $reserved = [];

    foreach (
        $groups
        as $key => $indexes
    ) {

        if (
            count(
                $indexes
            ) === 1
        ) {

            $reserved[$key] =
                true;
        }
    }

    foreach (
        $duplicateGroups
        as $indexes
    ) {

        foreach (
            $indexes
            as $index
        ) {

            $record =
                $records[$index];

            $cores =
                skDuplicateCores(
                    $record['product'],
                    $record['name'],
                    $record['family']
                );

            $chosen = '';

            foreach (
                $cores
                as $core
            ) {

                $candidate =
                    skTitleFromCore(
                        $core
                    );

                $key =
                    mb_strtolower(
                        $candidate
                    );

                if (
                    mb_strlen(
                        $candidate
                    ) <= 60
                    &&
                    !isset(
                        $reserved[$key]
                    )
                ) {

                    $chosen =
                        $candidate;

                    break;
                }
            }

            if ($chosen === '') {

                foreach (
                    $cores
                    as $core
                ) {

                    $candidate =
                        skTitleFromCore(
                            $core
                        );

                    $key =
                        mb_strtolower(
                            $candidate
                        );

                    if (
                        mb_strlen(
                            $candidate
                        ) <= 65
                        &&
                        !isset(
                            $reserved[$key]
                        )
                    ) {

                        $chosen =
                            $candidate;

                        break;
                    }
                }
            }

            if (
                $chosen === ''
                &&
                !empty(
                    $cores
                )
            ) {

                foreach (
                    $cores
                    as $core
                ) {

                    $candidate =
                        skTitleFromCore(
                            $core
                        );

                    $key =
                        mb_strtolower(
                            $candidate
                        );

                    if (
                        !isset(
                            $reserved[$key]
                        )
                    ) {

                        $chosen =
                            $candidate;

                        break;
                    }
                }
            }

            if (
                $chosen !== ''
            ) {

                $records[$index]['title'] =
                    $chosen;

                $reserved[
                    mb_strtolower(
                        $chosen
                    )
                ] =
                    true;

            } else {

                $reserved[
                    mb_strtolower(
                        $record['title']
                    )
                ] =
                    true;
            }
        }
    }
}



// V43: Nur 14 finale, belegte Längenkorrekturen.
$skV43Titles = array (
  1166416 => 'FerroPad® 210×297 haselnussbraun | B2B Schallenkammer',
  13615 => 'Schutzstreifen Etikettenleiste 210×15 | B2B Schallenkammer',
  13620 => 'Schutzstreifen Etikettenleiste 210×20 | B2B Schallenkammer',
  13625 => 'Schutzstreifen Etikettenleiste 210×25 | B2B Schallenkammer',
  13630 => 'Schutzstreifen Etikettenleiste 210×30 | B2B Schallenkammer',
  13640 => 'Schutzstreifen Etikettenleiste 210×40 | B2B Schallenkammer',
  13650 => 'Schutzstreifen Etikettenleiste 210×50 | B2B Schallenkammer',
  13660 => 'Schutzstreifen Etikettenleiste 210×60 | B2B Schallenkammer',
  13670 => 'Schutzstreifen Etikettenleiste 210×70 | B2B Schallenkammer',
  15274102 => 'Magnettasche transparent A4 Ausschnitt | B2B Schallenkammer',
  '38150GS' => 'NdFeB Magnetsystem 90°-Senkung Ø16×4,5 | B2B Schallenkammer',
  '38151GS' => 'NdFeB Magnetsystem 90°-Senkung Ø20×6 | B2B Schallenkammer',
  '38152GS' => 'NdFeB Magnetsystem 90°-Senkung Ø25×7 | B2B Schallenkammer',
  '38153GS' => 'NdFeB Magnetsystem 90°-Senkung Ø32×7 | B2B Schallenkammer',
);
$skV43Seen = [];

foreach ($records as &$skV43Record) {
    $skV43Sku = (string)$skV43Record['sku'];

    if (isset($skV43Titles[$skV43Sku])) {
        if (mb_strlen($skV43Record['title']) <= 65) {
            throw new RuntimeException(
                'V43: Bisheriger Title nicht überlang: ' . $skV43Sku
            );
        }
        $skV43Seen[$skV43Sku] = true;
        $skV43Record['title'] = $skV43Titles[$skV43Sku];
    }
}
unset($skV43Record);

if (count($skV43Seen) !== 14) {
    throw new RuntimeException('V43: Nicht alle Ziel-SKUs gefunden.');
}


// V44: Produktmerkmale aus Magento bestätigt.
$sk44Titles = array (
  '38188GP' => 'Neodym Magnetsystem flach mit Innengewinde | B2B Schallenkammer',
  '38458GP' => 'Neodym Magnetsystem zylindrisch Innengewinde | B2B Schallenkammer',
  '38336GP' => 'Neodym Magnetsystem h6 Metallgehäuse | B2B Schallenkammer',
  '38500GP' => 'Neodym Magnetsystem h6 Messinggehäuse | B2B Schallenkammer',
  '38400GP' => 'SmCo Magnetsystem h6 Messinggehäuse | B2B Schallenkammer',
  '38475GP' => 'SmCo Magnetsystem h6 Metallgehäuse | B2B Schallenkammer',
  '39127GP' => 'GraviFlex® Gewindebuchse Neodym | B2B Schallenkammer',
  '391690xGP' => 'GraviFlex® rechteckig mit Gewindebuchse | B2B Schallenkammer',
  '39135GP' => 'GraviFlex® Innengewinde Neodym | B2B Schallenkammer',
  '3916001GP' => 'GraviFlex® rechteckig mit Innengewinde | B2B Schallenkammer',
);
$sk44Descriptions = array (
  '38188GP' => 'Flaches Neodym-Magnetsystem mit Innengewinde und verzinktem Metallgehäuse. Jetzt konfigurieren und bestellen.',
  '38458GP' => 'Zylindrisches Neodym-Magnetsystem mit Innengewinde und verzinktem Metallgehäuse. Jetzt konfigurieren und bestellen.',
  '38336GP' => 'Zylindrisches Neodym-Magnetsystem mit Passungstoleranz h6 und Metallgehäuse. Jetzt konfigurieren und bestellen.',
  '38500GP' => 'Neodym-Magnetsystem mit Passungstoleranz h6, Messinggehäuse und blau markierter Haftfläche. Jetzt konfigurieren und bestellen.',
  '38400GP' => 'Zylindrisches SmCo-Magnetsystem mit Passungstoleranz h6 und Messinggehäuse. Jetzt konfigurieren und bestellen.',
  '38475GP' => 'Zylindrisches SmCo-Magnetsystem mit Passungstoleranz h6 und Metallgehäuse. Jetzt konfigurieren und bestellen.',
  '39127GP' => 'GraviFlex® Magnetsystem mit Gewindebuchse, Neodym-Kern und Gummiummantelung. Jetzt konfigurieren und bestellen.',
  '391690xGP' => 'Rechteckiges GraviFlex® Magnetsystem mit Gewindebuchse, Neodym-Kern und Gummiummantelung. Jetzt konfigurieren und bestellen.',
  '39135GP' => 'GraviFlex® Magnetsystem mit Innengewinde, Neodym-Kern und Gummiummantelung. Jetzt konfigurieren und bestellen.',
  '3916001GP' => 'Rechteckiges GraviFlex® Magnetsystem mit Innengewinde und Neodym-Kern. Jetzt konfigurieren und bestellen.',
  3802901 => 'Ferrit-Magnetsystem mit Gewindebuchse, Ø 25 × 15 mm und gedrehtem Metallgehäuse. Jetzt online bestellen.',
  '38150GS' => 'Neodym-Magnetsystem mit 90°-Senkung, Ø 16 × 4,5 mm, gestanztem Metallgehäuse. Jetzt online bestellen.',
  '38151GS' => 'Neodym-Magnetsystem mit 90°-Senkung, Ø 20 × 6 mm, gestanztem Metallgehäuse. Jetzt online bestellen.',
  '38152GS' => 'Neodym-Magnetsystem mit 90°-Senkung, Ø 25 × 7 mm, gestanztem Metallgehäuse. Jetzt online bestellen.',
  '38153GS' => 'Neodym-Magnetsystem mit 90°-Senkung, Ø 32 × 7 mm, gestanztem Metallgehäuse. Jetzt online bestellen.',
);

$sk44Seen = [];

foreach ($records as &$sk44Record) {
    $sku = (string)$sk44Record['sku'];

    if (isset($sk44Titles[$sku])) {
        $sk44Record['title'] = $sk44Titles[$sku];
        $sk44Seen[$sku]['title'] = true;
    }

    if (isset($sk44Descriptions[$sku])) {
        $sk44Record['description'] = $sk44Descriptions[$sku];
        $sk44Seen[$sku]['description'] = true;
    }
}
unset($sk44Record);

if (count($sk44Seen) !== 15) {
    throw new RuntimeException('V44: Zielprodukte unvollständig.');
}

foreach ($sk44Titles as $sku => $value) {
    if (!isset($sk44Seen[$sku]['title'])) {
        throw new RuntimeException('V44: Title fehlt: ' . $sku);
    }
}
foreach ($sk44Descriptions as $sku => $value) {
    if (!isset($sk44Seen[$sku]['description'])) {
        throw new RuntimeException('V44: Description fehlt: ' . $sku);
    }
}


// V45: Korrekturen aus dokumentierten Produktmerkmalen.
$sk45Titles = array (
  '39162F3' => 'GraviFlex® Bohrung 70×50 Ferrit | B2B Schallenkammer',
  '39162N1' => 'GraviFlex® Innengew. M5 70×50 | B2B Schallenkammer',
  '39162N2' => 'GraviFlex® Innengew. 2×M5 70×50 | B2B Schallenkammer',
  '39162N3' => 'GraviFlex® Bohrung 70×50 Neodym | B2B Schallenkammer',
  39172 => 'GraviFlex® Senkung Ø43 schwarz | B2B Schallenkammer',
  '39172WS' => 'GraviFlex® Senkung Ø43 weiß | B2B Schallenkammer',
  39179 => 'GraviFlex® Senkung Ø88 schwarz | B2B Schallenkammer',
  '39179WS' => 'GraviFlex® Senkung Ø88 weiß | B2B Schallenkammer',
  39185 => 'GraviFlex® Bohrung Ø22 schwarz | B2B Schallenkammer',
  '39185WS' => 'GraviFlex® Bohrung Ø22 weiß | B2B Schallenkammer',
  39186 => 'GraviFlex® Bohrung Ø31 schwarz | B2B Schallenkammer',
  '39186WS' => 'GraviFlex® Bohrung Ø31 weiß | B2B Schallenkammer',
  39188 => 'GraviFlex® Bohrung Ø66 schwarz | B2B Schallenkammer',
  '39188WS' => 'GraviFlex® Bohrung Ø66 weiß | B2B Schallenkammer',
  '39172GP' => 'GraviFlex® mit 90°-Senkung Neodym | B2B Schallenkammer',
  3917212 => 'GraviFlex® Senkung Ø12 schwarz | B2B Schallenkammer',
  '3917212WS' => 'GraviFlex® Senkung Ø12 weiß | B2B Schallenkammer',
  3918518 => 'GraviFlex® Bohrung Ø18 schwarz | B2B Schallenkammer',
  '3918518WS' => 'GraviFlex® Bohrung Ø18 weiß | B2B Schallenkammer',
  3918557 => 'GraviFlex® Bohrung Ø57 schwarz | B2B Schallenkammer',
  '3918557WS' => 'GraviFlex® Bohrung Ø57 weiß | B2B Schallenkammer',
  3916900 => 'GraviFlex® Buchse M5 59×45 schwarz | B2B Schallenkammer',
  3916901 => 'GraviFlex® Buchse M5 74×45 schwarz | B2B Schallenkammer',
  '3916901WS' => 'GraviFlex® Buchse M5 74×45 weiß | B2B Schallenkammer',
  '3916900WS' => 'GraviFlex® Buchse M5 59×45 weiß | B2B Schallenkammer',
  '3916903WS' => 'GraviFlex® Buchse 2×M5 59×45 weiß | B2B Schallenkammer',
  '3916904WS' => 'GraviFlex® Buchse 2×M5 74×45 weiß | B2B Schallenkammer',
  3916902 => 'GraviFlex® Buchse M6 110×45 schwarz | B2B Schallenkammer',
  '3916902WS' => 'GraviFlex® Buchse M6 110×45 weiß | B2B Schallenkammer',
  '3916905WS' => 'GraviFlex® Buchse 2×M6 110×45 weiß | B2B Schallenkammer',
  '3916906WS' => 'GraviFlex® Buchse M4 35×22,5 weiß | B2B Schallenkammer',
  '3916907WS' => 'GraviFlex® Buchse M4 55×22,5 weiß | B2B Schallenkammer',
  '3916908WS' => 'GraviFlex® Buchse M4 75×22,5 weiß | B2B Schallenkammer',
  3916909 => 'GraviFlex® Buchse 2×M4 35×22,5 schwarz | B2B Schallenkammer',
  '3916909WS' => 'GraviFlex® Buchse 2×M4 35×22,5 weiß | B2B Schallenkammer',
  '3916916WS' => 'GraviFlex® Buchse 2×M4 55×22,5 weiß | B2B Schallenkammer',
  '3916917WS' => 'GraviFlex® Buchse 2×M4 75×22,5 weiß | B2B Schallenkammer',
  '39171GP' => 'GraviFlex® Bohrung und Senkung Neodym | B2B Schallenkammer',
  3915118 => 'GraviFlex® Kabelbinder-Ösen Ø18 schwarz | B2B Schallenkammer',
  3915122 => 'GraviFlex® Kabelbinder-Ösen Ø22 schwarz | B2B Schallenkammer',
  3915131 => 'GraviFlex® Kabelbinder-Ösen Ø31 schwarz | B2B Schallenkammer',
  3915143 => 'GraviFlex® Kabelbinder-Ösen Ø43 schwarz | B2B Schallenkammer',
);
$sk45Descriptions = array (
  '39172GP' => 'GraviFlex® Magnetsystem mit Bohrung und 90°-Senkung, Neodym-Kern und Gummiummantelung. Jetzt konfigurieren und bestellen.',
  '11078GP' => 'Magnetische Ampeln in Rot, Gelb und Grün auf bedruckter Magnetfolie zur Kennzeichnung und Steuerung von Vorgängen. Jetzt konfigurieren und bestellen.',
  '39171GP' => 'GraviFlex® Magnetsystem mit Bohrung und Senkung. Auch Varianten mit zwei Bohrungen erhältlich. Jetzt konfigurieren und bestellen.',
  '3917105WS' => 'Gummiertes Neodym-Magnetsystem 59 × 45 mm, weiß, mit Durchgangsbohrung Ø 5,5 mm und 90°-Senkung. Jetzt online bestellen.',
  '3917106WS' => 'Gummiertes Neodym-Magnetsystem 59 × 45 mm, weiß, mit zwei Durchgangsbohrungen Ø 5,5 mm und 90°-Senkung. Jetzt online bestellen.',
);

$sk45UsedTitles = [];
$sk45UsedDescriptions = [];

foreach ($records as $r) {
    $tk = mb_strtolower($r['title']);
    $dk = mb_strtolower($r['description']);
    $sk45UsedTitles[$tk] = ($sk45UsedTitles[$tk] ?? 0) + 1;
    $sk45UsedDescriptions[$dk] = ($sk45UsedDescriptions[$dk] ?? 0) + 1;
}

foreach ($records as &$r) {
    $sku = (string)$r['sku'];

    if (isset($sk45Titles[$sku])) {
        $old = mb_strtolower($r['title']);
        $new = mb_strtolower($sk45Titles[$sku]);

        if ($old !== $new && !isset($sk45UsedTitles[$new])) {
            $r['title'] = $sk45Titles[$sku];
            $sk45UsedTitles[$old]--;
            if ($sk45UsedTitles[$old] === 0) {
                unset($sk45UsedTitles[$old]);
            }
            $sk45UsedTitles[$new] = 1;
        }
    }

    if (isset($sk45Descriptions[$sku])) {
        $old = mb_strtolower($r['description']);
        $new = mb_strtolower($sk45Descriptions[$sku]);

        if ($old !== $new && !isset($sk45UsedDescriptions[$new])) {
            $r['description'] = $sk45Descriptions[$sku];
            $sk45UsedDescriptions[$old]--;
            if ($sk45UsedDescriptions[$old] === 0) {
                unset($sk45UsedDescriptions[$old]);
            }
            $sk45UsedDescriptions[$new] = 1;
        }
    }
}
unset($r);

/**
 * ============================================================
 * COUNTS
 * ============================================================
 */

$titleCounts = [];
$descriptionCounts = [];

foreach (
    $records
    as $record
) {

    $tk =
        mb_strtolower(
            $record['title']
        );

    $dk =
        mb_strtolower(
            $record['description']
        );

    $titleCounts[$tk] =
        (
            $titleCounts[$tk]
            ??
            0
        )
        +
        1;

    $descriptionCounts[$dk] =
        (
            $descriptionCounts[$dk]
            ??
            0
        )
        +
        1;
}


function skWarnings(
    string $family,
    string $title,
    string $description,
    int $titleCount,
    int $descriptionCount,
    bool $sourceQuotesOk
): array {

    $warnings = [];

    if (
        mb_strlen(
            $title
        ) > 65
    ) {

        $warnings[] =
            'TITLE > 65 Zeichen';
    }

    if (
        mb_strlen(
            $description
        ) > 160
    ) {

        $warnings[] =
            'DESCRIPTION > 160 Zeichen';
    }

    if (
        mb_strlen(
            $description
        ) < 45
    ) {

        $warnings[] =
            'DESCRIPTION sehr kurz';
    }

    if (
        $family ===
        'fallback'
    ) {

        $warnings[] =
            'UNBEKANNTE PRODUKTFAMILIE / FALLBACK';
    }

    if (!$sourceQuotesOk) {

        $warnings[] =
            'REVIEW: Anführungszeichen in Quelldaten unausgeglichen';
    }

    if (
        stripos(
            $title,
            'B2B Schallenkammer'
        ) === false
    ) {

        $warnings[] =
            'B2B-Suffix fehlt';
    }

    if (
        $titleCount > 1
    ) {

        $warnings[] =
            'Doppelter TITLE-Vorschlag';
    }

    if (
        $descriptionCount > 1
    ) {

        $warnings[] =
            'Doppelter DESCRIPTION-Vorschlag';
    }

    return $warnings;
}


/**
 * ============================================================
 * AUSGABE
 * ============================================================
 */

$total =
    count(
        $records
    );

$warningProducts =
    0;

$warningStats = [

    'TITLE > 65 Zeichen' =>
        0,

    'DESCRIPTION > 160 Zeichen' =>
        0,

    'DESCRIPTION sehr kurz' =>
        0,

    'UNBEKANNTE PRODUKTFAMILIE / FALLBACK' =>
        0,

    'REVIEW: Anführungszeichen in Quelldaten unausgeglichen' =>
        0,

    'B2B-Suffix fehlt' =>
        0,

    'Doppelter TITLE-Vorschlag' =>
        0,

    'Doppelter DESCRIPTION-Vorschlag' =>
        0
];

$familyStats = [];

foreach (
    $records
    as $record
) {

    $tk =
        mb_strtolower(
            $record['title']
        );

    $dk =
        mb_strtolower(
            $record['description']
        );

    $warnings =
        skWarnings(
            $record['family'],
            $record['title'],
            $record['description'],
            $titleCounts[$tk],
            $descriptionCounts[$dk],
            $record['source_quotes_ok']
        );

    $familyStats[
        $record['family']
    ] =
        (
            $familyStats[
                $record['family']
            ]
            ??
            0
        )
        +
        1;

    if (
        empty(
            $warnings
        )
    ) {
        continue;
    }

    $warningProducts++;

    foreach (
        $warnings
        as $warning
    ) {

        if (
            isset(
                $warningStats[$warning]
            )
        ) {

            $warningStats[$warning]++;
        }
    }

    echo "============================================================\n";

    echo
        "SKU:  "
        . $record['sku']
        . "\n";

    echo
        "TYPE: "
        . $record['type']
        . "\n";

    echo
        "FAMILIE: "
        . $record['family']
        . "\n";

    echo
        "NAME: "
        . $record['name']
        . "\n\n";

    echo "WARNUNGEN:\n";

    foreach (
        $warnings
        as $warning
    ) {

        echo
            " - "
            . $warning
            . "\n";
    }

    echo "\nVORSCHLAG TITLE:\n";

    echo
        $record['title']
        . "\n";

    echo
        "TITLE LAENGE: "
        . mb_strlen(
            $record['title']
        )
        . "\n";

    echo "\nVORSCHLAG DESCRIPTION:\n";

    echo
        $record['description']
        . "\n";

    echo
        "DESCRIPTION LAENGE: "
        . mb_strlen(
            $record['description']
        )
        . "\n\n";
}


echo "\n============================================================\n";
echo " ZUSAMMENFASSUNG V32\n";
echo "============================================================\n";

echo
    "Aktive Produkte geprüft: "
    . $total
    . "\n";

echo
    "Produkte mit Warnungen: "
    . $warningProducts
    . "\n";

echo
    "Produkte ohne Warnungen: "
    . (
        $total
        -
        $warningProducts
    )
    . "\n\n";

echo "WARNUNGEN NACH TYP:\n";

foreach (
    $warningStats
    as $warning => $count
) {

    echo
        str_pad(
            $warning,
            62
        )
        . ': '
        . $count
        . "\n";
}

echo "\nFAMILIEN IM KOMPLETTTEST:\n";

ksort(
    $familyStats
);

foreach (
    $familyStats
    as $family => $count
) {

    echo
        str_pad(
            $family,
            32
        )
        . ': '
        . $count
        . "\n";
}

echo "\n============================================================\n";
echo "FERTIG.\n";
echo "READ ONLY: Keine Magento-Daten verändert.\n";


function skV41OverrideTitle($product): ?string {
    $titles = array (
  '300GP2' => 'Organisationsmagnet rund',
  '13515GP' => 'Beschriftungsbogen für C-Profil',
  '13615GP' => 'Schutzstreifen für C-Profil',
  '1166GP2' => 'FerroPad® Schaumkleber selbstklebend',
  '1165GP2' => 'FerroPad® selbstklebend lösbar',
  '300092BLGP' => 'Kegelmagnet Neodym mit Öse Ø17×22,5',
  '3505002GP' => 'Neodym Scheibenmagnet selbstklebend',
  '3541501GP' => 'Neodym Blockmagnet selbstklebend',
  '35727GP' => 'Neodym Ringmagnet mit Senkung',
  '38029VAGP' => 'Ferrit Magnetsystem Gewindebuchse Edelstahl',
  '3814001GP' => 'SmCo Magnetsystem Durchgangsbohrung 90°',
  '38140VAGP' => 'SmCo Magnetsystem VA Zylinderbohrung',
  '38148GP' => 'Neodym Magnetsystem gedreht 90°',
  '38150GSGP' => 'Neodym Magnetsystem gestanzt 90°',
  '39162BGP' => 'GraviFlex® Bohrung 70×50 Ø5,5',
  '21510GP' => 'Magnetleiste aus weißem Stahlblech',
  50013 => 'Magnetpolanzeiger Nord/Süd',
  50014 => 'Elektronischer Magnetpolprüfer',
  '142210RTGNGP' => 'Magnetfolie beidseitig haftend',
);
    $sku = (string)$product->getSku();
    return $titles[$sku] ?? null;
}

function skV41OverrideDescription($product): ?string {
    $descriptions = array (
  '300GP2' => 'Runder Organisationsmagnet. Verschiedene Ausführungen konfigurieren und bestellen.',
  '1166GP2' => 'FerroPad® Haftfläche für Magnete, selbstklebend mit Schaumkleber. Jetzt konfigurieren und bestellen.',
  '1165GP2' => 'FerroPad® Haftfläche für Magnete, selbstklebend und lösbar. Jetzt konfigurieren und bestellen.',
  '300092BLGP' => 'Kegelmagnet aus Neodym mit Öse, Ø 17 × 22,5 mm. Jetzt konfigurieren und bestellen.',
  '3505002GP' => 'Selbstklebender Scheibenmagnet aus Neodym. Varianten auswählen und online bestellen.',
  '3541501GP' => 'Selbstklebender Blockmagnet aus Neodym. Varianten auswählen und online bestellen.',
  '35727GP' => 'Ringmagnet aus Neodym mit Senkung. Varianten auswählen und online bestellen.',
  50013 => 'Magnetpolanzeiger N-S zur Anzeige magnetischer Pole. Jetzt online bestellen.',
  50014 => 'Elektronischer Polprüfer zur Prüfung magnetischer Pole. Jetzt online bestellen.',
  '142210RTGNGP' => 'Beidseitig haftende Magnetfolie, Länge 200 mm. Jetzt konfigurieren und bestellen.',
);
    $sku = (string)$product->getSku();
    return $descriptions[$sku] ?? null;
}

function skV42Title($product): ?string {
 $map = array (
  '14593roh' => 'Prospektbox A5 quer 217×127 glasklar',
  '38020GP' => 'Gummischutzkappe für Magnetsysteme',
  '3914601GP' => 'GraviFlex® Magnet mit Griff Ø43×31',
  '3914606GP' => 'GraviFlex® Magnet mit Haken Ø43×27',
  '3914607GP' => 'GraviFlex® Magnet mit Doppelbogen 120 mm',
  '3914620GP' => 'GraviFlex® Magnetklemme 130×43',
  '3914701GP' => 'GraviFlex® Magnete im Doppelpack Ø43',
  '1108501WBGP' => 'GraviFlex® magnetische Haftnotiz 75×75',
  41315 => 'Lasthebemagnet MaxX TG 150',
  41330 => 'Lasthebemagnet MaxX TG 300',
  '15362GP' => 'VisuFlex® Magnettasche transparent',
  '15372GP' => 'VisuFlex® Magnettasche mit Zipp-Verschluss',
  '38050GP' => 'Ferrit Magnetsystem 90°-Senkung',
  '38051VAGP' => 'Ferrit Magnetsystem Senkung Edelstahl',
  '38060GP' => 'Ferrit Magnetsystem Zylinderbohrung',
  '38060VAGP' => 'Ferrit Magnetsystem Zylinderbohrung VA',
  '14590SKGP' => 'VisuFlex® Prospektboxen selbstklebend',
  '38510GP' => 'Neodym Magnetsystem Innengewinde h6',
);
 return $map[(string)$product->getSku()] ?? null;
}

function skV42Description($product): ?string {
 $map = array (
  '15362GP' => 'Transparente VisuFlex® Magnettasche für Informationen und Dokumente. Jetzt konfigurieren und bestellen.',
  '15372GP' => 'VisuFlex® Magnettasche mit Zipp-Verschluss zum Schutz vor Feuchtigkeit. Jetzt konfigurieren und bestellen.',
  '38148GP' => 'Neodym-Magnetsystem mit Durchgangsbohrung, 90°-Senkung und gedrehtem Metallgehäuse. Jetzt konfigurieren und bestellen.',
  '38150GSGP' => 'Neodym-Magnetsystem mit Durchgangsbohrung, 90°-Senkung und gestanztem Metallgehäuse. Jetzt konfigurieren und bestellen.',
);
 return $map[(string)$product->getSku()] ?? null;
}
