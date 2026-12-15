<?php
declare(strict_types=1);

// Install these management files separately. Never include a file from the Git cache.
const MITTWALD_PULL = true;
require __DIR__.'/worker.php';

const CACHE = STATE.'/source.git';
const REF = 'refs/heads/pagespeed-deploy';
const APPROVAL = STATE.'/install.sha';
const SSH_SOURCE = 'git@github.com:praktikant-gif/schallenkammer-pagespeed.git';


function gitCommand(string ...$args): string {
    return command(['git', '--git-dir='.CACHE, '-c', 'core.hooksPath=/dev/null',
        '-c', 'fetch.fsckObjects=true', '-c', 'protocol.allow=never',
        '-c', 'protocol.ssh.allow=always', '-c', 'protocol.https.allow=never',
        '-c', 'http.followRedirects=false', '-c', 'gc.auto=0', ...$args]);
}

function fetchHead(): string {
    $transport = existsAt(STATE.'/transport') ? trim(readFileSafe(STATE.'/transport')) : 'ssh';
    ensure($transport === 'ssh', 'invalid transport');
    $url = SSH_SOURCE;
    githubSSH(); // Validate both files before creating any Git cache.
    if (!existsAt(CACHE)) {
        ensure(mkdir(CACHE, 0700), 'cache creation failed');
        command(['git', 'init', '--quiet', '--bare', '--template=', '--initial-branch=pagespeed-deploy', CACHE]);
    }
    physical(CACHE);
    ensure(fileowner(CACHE) === (int)$GLOBALS['argv'][1] && (fileperms(CACHE) & 0077) === 0,
        'unsafe Git cache');
    regular(CACHE.'/config');
    ensure(trim(gitCommand('rev-parse', '--is-bare-repository')) === 'true', 'bare cache required');
    ensure(trim(gitCommand('ls-remote', '--get-url', $url)) === $url, 'unexpected repository rewrite');
    // No forced update. Git rejects non-fast-forward changes to a local heads ref.
    gitCommand('fetch', '--no-tags', '--no-recurse-submodules', '--no-write-fetch-head',
        '--no-auto-maintenance', $url, REF.':'.REF);
    return sha(trim(gitCommand('rev-parse', '--verify', REF.'^{commit}')));
}

function changesBetween(string $base, string $head): array {
    $raw = gitCommand('diff-tree', '--no-commit-id', '-r', '-z', '--raw', '--no-abbrev',
        '--no-renames', '--no-ext-diff', $base, $head, '--');
    $items = explode("\0", $raw);
    ensure(array_pop($items) === '' && count($items) % 2 === 0, 'invalid Git diff');
    $changes = [];
    $size = 0;
    for ($i = 0; $i < count($items); $i += 2) {
        $name = $items[$i + 1];
        if (str_starts_with($name, 'scripts/mittwald/') || str_starts_with($name, '.github/')) {
            continue;
        }
        allowed($name);
        if (preg_match('/^:000000 100644 0{40} ([0-9a-f]{40}) A$/D', $items[$i], $added)) {
            physical(dirname(ROOT."/".$name));
            ensure(!existsAt(ROOT."/".$name), "addition collision");
            $old = null;
            $blob = $added[1];
        } else {
            ensure(preg_match('/^:(100644|100755) (100644|100755) ([0-9a-f]{40}) ([0-9a-f]{40}) M$/D',
                $items[$i], $parts) === 1 && $parts[1] === $parts[2], 'only additions and edits supported');
            $old = hash('sha256', gitCommand('cat-file', 'blob', $parts[3]));
            $blob = $parts[4];
        }
        $data = gitCommand('cat-file', 'blob', $blob);
        $size += strlen($data);
        ensure($size <= LIMIT, 'release too large');
        $changes[$name] = [$old, base64_encode($data)];
    }
    return $changes;
}

function eventLine(int $timeout): string {
    $in = [STDIN];
    $write = $except = null;
    ensure(stream_select($in, $write, $except, $timeout) === 1, 'event timeout');
    $line = fgets(STDIN, 2048);
    ensure(is_string($line) && str_ends_with($line, "\n"), 'event disconnected');
    return trim($line);
}

function eventRelease(): void {
    requireIsolation();
    ensure(!existsAt(PENDING) && !existsAt(FLAG) && !existsAt(APPROVAL), 'not ready');
    $base = validate();
    $head = fetchHead();
    echo 'READY ', $base, ' ', $head, PHP_EOL;
    flush();
    if ($head === $base) {
        return;
    }
    $proof = json_decode(eventLine(600), true, 8, JSON_THROW_ON_ERROR);
    ensure(ISOLATION_PIN !== RELEASE_PIN, 'separate signers required');
    attestation('release', RELEASE_PIN, ['checks-passed', $base, $head], 3600, $proof);
    atomic(STATE.'/release.json', json_encode($proof, JSON_THROW_ON_ERROR));
    define('EVENT_CHECKS', true);
    pull(['--auto-install']);
}

function pull(array $args): void {
    if ($args === ['--check-event']) {
        $base = validate();
        ensure(!existsAt(PENDING) && !existsAt(FLAG) && !existsAt(APPROVAL), 'not ready');
        requireIsolation();
        ensure(RELEASE_PIN !== ISOLATION_PIN && preg_match('/^[0-9a-f]{64}$/D', RELEASE_PIN), 'invalid pins');
        $head = fetchHead();
        smoke();
        echo 'CHECKED ', $base, ' ', $head, ' ', RELEASE_PIN, PHP_EOL;
        return;
    }
    if ($args === ['--event']) {
        eventRelease();
        return;
    }
    $mode = $args[0] ?? '--fetch';
    if ($mode === '--rollback' && count($args) === 2) {
        restore($args[1]);
        return;
    }
    ensure(in_array($mode, ['--fetch', '--install', '--auto-install'], true) && count($args) <= 1,
        'usage: pull.sh [--fetch | --install | --auto-install | --rollback BACKUP_ID]');
    if ($mode !== '--fetch') {
        requireIsolation();
        ensure(!existsAt(PENDING), 'pending recovery');
    }
    if ($mode === '--install') {
        ensure(existsAt(APPROVAL), 'installation disabled');
        regular(APPROVAL);
        ensure(fileowner(APPROVAL) === (int)$GLOBALS['argv'][1] && (fileperms(APPROVAL) & 0077) === 0,
            'unsafe approval');
        $approved = sha(trim(readFileSafe(APPROVAL)));
    }
    $head = fetchHead();
    echo 'FETCH OK ', $head, PHP_EOL;
    if ($mode === '--fetch' && !existsAt(CURRENT)) {
        echo 'BASELINE UNSET', PHP_EOL;
        return;
    }
    $base = sha(trim(readFileSafe(CURRENT)));
    if ($mode === '--install') {
        ensure($head === $approved, 'branch tip does not match approval');
    }
    if ($base === $head) {
        echo 'UP TO DATE', PHP_EOL;
        return;
    }
    ensure(trim(gitCommand('merge-base', $base, $head)) === $base, 'not a descendant of installed version');
    if ($mode === '--fetch') {
        echo 'UPDATE AVAILABLE ', $base, ' -> ', $head, PHP_EOL;
        return;
    }
    if ($mode === '--auto-install') {
        ensure(RELEASE_PIN !== ISOLATION_PIN && !existsAt(APPROVAL), 'ambiguous approval');
        ensure(!existsAt(STATE.'/attempt-'.$head), 'release already attempted');
        attestation('release', RELEASE_PIN, ['checks-passed', $base, $head], 3600);
    }
    $changes = changesBetween($base, $head);
    ensure($changes !== [], 'no deployable changes');
    validate();
    ensure(!existsAt(FLAG), 'maintenance active');
    // Consume this exact release once. Neither retries nor rollback re-arm it.
    requireIsolation();
    if ($mode === '--auto-install') {
        attestation('release', RELEASE_PIN, ['checks-passed', $base, $head], 3600);
        $attempt = fopen(STATE.'/attempt-'.$head, 'xb');
        ensure($attempt !== false && fclose($attempt), 'release already attempted');
    } else {
        ensure(trim(readFileSafe(APPROVAL)) === $head && unlink(APPROVAL), 'approval changed');
    }
    deploy(compact('base', 'head', 'changes'));
}

try {
    ensure(__DIR__ === STATE.'/admin', 'management path mismatch');
    foreach ([__DIR__, __FILE__, __DIR__.'/worker.php', __DIR__.'/pull.sh'] as $path) {
        ensure(fileowner($path) === (int)$argv[1] && !(fileperms($path) & 0022), 'unsafe management permissions');
    }
    // Keep Git data private without changing Magento's inherited umask.
    $mask = umask(0077);
    worker(static function () use ($argv, $mask) {
        umask($mask);
        pull(array_slice($argv, 2));
    });
} catch (Throwable $error) {
    fwrite(STDERR, ($error instanceof RuntimeException ? $error->getMessage() : 'pull failed').PHP_EOL);
    exit(1);
}
