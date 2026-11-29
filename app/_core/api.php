<?php
/**
 * API endpoints. Each vN/api/<name>.php calls one of these.
 * Reply shape: {ok, auth_id, step, next, message, errors}.
 */

require_once __DIR__ . '/boot.php';

function flow_reply(int $status, array $flow, array $extra = []): void
{
    api_reply($status, $extra + ['auth_id' => $flow['auth_id'], 'step' => (int) $flow['step'], 'next' => flow_next($flow)]);
}

/** POST api/start.php — opens a new registration and returns its auth_id. */
function api_start(array $ctx): void
{
    require_method('POST');
    flow_reply(201, flow_create($ctx['version']));
}

/** POST api/accept-terms.php {auth_id, accepted} */
function api_accept_terms(array $ctx): void
{
    require_method('POST');
    $data = request_data();
    $flow = flow_require($data, $ctx['version'], 1);

    $accepted = in_array(strtolower(str_field($data, 'accepted')), ['1', 'true', 'on', 'yes'], true);
    if (in_array('terms', $ctx['api'], true) && !$accepted) {
        api_reply(422, ['auth_id' => $flow['auth_id'], 'step' => 1, 'message' => MSG['terms'], 'errors' => ['accepted' => MSG['terms']]]);
    }
    flow_reply(200, flow_advance($flow, 2, ['accepted' => $accepted ? 1 : 0]));
}

/** POST api/profile.php multipart: auth_id, student_id, first_name, last_name, photo, email, phone, password, password_confirm */
function api_profile(array $ctx): void
{
    require_method('POST');
    $raw = request_data();
    $flow = flow_require($raw, $ctx['version'], 2);
    $fail = fn(array $body) => api_reply(422, $body + ['auth_id' => $flow['auth_id'], 'step' => 2]);

    $d = [];
    foreach (['student_id', 'first_name', 'last_name', 'email', 'phone', 'password', 'password_confirm'] as $f) {
        $d[$f] = in_array($f, ['password', 'password_confirm'], true) ? (string) ($raw[$f] ?? '') : str_field($raw, $f);
    }
    $photo = $_FILES['photo'] ?? null;

    $errors = validate_profile($d, $photo, $ctx['api']);
    if ($errors) {
        $fail(['message' => 'กรุณาตรวจสอบข้อมูลที่กรอก', 'errors' => $errors]);
    }

    $student = db_one('SELECT * FROM lab_students WHERE student_id = ?', [$d['student_id']]);
    if (in_array('roster', $ctx['api'], true) && !$student) {
        $fail(['message' => MSG['not_in_roster'], 'errors' => ['student_id' => MSG['not_in_roster']], 'code' => 'not_in_roster']);
    }
    if (in_array('mule', $ctx['api'], true) && $student && $student['is_mule']) {
        $fail(['message' => MSG['mule'], 'errors' => ['student_id' => MSG['mule']], 'code' => 'mule_account']);
    }

    $file = store_photo($photo);
    $hash = $ctx['login_ok'] ? password_hash($d['password'], PASSWORD_DEFAULT) : md5($d['password']);

    // One member per student and version: registering again replaces the old record,
    // so students can repeat the same case without running out of IDs. The row then
    // belongs to whoever wrote it last (owner comes from the flow, set at api/start).
    db_exec(
        'INSERT INTO lab_members (version, student_id, first_name, last_name, email, phone, photo, password_hash, auth_id, owner, source)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE first_name = VALUES(first_name), last_name = VALUES(last_name), email = VALUES(email),
           phone = VALUES(phone), photo = VALUES(photo), password_hash = VALUES(password_hash), auth_id = VALUES(auth_id),
           owner = VALUES(owner), updated_at = NOW()',
        [$ctx['version'], $d['student_id'], $d['first_name'], $d['last_name'], $d['email'], $d['phone'], $file, $hash, $flow['auth_id'], $flow['owner'], 'lab_w9']
    );

    flow_reply(201, flow_advance($flow, 3, ['student_id' => $d['student_id']]), ['student_id' => $d['student_id']]);
}

/**
 * Saves the upload under a random name. Whatever a version lets through, the stored
 * extension is never executable and uploads/.htaccess keeps scripts from running.
 */
function store_photo(array $photo): string
{
    $ext = strtolower(pathinfo($photo['name'] ?? '', PATHINFO_EXTENSION));
    if (!in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp', 'pdf', 'txt'], true)) {
        $ext = 'bin';
    }
    $name = bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($photo['tmp_name'], __DIR__ . '/../uploads/' . $name)) {
        api_reply(500, ['message' => 'บันทึกรูปภาพไม่สำเร็จ']);
    }
    return $name;
}

/** POST api/login.php {student_id, password} */
function api_login(array $ctx): void
{
    require_method('POST');
    $data = request_data();
    $sid = str_field($data, 'student_id');
    $member = $sid === '' ? null : db_one('SELECT * FROM lab_members WHERE version = ? AND student_id = ?', [$ctx['version'], $sid]);

    if (!$member || !password_verify((string) ($data['password'] ?? ''), $member['password_hash'])) {
        api_reply(401, ['message' => MSG['login_failed']]);
    }
    session_regenerate_id(true);
    $_SESSION['member'][$ctx['version']] = (int) $member['id'];
    api_reply(200, ['next' => 'home.php', 'member' => member_json($member)]);
}

/** GET api/me.php — the logged-in member of this version */
function api_me(array $ctx): void
{
    require_method('GET');
    $member = current_member($ctx['version']);
    if (!$member) {
        api_reply(401, ['message' => 'กรุณาเข้าสู่ระบบ', 'next' => 'login.php']);
    }
    api_reply(200, ['member' => member_json($member)]);
}

/** POST api/logout.php */
function api_logout(array $ctx): void
{
    require_method('POST');
    unset($_SESSION['member'][$ctx['version']]);
    api_reply(200, ['next' => 'login.php']);
}

function member_json(array $m): array
{
    return [
        'student_id' => $m['student_id'],
        'first_name' => $m['first_name'],
        'last_name' => $m['last_name'],
        'email' => $m['email'],
        'phone' => $m['phone'],
        'photo_url' => upload_url($m['photo']),
        'version' => $m['version'],
    ];
}
