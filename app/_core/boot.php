<?php
/**
 * Shared bootstrap for every page and API endpoint of the register lab.
 * Each version folder (v1..v5) is a set of thin files that call reg_boot(__DIR__);
 * the version's behaviour comes from that folder's version.php.
 */

const REG_BOOT = true;

require __DIR__ . '/rules.php';
require __DIR__ . '/flow.php';

/** @return array{version:string, ui:array, api:array, login_ok:bool} */
function reg_boot(string $versionDir): array
{
    static $ctx = null;
    if ($ctx) return $ctx;

    // ชุด Day 2 เก็บโค้ดไว้ที่ app/web/ ที่เดียว แล้วเอาไฟล์ของ v4 v5 มาวางทับ
    // ชื่อเวอร์ชันจึงอ่านจาก 'name' ใน version.php · ถ้าไม่มี ใช้ชื่อโฟลเดอร์แบบเดิม (v1..v5)
    $folder = basename($versionDir);
    if (!preg_match('/^(v[1-5]|web)$/', $folder)) {
        http_response_code(404);
        exit;
    }
    $flags = require $versionDir . '/version.php';
    $version = $flags['name'] ?? $folder;
    if (!preg_match('/^v[1-5]$/', $version)) {
        http_response_code(500);
        exit('version.php ต้องมี \'name\' => \'v1\'..\'v5\'');
    }
    unset($flags['name']);
    $ctx = ['version' => $version] + $flags;
    reg_session();
    return $ctx;
}

function reg_session(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_name('REGLAB');
        session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
        session_start();
    }
}

/** URL path of the register folder, e.g. "/register", from any page or API under it. */
function reg_root_path(): string
{
    return preg_replace('#/(v[1-5]|web|data)/.*$#', '', $_SERVER['SCRIPT_NAME'] ?? '');
}

/**
 * The browser's owner id (cookie reg_owner). Rows written from this browser carry it,
 * and the data page shows a browser only its own rows. Created on the first registration.
 */
function owner_id(bool $create = false): ?string
{
    $id = $_COOKIE['reg_owner'] ?? '';
    if (is_string($id) && preg_match('/^[0-9a-f]{32}$/', $id)) return $id;
    if (!$create) return null;

    $id = bin2hex(random_bytes(16));
    setcookie('reg_owner', $id, [
        'expires' => time() + 30 * 86400,
        'path' => (reg_root_path() ?: '') . '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    $_COOKIE['reg_owner'] = $id;
    return $id;
}

function reg_config(): array
{
    static $cfg = null;
    if ($cfg === null) {
        $file = __DIR__ . '/../config.php';
        if (!is_file($file)) {
            http_response_code(500);
            exit('register/config.php is missing: copy config.sample.php and fill in the database settings.');
        }
        $cfg = (static function (string $file): array {
            $returned = require $file;
            if (is_array($returned)) {
                return $returned; // older config.php that returns the whole array
            }
            // config.php only sets variables, in the same style as POSNAME's connect file
            return [
                'db' => [
                    'host' => $System_DataBase_HostName ?? 'localhost',
                    'port' => $System_DataBase_Port ?? 3306,
                    'name' => $db ?? '',
                    'user' => $System_DataBase_UserName ?? '',
                    'pass' => $System_DataBase_Password ?? '',
                ],
                'admin_key' => $admin_key ?? '',
            ];
        })($file);
    }
    return $cfg;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = reg_config()['db'];
        $pdo = new PDO(
            sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['host'], $c['port'] ?? 3306, $c['name']),
            $c['user'],
            $c['pass'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
    }
    return $pdo;
}

function db_one(string $sql, array $params = []): ?array
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->fetch() ?: null;
}

function db_exec(string $sql, array $params = []): int
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->rowCount();
}

function h($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

function redirect(string $to): void
{
    header('Location: ' . $to);
    exit;
}

/** Request body as an array: JSON, form-encoded or multipart. */
function request_data(): array
{
    $type = $_SERVER['CONTENT_TYPE'] ?? '';
    if (str_contains($type, 'application/json')) {
        $data = json_decode(file_get_contents('php://input') ?: '', true);
        return is_array($data) ? $data : [];
    }
    return $_POST;
}

function str_field(array $data, string $key): string
{
    $v = $data[$key] ?? '';
    return is_scalar($v) ? trim((string) $v) : '';
}

/** Every API answer has the same shape so each step can hand its auth_id to the next. */
function api_reply(int $status, array $body): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($body + ['ok' => $status < 300, 'auth_id' => null, 'step' => null, 'next' => null, 'message' => null, 'errors' => (object) []], JSON_UNESCAPED_UNICODE);
    exit;
}

function require_method(string $method): void
{
    if ($_SERVER['REQUEST_METHOD'] !== $method) {
        header('Allow: ' . $method);
        api_reply(405, ['message' => "ใช้ได้เฉพาะ $method"]);
    }
}

function current_member(string $version): ?array
{
    $id = $_SESSION['member'][$version] ?? null;
    return $id ? db_one('SELECT * FROM lab_members WHERE id = ?', [$id]) : null;
}

function upload_url(?string $file): ?string
{
    // absolute path from the register folder, so pages (vN/) and the API (vN/api/) agree
    return $file ? reg_root_path() . '/uploads/' . rawurlencode($file) : null;
}
