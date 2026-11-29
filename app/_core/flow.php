<?php
/**
 * The registration flow is a small state machine kept in lab_reg_flows and keyed by auth_id.
 * Each API call names its auth_id, the server checks the step, and the reply tells the
 * page where to go next, so the four pages are chained by real requests, not by the browser.
 *
 *   step 1  started          (api/start.php)
 *   step 2  terms accepted   (api/accept-terms.php)
 *   step 3  registered       (api/profile.php)
 */

if (!defined('REG_BOOT')) { http_response_code(404); exit; }

const STEP_PAGES = [1 => 'terms.php', 2 => 'profile.php', 3 => 'success.php'];

function flow_ttl(): int
{
    return (int) (reg_config()['flow_ttl'] ?? 7200);
}

function flow_create(string $version): array
{
    $id = bin2hex(random_bytes(16));
    db_exec(
        'INSERT INTO lab_reg_flows (auth_id, version, step, owner, expires_at) VALUES (?, ?, 1, ?, DATE_ADD(NOW(), INTERVAL ? SECOND))',
        [$id, $version, owner_id(true), flow_ttl()]
    );
    return flow_get($id, $version);
}

/** A live flow of this version, or null when unknown or expired. */
function flow_get(string $authId, string $version): ?array
{
    if (!preg_match('/^[0-9a-f]{32}$/', $authId)) return null;
    return db_one('SELECT * FROM lab_reg_flows WHERE auth_id = ? AND version = ? AND expires_at > NOW()', [$authId, $version]);
}

function flow_advance(array $flow, int $step, array $set = []): array
{
    $cols = ['step = ?', 'expires_at = DATE_ADD(NOW(), INTERVAL ? SECOND)'];
    $params = [$step, flow_ttl()];
    foreach ($set as $col => $val) {
        $cols[] = "$col = ?";
        $params[] = $val;
    }
    $params[] = $flow['auth_id'];
    db_exec('UPDATE lab_reg_flows SET ' . implode(', ', $cols) . ' WHERE auth_id = ?', $params);
    return flow_get($flow['auth_id'], $flow['version']);
}

function flow_next(array $flow): string
{
    return STEP_PAGES[(int) $flow['step']] . '?auth_id=' . $flow['auth_id'];
}

/** Loads the flow named in the request and makes sure it is at $step, or answers 404/409. */
function flow_require(array $data, string $version, int $step): array
{
    $flow = flow_get(str_field($data, 'auth_id'), $version);
    if (!$flow) {
        api_reply(404, ['message' => 'ไม่พบรายการสมัคร หรือหมดเวลาแล้ว กรุณาเริ่มใหม่', 'next' => 'index.php']);
    }
    if ((int) $flow['step'] !== $step) {
        api_reply(409, [
            'message' => 'ขั้นตอนไม่ถูกต้อง กรุณาทำตามลำดับ',
            'auth_id' => $flow['auth_id'],
            'step' => (int) $flow['step'],
            'next' => flow_next($flow),
        ]);
    }
    return $flow;
}

/** For pages: the flow in ?auth_id= must have reached $minStep, otherwise go back to where it is. */
function flow_for_page(string $version, int $minStep): array
{
    $flow = flow_get((string) ($_GET['auth_id'] ?? ''), $version);
    if (!$flow) redirect('index.php');
    if ((int) $flow['step'] < $minStep) redirect(flow_next($flow));
    return $flow;
}
