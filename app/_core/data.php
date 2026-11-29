<?php
/**
 * Data page (register/data/): lets a student look at the rows their own browser wrote,
 * by browsing a table or running a SELECT. Instructor mode (admin_key in config.php)
 * shows every row. SQL is parsed by sql_practice.php and run over PHP arrays; it never
 * reaches MySQL, and password hashes never leave the server (only their type does).
 */

require_once __DIR__ . '/boot.php';
require_once __DIR__ . '/sql_practice.php';
require_once __DIR__ . '/ratelimit.php';

const DATA_MAX_FETCH = 2000;

function data_boot(): void
{
    reg_session();
}

function is_instructor(): bool
{
    return ($_SESSION['reg_admin'] ?? false) === true;
}

/** Rows of one virtual table for the current viewer, typed for SqlPractice. */
function data_rows(string $table): array
{
    $owner = owner_id();
    if (!is_instructor() && !$owner) return [];
    $scope = is_instructor() ? '' : 'WHERE owner = ?';
    $params = is_instructor() ? [] : [$owner];

    if ($table === 'members') {
        $st = db()->prepare("SELECT id, version, student_id, first_name, last_name, email, phone, photo, password_hash, auth_id, created_at, updated_at
                             FROM lab_members $scope ORDER BY updated_at DESC, id DESC LIMIT " . DATA_MAX_FETCH);
        $st->execute($params);
        return array_map(function (array $r): array {
            $r['id'] = (int) $r['id'];
            $r['password_type'] = password_type($r['password_hash']);
            unset($r['password_hash']);
            return $r;
        }, $st->fetchAll());
    }
    if ($table === 'flows') {
        $st = db()->prepare("SELECT auth_id, version, step, accepted, student_id, created_at, expires_at
                             FROM lab_reg_flows $scope ORDER BY created_at DESC LIMIT " . DATA_MAX_FETCH);
        $st->execute($params);
        return array_map(function (array $r): array {
            $r['step'] = (int) $r['step'];
            $r['accepted'] = (bool) $r['accepted'];
            return $r;
        }, $st->fetchAll());
    }
    throw new InvalidArgumentException('ไม่พบตารางนี้');
}

function password_type(string $hash): string
{
    if (preg_match('/^[0-9a-f]{32}$/i', $hash)) return 'md5';
    $info = password_get_info($hash);
    return $info['algoName'] !== 'unknown' ? $info['algoName'] : 'unknown';
}

function data_reply(int $status, array $body): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}

/** JSON POSTs only, from this site: a cross-site form cannot send application/json. */
function data_require_json_post(): array
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') data_reply(405, ['error' => ['message' => 'ใช้ได้เฉพาะ POST']]);
    if (!str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
        data_reply(415, ['error' => ['message' => 'ต้องส่งเป็น JSON']]);
    }
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin !== '' && parse_url($origin, PHP_URL_HOST) !== parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST)) {
        data_reply(403, ['error' => ['message' => 'ไม่อนุญาตให้เรียกจากเว็บอื่น']]);
    }
    $body = json_decode(file_get_contents('php://input', false, null, 0, 4096) ?: '', true);
    return is_array($body) ? $body : [];
}

/** GET data/api/table.php?table=members&page=1&per_page=10&sort=updated_at&direction=desc&q=... */
function api_data_table(): void
{
    data_boot();
    $table = (string) ($_GET['table'] ?? 'members');
    if (!isset(SqlPractice::COLUMNS[$table])) data_reply(404, ['error' => ['message' => 'ไม่พบตารางนี้']]);

    $columns = array_keys(SqlPractice::COLUMNS[$table]);
    $rows = data_rows($table);

    $q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
    if ($q !== '') {
        $rows = array_values(array_filter($rows, function (array $r) use ($q): bool {
            foreach ($r as $v) {
                if ($v !== null && mb_stripos(is_bool($v) ? ($v ? 'true' : 'false') : (string) $v, $q) !== false) return true;
            }
            return false;
        }));
    }
    $sort = in_array($_GET['sort'] ?? '', $columns, true) ? $_GET['sort'] : null;
    if ($sort) {
        $dir = strtolower((string) ($_GET['direction'] ?? 'asc')) === 'desc' ? -1 : 1;
        usort($rows, fn(array $a, array $b): int => (($a[$sort] ?? null) <=> ($b[$sort] ?? null)) * $dir);
    }

    $per = max(1, min(25, (int) ($_GET['per_page'] ?? 10)));
    $total = count($rows);
    $pages = max(1, (int) ceil($total / $per));
    $page = max(1, min($pages, (int) ($_GET['page'] ?? 1)));
    $slice = array_slice($rows, ($page - 1) * $per, $per);

    data_reply(200, ['data' => [
        'table' => $table,
        'schema' => SqlPractice::schema($table),
        'columns' => $columns,
        'rows' => array_map(fn(array $r) => array_intersect_key(array_merge(array_fill_keys($columns, null), $r), array_flip($columns)), $slice),
        'total' => $total, 'page' => $page, 'pages' => $pages, 'per_page' => $per,
        'instructor' => is_instructor(),
    ]]);
}

/** POST data/api/query.php {"sql": "SELECT ..."} */
function api_data_query(): void
{
    data_boot();
    $body = data_require_json_post();
    $who = is_instructor() ? 'instructor:' . session_id() : (owner_id() ?? 'ip:' . ($_SERVER['REMOTE_ADDR'] ?? ''));
    $limit = (int) (reg_config()['query_limit_per_minute'] ?? 60);
    if (!rate_limit_hit('data-query', $who, $limit, 60)) {
        data_reply(429, ['error' => ['message' => "รันได้ไม่เกิน $limit ครั้งต่อนาที รอสักครู่แล้วลองใหม่"]]);
    }
    try {
        $ast = SqlPractice::parse(is_string($body['sql'] ?? null) ? $body['sql'] : '');
        $result = SqlPractice::execute($ast, data_rows($ast['table']));
    } catch (InvalidArgumentException $e) {
        data_reply(400, ['error' => ['message' => $e->getMessage()]]);
    } catch (Throwable $e) {
        error_log('register data query: ' . $e->getMessage());
        data_reply(500, ['error' => ['message' => 'เกิดข้อผิดพลาด กรุณาลองใหม่']]);
    }
    data_reply(200, ['data' => $result + ['instructor' => is_instructor()]]);
}

/** POST data/api/admin.php {"key": "..."} to enter instructor mode, {"logout": true} to leave it. */
function api_data_admin(): void
{
    data_boot();
    $body = data_require_json_post();
    if (!empty($body['logout'])) {
        unset($_SESSION['reg_admin']);
        data_reply(200, ['data' => ['instructor' => false]]);
    }
    $key = (string) (reg_config()['admin_key'] ?? '');
    if (!rate_limit_hit('data-admin', $_SERVER['REMOTE_ADDR'] ?? '', 10, 300)) {
        data_reply(429, ['error' => ['message' => 'ลองบ่อยเกินไป รอ 5 นาที']]);
    }
    if (strlen($key) < 12 || !hash_equals($key, (string) ($body['key'] ?? ''))) {
        data_reply(403, ['error' => ['message' => 'รหัสผู้สอนไม่ถูกต้อง']]);
    }
    session_regenerate_id(true);
    $_SESSION['reg_admin'] = true;
    data_reply(200, ['data' => ['instructor' => true]]);
}
