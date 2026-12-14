<?php

use Magento\Framework\App\Bootstrap;

require __DIR__ . '/../../app/bootstrap.php';

/**
 * ============================================================
 * SCHALLENKAMMER SEO PREVIEW V29
 *
 * BASIS: V28
 *
 * STAGING2 ONLY
 * READ ONLY
 *
 * KEINE:
 * - save()
 * - UPDATE / INSERT / DELETE
 * - Reindex
 * - Cache Flush
 * - Magento-Konfigurationsänderungen
 *
 * V29:
 *
 * V28 bleibt vollständig bestehen.
 *
 * EINZIGE fachliche Erweiterung:
 * - Magnetfolie Platte/Streifen:
 *   Farbe / selbstklebend werden im Title priorisiert.
 * - kompakte Maße wie 1000×20 statt 1000 × 20 mm
 * - Magnetfolie-Dublettenresolver nutzt dieselbe Logik
 *
 * Ziel:
 * Magnetfolie-Varianten eindeutig unterscheiden,
 * ohne andere Produktfamilien anzufassen.
 * ============================================================
 */

$expectedPath = '/home/p-mj5p78/html/staging2/shop-staging';
$expectedDb   = 'mysql_uta6zy';

$currentPath = realpath(__DIR__ . '/../..');

if ($currentPath !== $expectedPath) {
    die(
        "ABBRUCH: Falscher Magento-Pfad.\n"
        . "Ist:  {$currentPath}\n"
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
        . "Ist:  {$currentDb}\n"
        . "Soll: {$expectedDb}\n"
    );
}

echo "============================================================\n";
echo " SCHALLENKAMMER SEO PREVIEW V29 - READ ONLY\n";
echo "============================================================\n";
echo "Pfad: {$currentPath}\n";
echo "DB:   {$currentDb}\n";
echo "SICHERHEIT: STAGING2 erkannt.\n";
echo "MODUS: READ ONLY - KEINE SCHREIBVORGAENGE.\n\n";


/**
 * ============================================================
 * MAGENTO BOOTSTRAP
 * ============================================================
 */

$bootstrap = Bootstrap::create(
    BP,
    $_SERVER
);

$om = $bootstrap->getObjectManager();

try {
    $om->get(
        \Magento\Framework\App\State::class
    )->setAreaCode('adminhtml');
} catch (\Throwable $e) {
}

$collectionFactory = $om->get(
    \Magento\Catalog\Model\ResourceModel\Product\CollectionFactory::class
);

$collection = $collectionFactory
    ->create()
    ->setStoreId(0)
    ->addAttributeToFilter(
        'status',
        1
    )
    ->addAttributeToSelect('*');


/**
 * ============================================================
 * BASIC HELPERS
 * ============================================================
 */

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


function skNormalize(string $text): string
{
    $text = html_entity_decode(
        $text,
        ENT_QUOTES | ENT_HTML5,
        'UTF-8'
    );

    $text = str_ireplace(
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


function skReadable(
    $product,
    string $code
): string {

    $raw = $product->getData(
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

    $attribute = $product
        ->getResource()
        ->getAttribute(
            $code
        );

    if ($attribute) {

        try {

            $value = $attribute
                ->getFrontend()
                ->getValue(
                    $product
                );

            if (is_array($value)) {
                $value = implode(
                    ', ',
                    $value
                );
            }

            $value = skNormalize(
                skClean(
                    $value
                )
            );

            if ($value !== '') {
                return $value;
            }

        } catch (\Throwable $e) {
        }
    }

    return skNormalize(
        skClean(
            $raw
        )
    );
}


/**
 * ============================================================
 * SOURCE QA
 * ============================================================
 */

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

    $length = mb_strlen(
        $text
    );

    for (
        $i = 0;
        $i < $length;
        $i++
    ) {

        $char = mb_substr(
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

    $working = $name;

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


/**
 * ============================================================
 * NUMBERS
 * ============================================================
 */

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

    if (!is_numeric($numeric)) {
        return $value;
    }

    $number =
        (float)$numeric;

    if (
        floor($number)
        ==
        $number
    ) {

        return
            (string)(int)$number;
    }

    return rtrim(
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
 * ============================================================
 * DIMENSION LABELS
 *
 * D = Außendurchmesser
 * d = Innendurchmesser / Bohrung
 *
 * CASE-SENSITIVE.
 * ============================================================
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

    return skLabelMmValue(
        $name,
        'D'
    );
}


function skInnerDiameter(
    string $name
): string {

    return skLabelMmValue(
        $name,
        'd'
    );
}


function skNameLength(
    string $name
): string {

    return skLabelMmValue(
        $name,
        'L'
    );
}


function skNameWidth(
    string $name
): string {

    return skLabelMmValue(
        $name,
        'B'
    );
}


function skNameHeight(
    string $name
): string {

    return skLabelMmValue(
        $name,
        'H'
    );
}


/**
 * ============================================================
 * ROLL LENGTH
 * ============================================================
 */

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


/**
 * ============================================================
 * THICKNESS
 * ============================================================
 */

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


/**
 * ============================================================
 * THREAD
 * ============================================================
 */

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

        return preg_replace(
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

    return preg_replace(
        '/\s*×\s*/u',
        '×',
        $thread
    );
}


/**
 * ============================================================
 * FORMAT
 * ============================================================
 */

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

    if (
        $format === ''
    ) {
        return false;
    }

    $normalizedText =
        mb_strtolower(
            preg_replace(
                '/\s+/u',
                '',
                $text
            )
        );

    $normalizedFormat =
        mb_strtolower(
            preg_replace(
                '/\s+/u',
                '',
                $format
            )
        );

    $normalizedText =
        str_replace(
            'din',
            '',
            $normalizedText
        );

    $normalizedFormat =
        str_replace(
            'din',
            '',
            $normalizedFormat
        );

    return
        strpos(
            $normalizedText,
            $normalizedFormat
        ) !== false;
}


/**
 * ============================================================
 * COLOR
 * ============================================================
 */

function skContainsToken(
    string $text,
    string $token
): bool {

    return (bool)preg_match(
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

        'flieder' =>
            'flieder',

        'magenta' =>
            'magenta',

        'violett' =>
            'violett',

        'pink' =>
            'pink',

        'mint' =>
            'mint',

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


/**
 * ============================================================
 * MATERIAL
 * ============================================================
 */

function skMaterial(
    $product,
    string $name
): string {

    $attribute =
        skReadable(
            $product,
            'magnetwerkstoff'
        );

    $source =
        $attribute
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


/**
 * ============================================================
 * VARIANT FEATURES
 * ============================================================
 */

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


/**
 * ============================================================
 * OPEN SIDE / POCKET FEATURES
 * ============================================================
 */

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


/**
 * ============================================================
 * HOUSING
 * ============================================================
 */

function skHousing(
    string $name
): string {

    if (
        stripos(
            $name,
            'Edelstahlgehäuse'
        ) !== false
    ) {
        return 'Edelstahlgehäuse';
    }

    if (
        stripos(
            $name,
            'Messinggehäuse'
        ) !== false
    ) {
        return 'Messinggehäuse';
    }

    if (
        stripos(
            $name,
            'Metallgehäuse'
        ) !== false
    ) {
        return 'Metallgehäuse';
    }

    if (
        stripos(
            $name,
            'Kunststoffgehäuse'
        ) !== false
    ) {
        return 'Kunststoffgehäuse';
    }

    if (
        stripos(
            $name,
            'Holzgehäuse'
        ) !== false
    ) {
        return 'Holzgehäuse';
    }

    return '';
}


/**
 * ============================================================
 * GENERIC DIMENSIONS
 * ============================================================
 */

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


/**
 * ============================================================
 * EXTRA DATA
 * ============================================================
 */

function skGradeFromName(
    string $name
): string {

    if (
        preg_match(
            '/\bN\d{2}[A-Z]?\b/u',
            $name,
            $m
        )
    ) {

        return
            $m[0];
    }

    return '';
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


/**
 * ============================================================
 * FAMILY
 * ============================================================
 */

function skFamily(
    $product,
    string $name
): string {

    $patterns = [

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

        'metallscheibe' =>
            ['Metallscheibe'],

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
            ['Ampel']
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

    if (
        $material ===
        'Neodym'
    ) {
        return 'neodym';
    }

    if (
        $material ===
        'Ferrit'
    ) {
        return 'ferrit';
    }

    if (
        $material ===
        'Samarium-Cobalt'
    ) {
        return 'smco';
    }

    if (
        $material ===
        'AlNiCo'
    ) {
        return 'alnico';
    }

    return 'fallback';
}


/**
 * ============================================================
 * CTA / TITLE
 * ============================================================
 */

function skCta($product): string
{
    if (
        in_array(
            $product->getTypeId(),
            [
                'configurable',
                'grouped'
            ],
            true
        )
    ) {

        return
            'Jetzt konfigurieren und bestellen.';
    }

    return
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

        if ($core === '') {
            continue;
        }

        if (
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

    if (!empty($clean)) {

        return
            skTitleFromCore(
                $clean[0]
            );
    }

    return
        'Produkt'
        . skSuffix();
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


/**
 * ============================================================
 * MAGNETSYSTEM FEATURES
 * ============================================================
 */

function skMagFeatures(
    string $name
): array {

    $features = [];

    if (
        stripos(
            $name,
            'Innengewinde'
        ) !== false
    ) {
        $features[] =
            'Innengewinde';
    }

    if (
        stripos(
            $name,
            'Außengewinde'
        ) !== false
    ) {
        $features[] =
            'Außengewinde';
    }

    if (
        stripos(
            $name,
            'Gewindebuchse'
        ) !== false
    ) {
        $features[] =
            'Gewindebuchse';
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

    return array_values(
        array_unique(
            $features
        )
    );
}


function skPrimaryFeature(
    array $features
): string {

    $priority = [

        'Gewindebuchse',
        'Innengewinde',
        'Außengewinde',
        'Senkung',
        'Bohrung',
        'h6'
    ];

    foreach (
        $priority
        as $feature
    ) {

        if (
            in_array(
                $feature,
                $features,
                true
            )
        ) {
            return $feature;
        }
    }

    return '';
}


/**
 * ============================================================
 * SENKUNG
 * ============================================================
 */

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
 * MAGNETSYSTEM
 * ============================================================
 */

function skMagnetsystemTitle(
    $product,
    string $name
): string {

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

    $l =
        skNameLength(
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
        .
        (
            stripos(
                $name,
                'Topfmagnet'
            ) !== false
            ?
            'Topfmagnet'
            :
            'Magnetsystem'
        );

    $candidates = [];

    if (
        in_array(
            'Innengewinde',
            $features,
            true
        )
        &&
        in_array(
            'h6',
            $features,
            true
        )
    ) {

        if (
            $thread !== ''
            &&
            $d !== ''
        ) {

            $candidates[] =
                $base
                . ' Innengewinde h6 '
                . $thread
                . ' Ø'
                . $d;
        }

        if ($d !== '') {

            $candidates[] =
                $base
                . ' Innengewinde h6 Ø'
                . $d;
        }

        $candidates[] =
            $base
            . ' Innengewinde h6';
    }

    if (
        $feature !== ''
        &&
        $thread !== ''
    ) {

        $candidates[] =
            $base
            . ' '
            . $feature
            . ' '
            . $thread;
    }

    if (
        $thread !== ''
        &&
        $d !== ''
    ) {

        $candidates[] =
            $base
            . ' '
            . $thread
            . ' Ø'
            . $d;
    }

    if (
        $feature !== ''
        &&
        $d !== ''
    ) {

        $candidates[] =
            $base
            . ' '
            . $feature
            . ' Ø'
            . $d;
    }

    if (
        $d !== ''
        &&
        $l !== ''
    ) {

        $candidates[] =
            $base
            . ' Ø'
            . $d
            . '×'
            . $l;
    }

    if ($feature !== '') {

        $candidates[] =
            $base
            . ' '
            . $feature;
    }

    if ($thread !== '') {

        $candidates[] =
            $base
            . ' '
            . $thread;
    }

    $candidates[] =
        $base;

    return
        skChooseTitle(
            $candidates
        );
}


function skMagnetsystemDescription(
    $product,
    string $name
): string {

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

    $body =
        (
            stripos(
                $name,
                'Topfmagnet'
            ) !== false
        )
        ?
        'Topfmagnet'
        :
        'Magnetsystem';

    if (
        in_array(
            'Gewindebuchse',
            $features,
            true
        )
    ) {
        $body .=
            ' mit Gewindebuchse';
    }

    if (
        in_array(
            'Innengewinde',
            $features,
            true
        )
    ) {
        $body .=
            ' mit Innengewinde';
    }

    if (
        in_array(
            'Außengewinde',
            $features,
            true
        )
    ) {
        $body .=
            ' mit Außengewinde';
    }

    $senkung =
        skSenkungDescription(
            $name
        );

    if (
        $senkung !== ''
    ) {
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
 * RINGMAGNET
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

    $base =
        (
            $material !== ''
            ?
            $material . ' '
            :
            ''
        )
        . 'Ringmagnet';

    $candidates = [];

    if (
        $d !== ''
        &&
        $inner !== ''
        &&
        stripos(
            $name,
            'Senkung'
        ) !== false
    ) {

        $candidates[] =
            $base
            . ' '
            . $d
            . '/'
            . $inner
            . ' Senkung';
    }

    if (
        $d !== ''
        &&
        $inner !== ''
        &&
        $h !== ''
    ) {

        $candidates[] =
            $base
            . ' '
            . $d
            . '/'
            . $inner
            . '×'
            . $h;
    }

    if (
        $d !== ''
        &&
        $inner !== ''
    ) {

        $candidates[] =
            $base
            . ' '
            . $d
            . '/'
            . $inner;
    }

    $candidates[] =
        $base;

    return
        skChooseTitle(
            $candidates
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

    if ($grade !== '') {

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
 * METALLSCHEIBE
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
        return
            'Anschlagkante';
    }

    if (
        stripos(
            $name,
            'Senkung'
        ) !== false
    ) {
        return
            'Senkung';
    }

    if (
        stripos(
            $name,
            'Bohrung'
        ) !== false
    ) {
        return
            'Bohrung';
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

    $base =
        'Metallscheibe';

    $candidates = [];

    if (
        $d !== ''
        &&
        $h !== ''
        &&
        $feature !== ''
    ) {

        $candidates[] =
            $base
            . ' Ø'
            . $d
            . '×'
            . $h
            . ' '
            . $feature;
    }

    if (
        $d !== ''
        &&
        $h !== ''
    ) {

        $candidates[] =
            $base
            . ' Ø'
            . $d
            . '×'
            . $h;
    }

    if (
        $d !== ''
        &&
        $feature !== ''
    ) {

        $candidates[] =
            $base
            . ' Ø'
            . $d
            . ' '
            . $feature;
    }

    if ($feature !== '') {

        $candidates[] =
            $base
            . ' '
            . $feature;
    }

    $candidates[] =
        $base;

    return
        skChooseTitle(
            $candidates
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

        $senkung =
            skSenkungDescription(
                $name
            );

        if ($senkung !== '') {

            $body .=
                ', '
                . $senkung;
        }

    } elseif (
        stripos(
            $name,
            'Bohrung'
        ) !== false
    ) {

        $body .=
            ', mit Bohrung';
    }

    if (
        stripos(
            $name,
            'verzinkt'
        ) !== false
    ) {

        $body .=
            ', verzinkt';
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
 * ORGANISATIONSMAGNET
 * ============================================================
 */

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

    $candidates = [];

    if (
        $d !== ''
        &&
        $color !== ''
    ) {

        $candidates[] =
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

        $candidates[] =
            $base
            . ' '
            . $l
            . '×'
            . $b
            . ' '
            . $color;
    }

    if ($d !== '') {

        $candidates[] =
            $base
            . ' Ø'
            . $d;
    }

    if ($color !== '') {

        $candidates[] =
            $base
            . ' '
            . $color;
    }

    $candidates[] =
        $base;

    return
        skChooseTitle(
            $candidates
        );
}


/**
 * ============================================================
 * FERROPAD
 * ============================================================
 */

function skFerroPadRoot(
    string $name
): string {

    if (
        stripos(
            $name,
            'Whiteboard'
        ) !== false
    ) {

        return
            'FerroPad® Whiteboard';
    }

    return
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

    if (
        stripos(
            $name,
            'lösbar'
        ) !== false
    ) {
        return 'lösbar';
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

    $candidates = [];

    if (
        $size !== ''
        &&
        $color !== ''
        &&
        $feature !== ''
    ) {

        $candidates[] =
            $root
            . ' '
            . $size
            . ' '
            . $color
            . ' '
            . $feature;
    }

    if (
        $size !== ''
        &&
        $feature !== ''
    ) {

        $candidates[] =
            $root
            . ' '
            . $size
            . ' '
            . $feature;
    }

    if (
        $size !== ''
        &&
        $color !== ''
    ) {

        $candidates[] =
            $root
            . ' '
            . $size
            . ' '
            . $color;
    }

    if ($size !== '') {

        $candidates[] =
            $root
            . ' '
            . $size;
    }

    if (
        $color !== ''
        &&
        $feature !== ''
    ) {

        $candidates[] =
            $root
            . ' '
            . $color
            . ' '
            . $feature;
    }

    if ($color !== '') {

        $candidates[] =
            $root
            . ' '
            . $color;
    }

    if ($feature !== '') {

        $candidates[] =
            $root
            . ' '
            . $feature;
    }

    $candidates[] =
        $root;

    return
        skChooseTitle(
            $candidates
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

    $body =
        $root;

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


/**
 * ============================================================
 * MAGNETBAND
 * ============================================================
 */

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

    $candidates = [];

    if (
        $width !== ''
        &&
        $thickness !== ''
        &&
        $variant !== ''
    ) {

        $candidates[] =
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

        $candidates[] =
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

        $candidates[] =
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

        $candidates[] =
            $base
            . ' '
            . $variant;
    }

    $candidates[] =
        $base;

    return
        skChooseTitle(
            $candidates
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


/**
 * ============================================================
 * MAGNETFOLIE - V29
 * ============================================================
 */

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

    $candidates = [];

    /**
     * ========================================================
     * ROLLENWARE
     * ========================================================
     */

    if ($roll !== '') {

        if (
            $width !== ''
            &&
            $thickness !== ''
            &&
            $color !== ''
        ) {

            $candidates[] =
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

            $candidates[] =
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

            $candidates[] =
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

            $candidates[] =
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

            $candidates[] =
                $base
                . ' '
                . $width
                . '×'
                . $thickness;
        }

        if ($color !== '') {

            $candidates[] =
                $base
                . ' '
                . $color;
        }

        if ($variant !== '') {

            $candidates[] =
                $base
                . ' '
                . $variant;
        }

        $candidates[] =
            $base;

        return
            skChooseTitle(
                $candidates
            );
    }

    /**
     * ========================================================
     * PLATTEN / STREIFEN
     * ========================================================
     */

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
                str_replace(
                    [
                        ' × ',
                        ' mm',
                        'Ø '
                    ],
                    [
                        '×',
                        '',
                        'Ø'
                    ],
                    $dims
                );
        }
    }

    /**
     * Wichtig:
     * Farbe / selbstklebend vor reinem Maß.
     */

    if (
        $compactDims !== ''
        &&
        $color !== ''
    ) {

        $candidates[] =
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

        $candidates[] =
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

        $candidates[] =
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

        $candidates[] =
            $base
            . ' '
            . $compactDims
            . '×'
            . $thickness
            . ' '
            . $variant;
    }

    if ($compactDims !== '') {

        $candidates[] =
            $base
            . ' '
            . $compactDims;
    }

    if ($color !== '') {

        $candidates[] =
            $base
            . ' '
            . $color;
    }

    if ($variant !== '') {

        $candidates[] =
            $base
            . ' '
            . $variant;
    }

    $candidates[] =
        $base;

    return
        skChooseTitle(
            $candidates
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


/**
 * ============================================================
 * MAGNETTASCHE
 * ============================================================
 */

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

    $candidates = [];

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

        $candidates[] =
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

        $candidates[] =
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

        $candidates[] =
            $base
            . ' '
            . $format
            . ' '
            . $color;
    }

    if ($formatNeeded) {

        $candidates[] =
            $base
            . ' '
            . $format;
    }

    if (
        $feature !== ''
        &&
        $color !== ''
    ) {

        $candidates[] =
            $base
            . ' '
            . $feature
            . ' '
            . $color;
    }

    if ($feature !== '') {

        $candidates[] =
            $base
            . ' '
            . $feature;
    }

    if ($color !== '') {

        $candidates[] =
            $base
            . ' '
            . $color;
    }

    $candidates[] =
        $base;

    return
        skChooseTitle(
            $candidates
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


/**
 * ============================================================
 * WERTSTROM
 * ============================================================
 */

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

    $candidates = [];

    if (
        $format !== ''
        &&
        !skTextContainsFormat(
            $base,
            $format
        )
    ) {

        $candidates[] =
            $base
            . ' '
            . $format;
    }

    $candidates[] =
        $base;

    return
        skChooseTitle(
            $candidates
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


/**
 * ============================================================
 * BUILD TITLE
 * ============================================================
 */

function skBuildTitle($product): string
{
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
        $family ===
        'magnetsystem'
    ) {

        return
            skMagnetsystemTitle(
                $product,
                $name
            );
    }

    if (
        $family ===
        'metallscheibe'
    ) {

        return
            skMetallscheibeTitle(
                $product,
                $name
            );
    }

    if (
        $family ===
        'magnetband'
    ) {

        return
            skMagnetbandTitle(
                $product,
                $name
            );
    }

    if (
        $family ===
        'magnetfolie'
    ) {

        return
            skMagnetfolieTitle(
                $product,
                $name
            );
    }

    if (
        $family ===
        'ferropad'
    ) {

        return
            skFerroPadTitle(
                $product,
                $name
            );
    }

    if (
        $family ===
        'magnettasche'
    ) {

        return
            skMagnettascheTitle(
                $product,
                $name
            );
    }

    if (
        $family ===
        'wertstrom_magnet'
    ) {

        return
            skWertstromTitle(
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

    $candidates = [];

    if ($thread !== '') {

        $candidates[] =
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

        $candidates[] =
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

        $candidates[] =
            $base
            . ' '
            . $format;
    }

    if (
        $dims !== ''
        &&
        $color !== ''
    ) {

        $candidates[] =
            $base
            . ' '
            . $dims
            . ' '
            . $color;
    }

    if (
        $dims !== ''
        &&
        $variant !== ''
    ) {

        $candidates[] =
            $base
            . ' '
            . $dims
            . ' '
            . $variant;
    }

    if ($dims !== '') {

        $candidates[] =
            $base
            . ' '
            . $dims;
    }

    if ($color !== '') {

        $candidates[] =
            $base
            . ' '
            . $color;
    }

    if ($variant !== '') {

        $candidates[] =
            $base
            . ' '
            . $variant;
    }

    $candidates[] =
        $base;

    return
        skChooseTitle(
            $candidates
        );
}


/**
 * ============================================================
 * BUILD DESCRIPTION
 * ============================================================
 */

function skBuildDescription($product): string
{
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
        $family ===
        'magnetsystem'
    ) {

        return
            skMagnetsystemDescription(
                $product,
                $name
            );
    }

    if (
        $family ===
        'metallscheibe'
    ) {

        return
            skMetallscheibeDescription(
                $product,
                $name
            );
    }

    if (
        $family ===
        'magnetband'
    ) {

        return
            skMagnetbandDescription(
                $product,
                $name
            );
    }

    if (
        $family ===
        'magnetfolie'
    ) {

        return
            skMagnetfolieDescription(
                $product,
                $name
            );
    }

    if (
        $family ===
        'ferropad'
    ) {

        return
            skFerroPadDescription(
                $product,
                $name
            );
    }

    if (
        $family ===
        'magnettasche'
    ) {

        return
            skMagnettascheDescription(
                $product,
                $name
            );
    }

    if (
        $family ===
        'wertstrom_magnet'
    ) {

        return
            skWertstromDescription(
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
 * DUPLICATE CANDIDATES
 * ============================================================
 */

function skDuplicateCores(
    $product,
    string $name,
    string $family
): array {

    $out = [];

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

    /**
     * ========================================================
     * MAGNETFOLIE - V29
     * ========================================================
     */

    if (
        $family ===
        'magnetfolie'
    ) {

        /**
         * Rollenware
         */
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

        /**
         * Platten / Streifen
         */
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
                    str_replace(
                        [
                            ' × ',
                            ' mm',
                            'Ø '
                        ],
                        [
                            '×',
                            '',
                            'Ø'
                        ],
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

    /**
     * Magnetband
     */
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

    /**
     * Magnettaschen
     */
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

    /**
     * Metallscheiben
     */
    if (
        $family ===
        'metallscheibe'
    ) {

        $feature =
            skMetallscheibeFeature(
                $name
            );

        if (
            $diameter !== ''
            &&
            $height !== ''
            &&
            $feature !== ''
        ) {

            $out[] =
                'Metallscheibe Ø'
                . $diameter
                . '×'
                . $height
                . ' '
                . $feature;
        }

        if (
            $diameter !== ''
            &&
            $height !== ''
        ) {

            $out[] =
                'Metallscheibe Ø'
                . $diameter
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

    /**
     * Organisationsmagnete
     */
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

    /**
     * Generisch
     */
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

    $dims =
        skDimensionsFromName(
            $name
        );

    if ($dims !== '') {

        $out[] =
            $base
            . ' '
            . $dims;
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
 * PASS 1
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
 * DUPLICATE RESOLVER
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

        $key =
            mb_strtolower(
                $record['title']
            );

        $groups[$key][] =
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


/**
 * ============================================================
 * FINAL COUNTS
 * ============================================================
 */

$titleCounts = [];
$descriptionCounts = [];

foreach (
    $records
    as $record
) {

    $titleKey =
        mb_strtolower(
            $record['title']
        );

    $descKey =
        mb_strtolower(
            $record['description']
        );

    if (
        !isset(
            $titleCounts[$titleKey]
        )
    ) {

        $titleCounts[$titleKey] =
            0;
    }

    $titleCounts[$titleKey]++;

    if (
        !isset(
            $descriptionCounts[$descKey]
        )
    ) {

        $descriptionCounts[$descKey] =
            0;
    }

    $descriptionCounts[$descKey]++;
}


/**
 * ============================================================
 * WARNINGS
 * ============================================================
 */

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
 * OUTPUT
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

    $titleKey =
        mb_strtolower(
            $record['title']
        );

    $descKey =
        mb_strtolower(
            $record['description']
        );

    $warnings =
        skWarnings(
            $record['family'],
            $record['title'],
            $record['description'],
            $titleCounts[$titleKey],
            $descriptionCounts[$descKey],
            $record['source_quotes_ok']
        );

    if (
        !isset(
            $familyStats[
                $record['family']
            ]
        )
    ) {

        $familyStats[
            $record['family']
        ] =
            0;
    }

    $familyStats[
        $record['family']
    ]++;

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


/**
 * ============================================================
 * SUMMARY
 * ============================================================
 */

echo "\n============================================================\n";
echo " ZUSAMMENFASSUNG V29\n";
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
