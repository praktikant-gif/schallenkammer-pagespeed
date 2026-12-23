<?php
// Read-only diagnosis on the PageSpeed test shop. Prints no credentials, customer data or SQL literals.
declare(strict_types=1);
$root = '/home/p-btsd26/html/staging-2-kopie/shop-staging';
if (getcwd() !== $root) {
    exit(1);
}
$say = static function (string $label, $value): void {
    echo 'DIAG ' . $label . ': ' . json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR) . "\n";
};

if (($argv[1] ?? '') === 'status') {
    $env = require 'app/etc/env.php';
    $c = $env['db']['connection']['default'];
    if ($c['dbname'] !== 'mysql_w6ri7r') {
        exit(1);
    }
    $db = new PDO('mysql:host=' . $c['host'] . ';dbname=mysql_w6ri7r', $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec('SET SESSION TRANSACTION READ ONLY');
    $prefix = $env['db']['table_prefix'] ?? '';
    $all = static fn (string $sql): array => $db->query($sql)->fetchAll(PDO::FETCH_NUM);
    $say('Zeit', $all('SELECT NOW(), UTC_TIMESTAMP(), VERSION()'));
    $say('Cron zuletzt', $all("SELECT status, COUNT(*), MAX(scheduled_at), MAX(executed_at) FROM {$prefix}cron_schedule GROUP BY status"));
    $say('Cron Suche', $all("SELECT job_code, status, COUNT(*), MAX(finished_at) FROM {$prefix}cron_schedule
        WHERE job_code LIKE 'wyomind%' OR job_code LIKE 'indexer%' OR job_code LIKE '%clean%' GROUP BY job_code, status"));
    $say('Suchserver-Werte', $all("SELECT scope, scope_id, path, IF(path REGEXP 'status|version|compat|can_use|cant_use', LEFT(value, 60), '-'), updated_at
        FROM {$prefix}core_config_data WHERE path LIKE 'wyomind_elasticsearchcore%' AND path REGEXP 'status|version|compat|can' ORDER BY updated_at DESC LIMIT 20"));
    $say('Zuletzt geändert', $all("SELECT scope, scope_id, path, updated_at FROM {$prefix}core_config_data ORDER BY updated_at DESC LIMIT 15"));
    $say('Seitencache', $all("SELECT path, value FROM {$prefix}core_config_data WHERE path IN ('system/full_page_cache/ttl','system/full_page_cache/caching_application')"));
    $say('Indexer', $all("SELECT indexer_id, status, updated FROM {$prefix}indexer_state"));
    $say('Mview', $all("SELECT view_id, mode, status, updated FROM {$prefix}mview_state"));
    $say('Große Tabellen', $all("SELECT table_name, table_rows, ROUND((data_length+index_length)/1048576) mb FROM information_schema.tables
        WHERE table_schema='mysql_w6ri7r' ORDER BY data_length+index_length DESC LIMIT 12"));
    $say('Cachetypen', $env['cache_types'] ?? null);
    $say('Backends', array_map(static fn ($f) => $f['backend'] ?? 'Standard', $env['cache']['frontend'] ?? []));
    $say('Session', $env['session']['save'] ?? null);
    foreach (['var/page_cache', 'var/cache'] as $directory) {
        if (!is_dir($directory)) {
            continue;
        }
        $times = [];
        $bytes = 0;
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)) as $file) {
            if ($file->isFile()) {
                $times[] = $file->getMTime();
                $bytes += $file->getSize();
            }
        }
        sort($times);
        $say($directory, ['Dateien' => count($times), 'MB' => round($bytes / 1048576),
            'älteste' => $times ? gmdate('c', $times[0]) : null, 'neueste' => $times ? gmdate('c', end($times)) : null]);
    }
    exit;
}

$route = $argv[2];
set_time_limit(60);
register_shutdown_function(static function (): void {
    if (($error = error_get_last()) && in_array($error["type"], [E_ERROR, E_PARSE, E_COMPILE_ERROR, E_CORE_ERROR], true)) {
        fwrite(STDERR, "Fatal: " . mb_substr($error["message"], 0, 600) . "\n");
    }
});
$start = microtime(true);
$_SERVER = array_merge($_SERVER, ['HTTP_HOST' => 'pagespeed.schallenkammer.de', 'SERVER_NAME' => 'pagespeed.schallenkammer.de', 'HTTPS' => 'on',
    'SERVER_PORT' => '443', 'REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1', 'SCRIPT_NAME' => '/index.php', 'SCRIPT_FILENAME' => $root . '/pub/index.php',
    'HTTP_USER_AGENT' => 'Mozilla/5.0 (Linux; Android 14; Pixel 8) Chrome/140 Mobile Safari/537.36',
    'REQUEST_URI' => $route . '?diagnose=' . time(), 'QUERY_STRING' => 'diagnose=' . time()]);
$_GET = ['diagnose' => (string) time()];
ob_start();
require $root . '/app/bootstrap.php';
$stat = new \Magento\Framework\Profiler\Driver\Standard\Stat();
\Magento\Framework\Profiler::add(new class ($stat) implements \Magento\Framework\Profiler\DriverInterface {
    public function __construct(private $stat)
    {
    }
    public function start($timerId, array $tags = null)
    {
        $this->stat->start($timerId, microtime(true), 0, 0);
    }
    public function stop($timerId)
    {
        $this->stat->stop($timerId, microtime(true), 0, 0);
    }
    public function clear($timerId = null)
    {
        $this->stat->clear($timerId);
    }
});
\Magento\Framework\Profiler::enable();
$bootstrap = \Magento\Framework\App\Bootstrap::create(BP, $_SERVER);
$connection = $bootstrap->getObjectManager()->get(\Magento\Framework\App\ResourceConnection::class)->getConnection();
$connection->getProfiler()->setEnabled(true);
$app = $bootstrap->createApplication(\Magento\Framework\App\Http::class);
try {
    $response = $app->launch();
} catch (\Throwable $error) {
    fwrite(STDERR, "Fatal: " . get_class($error) . " " . mb_substr($error->getMessage(), 0, 400) . " in " . $error->getFile() . ":" . $error->getLine() . "\n");
    exit(1);
}
$total = microtime(true) - $start;
$html = (string) $response->getContent();
while (ob_get_level()) {
    ob_end_clean();
}
$cache = $response->getHeader('Cache-Control');
$say('Profil ' . $route, ['ms' => round($total * 1000), 'Status' => $response->getHttpResponseCode(), 'Bytes' => strlen($html),
    'Cache-Control' => $cache ? $cache->getFieldValue() : null, 'MB' => round(memory_get_peak_usage() / 1048576)]);
$queries = [];
$sum = 0.0;
$number = 0;
foreach ($connection->getProfiler()->getQueryProfiles() ?: [] as $query) {
    $sql = preg_replace(["~'(?:[^'\\\\]|\\\\.)*'~", '~\b\d+\b~', '~\?(?:\s*,\s*\?)+~', '~\s+~'], ['?', '?', '?', ' '], $query->getQuery());
    $key = mb_substr($sql, 0, 170) . (strlen($sql) > 260 ? ' … ' . mb_substr($sql, -80) : '');
    $queries[$key][0] = ($queries[$key][0] ?? 0) + 1;
    $queries[$key][1] = ($queries[$key][1] ?? 0) + $query->getElapsedSecs() * 1000;
    $sum += $query->getElapsedSecs() * 1000;
    $number++;
}
$say('Datenbank ' . $route, ['Abfragen' => $number, 'ms' => round($sum)]);
$by = static function (int $column) use ($queries): array {
    uasort($queries, static fn ($a, $b) => $b[$column] <=> $a[$column]);
    return array_slice($queries, 0, 9, true);
};
foreach ([1 => 'nach Zeit', 0 => 'nach Anzahl'] as $column => $label) {
    foreach ($by($column) as $sql => [$count, $ms]) {
        $say('SQL ' . $label . ' ' . $route, [$count, round($ms, 1), $sql]);
    }
}
$timers = [];
foreach ($stat->getFilteredTimerIds([\Magento\Framework\Profiler\Driver\Standard\Stat::TIME => 0.012]) as $id) {
    $timers[$id] = [round($stat->fetch($id, 'sum') * 1000), $stat->fetch($id, 'count')];
}
uasort($timers, static fn ($a, $b) => $b[0] <=> $a[0]);
foreach (array_slice($timers, 0, 45, true) as $id => [$ms, $count]) {
    $parts = explode('->', $id);
    $say('Zeit ' . $route, [$ms, $count, count($parts), str_replace([$root . '/', 'Magento\\Framework\\'], '', implode(' > ', array_slice($parts, -2)))]);
}
