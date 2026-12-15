<?php
declare(strict_types=1);

// Sent as a fixed php -r program. Only the JSON request comes from stdin.
const ROOT = '/home/p-btsd26/html/staging-2-kopie/shop-staging';
const STATE = '/home/p-btsd26/.pagespeed-a-w11wuc';
const IDENTITY = ['p-btsd26', 'a-w11wuc', ROOT, 'praktikant-gif/schallenkammer-pagespeed', 'pagespeed-deploy'];
const FLAG = ROOT . '/var/.maintenance.flag';
const PENDING = STATE . '/pending';
const CURRENT = STATE . '/current';
const LIMIT = 33554432;

function ensure(bool $ok, string $reason): void {
    if (!$ok) {
        throw new RuntimeException($reason);
    }
}

function existsAt(string $path): bool {
    clearstatcache(true);
    return is_link($path) || file_exists($path);
}

function physical(string $path): void {
    clearstatcache(true);
    ensure(realpath($path) === $path && is_dir($path), 'unsafe directory');
}

function regular(string $path): void {
    clearstatcache(true);
    ensure(realpath($path) === $path && is_file($path) && stat($path)['nlink'] === 1,
        'unsafe file');
}

function readFileSafe(string $path): string {
    regular($path);
    $bytes = file_get_contents($path);
    ensure($bytes !== false, 'read failed');
    return $bytes;
}

function readJson(string $path): array {
    return json_decode(readFileSafe($path), true, 32, JSON_THROW_ON_ERROR);
}

function sha(string $id): string {
    ensure(preg_match('/^[0-9a-f]{40}$/D', $id) === 1, 'invalid commit');
    return $id;
}

function allowed(string $name): void {
    ensure(preg_match('~^app/(code|design/frontend)/[A-Za-z0-9_./@-]+$~D', $name) === 1,
        'unsafe path');
    foreach (explode('/', $name) as $part) {
        ensure($part !== '' && $part[0] !== '.' && !in_array($part, ['Setup', 'etc'], true),
            'unsafe component');
    }
    ensure(basename($name) !== 'registration.php' &&
        (preg_match('~\.(php|phtml|less|css|js|html|svg|woff2?|png|webp|jpg)$~D', $name) === 1 ||
        (str_contains($name, '/layout/') && str_ends_with($name, '.xml'))), 'unsupported change');
}

function validateState(): void {
    physical(STATE);
    ensure(fileowner(STATE) === (int)$GLOBALS['argv'][1] && (fileperms(STATE) & 0077) === 0,
        'private state directory required');
    ensure(readJson(STATE.'/identity.json') === IDENTITY, 'wrong project, app or path');
}

function validate(): string {
    validateState();
    foreach ([ROOT, ROOT.'/var', ROOT.'/pub'] as $dir) {
        physical($dir);
    }
    foreach (['bin/magento', 'app/etc/env.php', 'pub/index.php'] as $file) {
        regular(ROOT.'/'.$file);
    }
    return sha(trim(readFileSafe(CURRENT)));
}

function atomic(string $path, string $bytes, int $mode = 0600): void {
    physical(dirname($path));
    $tmp = dirname($path).'/.release-'.bin2hex(random_bytes(16));
    $fp = fopen($tmp, 'xb');
    ensure($fp !== false, 'temporary file failed');
    try {
        ensure(chmod($tmp, 0600) && fwrite($fp, $bytes) === strlen($bytes) &&
            fflush($fp) && chmod($tmp, $mode) && fsync($fp), 'write failed');
        ensure(rename($tmp, $path), 'replace failed');
    } finally {
        fclose($fp);
        if (existsAt($tmp)) {
            unlink($tmp);
        }
    }
}

// Empty pins are a hard lock. Only a separately reviewed management release
// after an independent isolation audit may supply trusted Ed25519 public keys.
const ISOLATION_PIN = '';
const RELEASE_PIN = '';

function attestation(string $kind, string $pin, array $expected, int $maxAge, ?array $record = null): void {
    ensure(function_exists('sodium_crypto_sign_verify_detached') && strlen($pin) === 64 &&
        preg_match('/^[0-9a-f]+$/D', $pin) === 1, 'installation disabled: no trusted verifier');
    if ($record === null) {
        $path = STATE.'/'.$kind.'.json';
        regular($path);
        ensure(filesize($path) <= 8192 && !(fileperms($path) & 0022), 'unsafe attestation');
        $record = readJson($path);
    }
    $signature = base64_decode($record['signature'] ?? '', true);
    $issued = $record['issued'] ?? null;
    $expires = $record['expires'] ?? null;
    ensure(is_int($issued) && is_int($expires) && $issued <= time() &&
        $expires > time() && $expires - $issued <= $maxAge, 'invalid attestation lifetime');
    $message = implode("\n", ['mittwald-v1', $kind, ...IDENTITY, ...$expected, $issued, $expires]);
    ensure(is_string($signature) && strlen($signature) === 64 &&
        sodium_crypto_sign_verify_detached($signature, $message, hex2bin($pin)),
        'invalid attestation signature');
}

function requireIsolation(): void {
    attestation('isolation', ISOLATION_PIN, ['isolation-verified'], 2592000);
}

function githubSSH(): string {
    $key = STATE.'/github_readonly';
    $hosts = STATE.'/github_known_hosts';
    foreach ([$key, $hosts] as $path) {
        regular($path);
        ensure(fileowner($path) === (int)$GLOBALS['argv'][1] && is_readable($path) &&
            filesize($path) > 0 && !(fileperms($path) & ($path === $key ? 0077 : 0022)),
            'unsafe GitHub authentication file');
    }
    return 'ssh -F /dev/null -T -oBatchMode=yes -oIdentitiesOnly=yes -oIdentityAgent=none '.
        '-oPreferredAuthentications=publickey -oPasswordAuthentication=no -oKbdInteractiveAuthentication=no '.
        '-oCertificateFile=none -oStrictHostKeyChecking=yes -oGlobalKnownHostsFile=/dev/null '.
        '-oUpdateHostKeys=no -oForwardAgent=no -oClearAllForwardings=yes -oConnectTimeout=15 '.
        '-oIdentityFile='.escapeshellarg($key).' -oUserKnownHostsFile='.escapeshellarg($hosts);
}

// Use argv directly, suppress child diagnostics and drain output without blocking.
function command(array $args): string {
    $env = array_intersect_key(getenv(), array_flip(['PATH', 'HOME', 'LANG', 'LC_ALL']));
    $git = $args[0] === 'git';
    $capture = $git || $args[0] === 'curl';
    if ($git) {
        $env['GIT_TERMINAL_PROMPT'] = '0';
        $env['GIT_NO_REPLACE_OBJECTS'] = '1';
        $env['GIT_CONFIG_GLOBAL'] = '/dev/null';
        $env['GIT_CONFIG_NOSYSTEM'] = '1';
        $env['GIT_SSH_VARIANT'] = 'ssh';
        $env['SSH_ASKPASS_REQUIRE'] = 'never';
        $env['GIT_SSH_COMMAND'] = githubSSH();
    }
    $spec = [['file', '/dev/null', 'r'], ['pipe', 'w'], ['file', '/dev/null', 'w']];
    $process = proc_open($args, $spec, $pipes, $git ? STATE : ROOT, $env);
    ensure(is_resource($process), 'cannot start command');
    $output = '';
    $deadline = hrtime(true) + 900000000000;
    try {
        ensure(stream_set_blocking($pipes[1], false), 'pipe configuration failed');
        do {
            $chunk = fread($pipes[1], 65536);
            ensure($chunk !== false && hrtime(true) < $deadline, 'command timeout or pipe error');
            if ($capture) {
                $output .= $chunk;
                ensure(strlen($output) <= LIMIT, 'response too large');
            }
            if ($chunk === '') {
                usleep(10000);
            }
            $status = proc_get_status($process);
        } while ($status['running']);
        if ($capture) {
            $output .= stream_get_contents($pipes[1]);
            ensure(strlen($output) <= LIMIT, 'response too large');
        }
        ensure($status['exitcode'] === 0, 'command failed: '.($args[2] ?? $args[0]));
    } finally {
        if ($status['running'] ?? true) {
            proc_terminate($process, 9);
        }
        fclose($pipes[1]);
        proc_close($process);
    }
    return $output;
}

function smoke(): void {
    command(['php', 'bin/magento', 'cache:status']);
    $auth = STATE.'/netrc';
    regular($auth);
    ensure((fileperms($auth) & 0077) === 0, 'netrc permissions');
    $pages = readJson(STATE.'/routes.json');
    ensure(count($pages) === 3, 'three routes required');
    $expected = ['cms-index-index'=>'/', 'cms-whiteboards'=>'/whiteboards',
        'catalog-product-view'=>'/magnetfolie-190-roh.html'];
    foreach (['cms-index-index', 'cms-whiteboards', 'catalog-product-view'] as $marker) {
        $route = $pages[$marker] ?? '';
        ensure($route === $expected[$marker] && preg_match('~^/[a-zA-Z0-9_./-]*$~D', $route) === 1 &&
            !str_contains($route, '//') && !str_contains($route, '..'), 'unsafe route');
        $data = command(['curl', '-q', '--silent', '--fail', '--noproxy', '*',
            '--proto', '=https', '--max-time', '30', '--netrc-file', $auth, '-w', '%{http_code}',
            'https://pagespeed.schallenkammer.de'.$route]);
        ensure(str_ends_with($data, '200') && str_contains(substr($data, 0, -3), $marker),
            'storefront check failed: '.$marker);
    }
}

function locales(array $files): array {
    foreach (array_keys($files) as $name) {
        if (!preg_match('/\.(php|phtml|xml)$/D', $name)) {
            foreach (['pub/static', 'var/view_preprocessed'] as $dir) {
                if (existsAt(ROOT.'/'.$dir)) {
                    physical(ROOT.'/'.$dir);
                }
            }
            $langs = readJson(STATE.'/locales.json');
            ensure(array_is_list($langs) && $langs !== [], 'missing locales');
            foreach ($langs as $lang) {
                ensure(preg_match('/^[a-z]{2}_[A-Z]{2}$/D', $lang) === 1, 'invalid locale');
            }
            return $langs;
        }
    }
    return [];
}

function rebuild(array $files): void {
    $langs = locales($files);
    if ($langs) {
        command(['php', 'bin/magento', 'setup:static-content:deploy', '-f', ...$langs]);
    }
    command(['php', 'bin/magento', 'cache:clean']);
}

function maintain(string $token): void {
    if (!existsAt(FLAG)) {
        $fp = fopen(FLAG, 'xb');
        ensure($fp !== false && fwrite($fp, $token) === strlen($token) && fclose($fp),
            'maintenance activation failed');
    }
    ensure(readFileSafe(FLAG) === $token, 'foreign maintenance flag');
}

function releaseFlag(string $token): void {
    ensure(readFileSafe(FLAG) === $token && unlink(FLAG), 'maintenance ownership lost');
}

function checksum(string $path): string {
    regular($path);
    return hash_file('sha256', $path);
}

function restore(string $token, bool $automatic = false): void {
    ensure(preg_match('/^[a-f0-9]{32}$/D', $token) === 1, 'invalid backup ID');
    $folder = STATE.'/'.$token;
    $manifest = readJson($folder.'/manifest.json');
    $base = sha($manifest['base']);
    $head = sha($manifest['head']);
    $active = validate();
    $recovering = existsAt(PENDING);
    if ($recovering) {
        ensure(readFileSafe(PENDING) === $token && in_array($active, [$base, $head], true),
            'wrong recovery');
    } else {
        ensure($active === $head && !existsAt(FLAG), 'stale backup or maintenance');
    }
    $files = $manifest['files'];
    ensure(is_array($files) && $files !== [], 'empty manifest');
    foreach ($files as $name => [$old, $new, $mode]) {
        allowed($name);
        if ($old === null) {
            $dst = ROOT.'/'.$name;
            physical(dirname($dst));
            ensure(($recovering && !existsAt($dst)) || checksum($dst) === $new, 'new file drift');
            continue;
        }
        ensure(checksum($folder.'/'.$name) === $old &&
            in_array(checksum(ROOT.'/'.$name), $recovering ? [$old, $new] : [$new], true) &&
            is_int($mode) && $mode >= 0 && $mode <= 0777, 'backup or target mismatch');
    }
    if (!$recovering) {
        atomic(PENDING, $token);
    }
    maintain($token);
    foreach ($files as $name => [$old, $new, $mode]) {
        $dst = ROOT.'/'.$name;
        if ($old === null) {
            if (existsAt($dst)) {
                ensure(checksum($dst) === $new && unlink($dst), 'new file changed');
            }
            continue;
        }
        $backup = readFileSafe($folder.'/'.$name);
        ensure(hash('sha256', $backup) === $old, 'backup changed');
        atomic($dst, $backup, $mode);
        ensure(checksum($dst) === $old, 'restore verification failed');
    }
    rebuild($files);
    releaseFlag($token);
    try {
        smoke();
    } catch (Throwable $e) {
        maintain($token);
        throw $e;
    }
    atomic(CURRENT, $base);
    ensure(unlink(PENDING), 'pending cleanup failed');
    echo ($automatic ? 'AUTO-ROLLBACK OK ' : 'ROLLBACK OK '), $token, PHP_EOL;
}

function deploy(array $request): void {
    requireIsolation();
    $base = sha($request['base']);
    $head = sha($request['head']);
    ensure($base !== $head && validate() === $base, 'baseline mismatch');
    ensure(!existsAt(PENDING) && !existsAt(FLAG), 'pending recovery or maintenance');
    $changes = $request['changes'];
    ensure(is_array($changes) && $changes !== [], 'empty release');
    foreach (array_keys($changes) as $name) {
        allowed($name);
    }
    locales($changes);
    smoke();
    $token = bin2hex(random_bytes(16));
    $folder = STATE.'/'.$token;
    ensure(mkdir($folder, 0700), 'backup directory failed');
    $files = [];
    $size = 0;
    foreach ($changes as $name => [$expected, $encoded]) {
        $dst = ROOT.'/'.$name;
        if ($expected === null) {
            ensure(defined('MITTWALD_PULL') && !existsAt($dst), 'addition collision');
            physical(dirname($dst));
        } else {
            ensure(checksum($dst) === $expected, 'server drift');
        }
        $data = base64_decode($encoded, true);
        ensure($data !== false && ($size += strlen($data)) <= LIMIT, 'invalid release data');
        if ($expected !== null) {
            $backup = $folder.'/'.$name;
            if (!is_dir(dirname($backup))) {
                ensure(mkdir(dirname($backup), 0700, true), 'backup path failed');
            }
            atomic($backup, readFileSafe($dst));
            ensure(checksum($backup) === $expected, 'backup verification failed');
        }
        if (preg_match('/\.(php|phtml)$/D', $name)) {
            $tmp = $folder.'/.lint';
            atomic($tmp, $data);
            try {
                command(['php', '-l', $tmp]);
            } finally {
                unlink($tmp);
            }
        }
        $files[$name] = [$expected, hash('sha256', $data), $expected === null ? 0644 : fileperms($dst) & 0777];
    }
    atomic($folder.'/manifest.json', json_encode(compact('base', 'head', 'files'), JSON_THROW_ON_ERROR));
    echo 'BACKUP ', $token, PHP_EOL;
    atomic(PENDING, $token);
    try {
        maintain($token);
        foreach ($files as $name => [$old, $new, $mode]) {
            $dst = ROOT.'/'.$name;
            if ($old === null) {
                physical(dirname($dst));
                $stage = $folder.'/.add';
                atomic($stage, base64_decode($changes[$name][1], true), $mode);
                ensure(link($stage, $dst) && unlink($stage), 'exclusive addition failed');
            } else {
                ensure(checksum($dst) === $old, 'late drift');
                atomic($dst, base64_decode($changes[$name][1], true), $mode);
            }
            ensure(checksum($dst) === $new, 'write verification failed');
        }
        rebuild($files);
        releaseFlag($token);
        smoke();
        if (defined('EVENT_CHECKS')) {
            echo 'VERIFY ', $head, PHP_EOL;
            flush();
            ensure(eventLine(1500) === 'PASS '.$head, 'external checks failed');
        }
        atomic(CURRENT, $head);
        ensure(unlink(PENDING), 'pending cleanup failed');
    } catch (Throwable $e) {
        restore($token, true);
        throw $e;
    }
    echo 'DEPLOY OK ', $head, PHP_EOL;
}

function worker(?callable $pull = null): void {
    ensure(PHP_SAPI === 'cli', 'CLI required');
    ensure(PHP_VERSION_ID >= 80200 && PHP_VERSION_ID < 80300, 'PHP 8.2 required');
    ensure(preg_match('/^[0-9]+$/D', $GLOBALS['argv'][1] ?? '') === 1, 'missing account ID');
    foreach (['proc_open', 'proc_get_status', 'proc_terminate', 'proc_close', 'fsync', 'flock'] as $fn) {
        ensure(function_exists($fn), 'missing PHP function '.$fn);
    }
    if (function_exists('pcntl_async_signals') && function_exists('pcntl_signal')) {
        pcntl_async_signals(true);
        foreach ([SIGHUP, SIGTERM, SIGINT] as $signal) {
            pcntl_signal($signal, static function () {
                throw new RuntimeException('worker interrupted');
            });
        }
    }
    if ($pull === null) {
        validate();
    } else {
        validateState();
    }
    $path = STATE.'/lock';
    if (existsAt($path)) {
        regular($path);
    }
    $lock = fopen($path, 'c');
    ensure($lock !== false && flock($lock, LOCK_EX | LOCK_NB), 'deployment locked');
    if ($pull !== null) {
        $pull();
        return;
    }
    $request = json_decode(stream_get_contents(STDIN, 2 * LIMIT + 1), true, 32, JSON_THROW_ON_ERROR);
    if (isset($request['rollback'])) {
        restore($request['rollback']);
    } else {
        deploy($request);
    }
}

if (defined('MITTWALD_PULL')) {
    return;
}

try {
    worker();
} catch (Throwable $error) {
    fwrite(STDERR, ($error instanceof RuntimeException ? $error->getMessage() : 'invalid request or runtime error').PHP_EOL);
    exit(1);
}
