<?php
/**
 * Small file-based counter: "at most $max hits per $window seconds per key".
 * Ported from noraphat.dev (app/Core/RateLimit.php). Files live in the system temp
 * folder, outside the web root, which shared hosts give each account.
 */

if (!defined('REG_BOOT')) { http_response_code(404); exit; }

const RL_GUARD = "<?php exit; ?>\n";

/** @return bool true = allowed (and counted), false = limit reached */
function rate_limit_hit(string $bucket, string $key, int $max, int $window): bool
{
    $dir = sys_get_temp_dir() . '/reglab-ratelimit';
    if (!is_dir($dir)) @mkdir($dir, 0700, true);
    $fp = @fopen($dir . '/rl-' . preg_replace('/[^a-z0-9_-]/i', '', $bucket) . '.php', 'c+');
    if (!$fp) {
        return true; // never block students because the temp folder is unwritable
    }
    flock($fp, LOCK_EX);
    $raw = stream_get_contents($fp);
    $data = [];
    if (is_string($raw) && strlen($raw) > strlen(RL_GUARD)) {
        $d = json_decode(substr($raw, strlen(RL_GUARD)), true);
        $data = is_array($d) ? $d : [];
    }
    $now = time();
    foreach ($data as $k => $row) { // drop expired rows
        if ($now - ($row['t'] ?? 0) >= $window) unset($data[$k]);
    }
    $k = hash('sha256', $key);
    $row = $data[$k] ?? ['n' => 0, 't' => $now];
    $allowed = $row['n'] < $max;
    if ($allowed) $row['n']++;
    $data[$k] = $row;
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, RL_GUARD . json_encode($data));
    flock($fp, LOCK_UN);
    fclose($fp);
    return $allowed;
}
