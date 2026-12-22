<?php

declare(strict_types=1);

require 'app/bootstrap.php';

const BOOTSTRAP = <<<'HTML'
<script id="pagespeed-cookieyes-loader">
(function () {
    var placeholder = document.currentScript.previousElementSibling;
    var original = placeholder.content.firstElementChild;
    var events = ['scroll', 'pointerdown', 'keydown', 'touchstart'];
    var started = false;
    var timer;

    function start() {
        if (started) return;
        started = true;
        window.clearTimeout(timer);
        events.forEach(function (event) {
            window.removeEventListener(event, start, true);
        });
        var script = document.createElement('script');
        Array.prototype.forEach.call(original.attributes, function (attribute) {
            script.setAttribute(attribute.name, attribute.value);
        });
        if (original.nonce) script.nonce = original.nonce;
        placeholder.replaceWith(script);
    }

    events.forEach(function (event) {
        window.addEventListener(event, start, {capture: true, passive: true});
    });
    timer = window.setTimeout(start, 4500);
    window.addEventListener('load', function () {
        if (!started && typeof window.requestIdleCallback === 'function') {
            window.requestIdleCallback(start);
        }
    }, {once: true});
}());
</script>
HTML;

function deferCookieYes(string $value): string
{
    $pattern = '~<script\b(?=[^>]*\ssrc\s*=\s*(["\x27])https://cdn-cookieyes\.com/client_data/'
        . '[a-z0-9_-]+/script\.js(?:\?[^"\x27<>\s]*)?\1)[^>]*>\s*</script>~i';
    if (str_contains($value, 'pagespeed-cookieyes-loader')
        || preg_match_all($pattern, $value, $matches, PREG_OFFSET_CAPTURE) !== 1
        || preg_match('~googletagmanager\.com|google-analytics\.com|analytics\.google\.com|gtag\s*\(~i', $value)
    ) {
        throw new RuntimeException('CookieYes tag or consent dependencies did not match');
    }
    [$tag, $offset] = $matches[0][0];
    return substr_replace($value, '<template>' . $tag . '</template>' . BOOTSTRAP, $offset, strlen($tag));
}

$mode = $argv[1] ?? '';
$backup = $argv[2] ?? '';
if (!in_array($mode, ['apply', 'rollback'], true)
    || BP !== '/home/p-btsd26/html/staging-2-kopie/shop-staging'
    || !preg_match('~^var/(?:pagespeed-sprint-3-[0-9]+|pagespeed-fix-cookieyes/3-(?:501|601))/consent-config\.json$~', $backup)
) {
    exit(2);
}

$bootstrap = \Magento\Framework\App\Bootstrap::create(BP, $_SERVER);
$resource = $bootstrap->getObjectManager()->get(\Magento\Framework\App\ResourceConnection::class);
$db = $resource->getConnection();
$table = $resource->getTableName('core_config_data');
$db->beginTransaction();
try {
    $rows = $db->fetchAll($db->select()->from($table, ['config_id', 'scope_id', 'value'])
        ->where('scope = ?', 'stores')->where('scope_id IN (?)', [1, 2])
        ->where('path = ?', 'design/head/includes')->order('scope_id')->forUpdate());
    if (array_map('intval', array_column($rows, 'scope_id')) !== [1, 2]) {
        throw new RuntimeException('Expected exactly the two verified CookieYes store rows');
    }

    if ($mode === 'apply') {
        $snapshot = [];
        foreach ($rows as $row) {
            $snapshot[$row['config_id']] = [
                'original' => $row['value'],
                'candidate' => deferCookieYes($row['value']),
            ];
        }
        $json = json_encode($snapshot, JSON_THROW_ON_ERROR);
        $handle = fopen($backup, 'xb');
        if (!$handle || fwrite($handle, $json) !== strlen($json) || !fflush($handle)) {
            throw new RuntimeException('The configuration backup could not be written');
        }
        fclose($handle);
    } else {
        $snapshot = json_decode(file_get_contents($backup), true, 512, JSON_THROW_ON_ERROR);
    }

    foreach ($rows as $row) {
        $id = $row['config_id'];
        $saved = $snapshot[$id] ?? null;
        if ($saved === null || !in_array($row['value'], [$saved['original'], $saved['candidate']], true)) {
            throw new RuntimeException('The current configuration differs from the verified backup');
        }
        $target = $saved[$mode === 'apply' ? 'candidate' : 'original'];
        if ($row['value'] !== $target) {
            $db->update($table, ['value' => $target], ['config_id = ?' => $id]);
        }
    }
    $db->commit();
    echo "CookieYes stores/1 und stores/2: $mode bestätigt\n";
} catch (Throwable $failure) {
    $db->rollBack();
    $known = [
        'CookieYes tag or consent dependencies did not match',
        'Expected exactly the two verified CookieYes store rows',
        'The configuration backup could not be written',
        'The current configuration differs from the verified backup',
    ];
    $reason = in_array($failure->getMessage(), $known, true)
        ? $failure->getMessage()
        : get_class($failure);
    fwrite(STDERR, "::error::CookieYes-Transaktion zurückgenommen: $reason\n");
    exit(1);
}
