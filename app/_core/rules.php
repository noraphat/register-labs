<?php
/**
 * Field rules for step 3. The same rule list drives the server check (api) and the
 * JavaScript check written into the page (ui), each switched on by the version's flags.
 * Rules not listed in RULE_FLAGS (required fields, email, password) always run.
 */

if (!defined('REG_BOOT')) { http_response_code(404); exit; }

const MSG = [
    'student_id_required' => 'กรุณากรอกรหัสนักศึกษา',
    'student_id_format' => 'รหัสนักศึกษาต้องเป็นตัวเลข 10 หลัก',
    'first_name_required' => 'กรุณากรอกชื่อ',
    'last_name_required' => 'กรุณากรอกนามสกุล',
    'thai_only' => 'กรอกได้เฉพาะภาษาไทย',
    'photo_required' => 'กรุณาเลือกรูปภาพ',
    'photo_type' => 'รองรับเฉพาะไฟล์ .png .jpg .jpeg',
    'photo_size' => 'ไฟล์ต้องมีขนาดไม่เกิน 2 MB',
    'email_required' => 'กรุณากรอกอีเมล',
    'email_format' => 'รูปแบบอีเมลไม่ถูกต้อง',
    'phone_required' => 'กรุณากรอกเบอร์โทร',
    'phone_format' => 'เบอร์โทรต้องเป็นตัวเลขไม่เกิน 10 หลัก',
    'password_required' => 'กรุณากรอกรหัสผ่าน',
    'password_short' => 'รหัสผ่านต้องมีอย่างน้อย 8 ตัวอักษร',
    'password_mismatch' => 'รหัสผ่านไม่ตรงกัน',
    'terms' => 'กรุณายอมรับข้อตกลงและเงื่อนไขก่อนดำเนินการต่อ',
    'not_in_roster' => 'ไม่สามารถทำรายการได้ เนื่องจากคุณไม่อยู่ในฐานข้อมูลของบริษัท',
    'mule' => 'บัญชีนี้ถูกระงับ: ตรวจพบความเสี่ยงบัญชีม้า กรุณาติดต่อเจ้าหน้าที่',
    'login_failed' => 'รหัสนักศึกษาหรือรหัสผ่านไม่ถูกต้อง',
];

const MAX_UPLOAD = 2 * 1024 * 1024;

// Thai consonants, vowels and tone marks (no Thai digits or symbols), single spaces between words.
const THAI_NAME = '/^[\x{0E01}-\x{0E3A}\x{0E40}-\x{0E4E}]+( [\x{0E01}-\x{0E3A}\x{0E40}-\x{0E4E}]+)*$/u';
// Letters of any script, no digits or symbols.
const LETTERS_NAME = '/^[\p{L}\p{M}]+( [\p{L}\p{M}]+)*$/u';

/**
 * Server-side check of step 3. $on is the version's list of switched-on rules.
 * Returns field => message for every failing field.
 */
function validate_profile(array $d, ?array $photo, array $on): array
{
    $e = [];
    $sid = $d['student_id'];
    if ($sid === '') {
        $e['student_id'] = MSG['student_id_required'];
    } elseif ((in_array('sid_digits', $on) && !ctype_digit($sid)) || (in_array('sid_len', $on) && strlen($sid) !== 10)) {
        $e['student_id'] = MSG['student_id_format'];
    }

    foreach (['first_name', 'last_name'] as $f) {
        $v = $d[$f];
        if ($v === '') {
            $e[$f] = MSG[$f . '_required'];
        } elseif ((in_array('name_thai', $on) && !preg_match(THAI_NAME, $v)) || (in_array('name_chars', $on) && !preg_match(LETTERS_NAME, $v))) {
            $e[$f] = MSG['thai_only'];
        }
    }

    if (!$photo || ($photo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        $e['photo'] = MSG['photo_required'];
    } elseif ($photo['error'] === UPLOAD_ERR_INI_SIZE || $photo['error'] === UPLOAD_ERR_FORM_SIZE || $photo['size'] > MAX_UPLOAD) {
        $e['photo'] = MSG['photo_size'];
    } elseif ($photo['error'] !== UPLOAD_ERR_OK) {
        $e['photo'] = MSG['photo_required'];
    } elseif (in_array('image_type', $on) && !photo_is_allowed($photo)) {
        $e['photo'] = MSG['photo_type'];
    }

    if ($d['email'] === '') {
        $e['email'] = MSG['email_required'];
    } elseif (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
        $e['email'] = MSG['email_format'];
    }

    if ($d['phone'] === '') {
        $e['phone'] = MSG['phone_required'];
    } elseif (in_array('phone_len', $on) && !preg_match('/^\d{1,10}$/', $d['phone'])) {
        $e['phone'] = MSG['phone_format'];
    }

    if ($d['password'] === '') {
        $e['password'] = MSG['password_required'];
    } elseif (mb_strlen($d['password']) < 8) {
        $e['password'] = MSG['password_short'];
    }
    if ($d['password'] !== '' && $d['password'] !== $d['password_confirm']) {
        $e['password_confirm'] = MSG['password_mismatch'];
    }
    return $e;
}

function photo_is_allowed(array $photo): bool
{
    $ext = strtolower(pathinfo($photo['name'] ?? '', PATHINFO_EXTENSION));
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($photo['tmp_name']);
    return in_array($ext, ['png', 'jpg', 'jpeg'], true) && in_array($mime, ['image/png', 'image/jpeg'], true);
}

/**
 * The same checks as JavaScript, written into the page. Only switched-on rules are
 * emitted, so a version without a rule has no trace of it in the browser.
 */
function profile_check_js(array $on): string
{
    $m = fn(string $k) => json_encode(MSG[$k], JSON_UNESCAPED_UNICODE);
    $js = [];
    $js[] = "if (!v.student_id) e.student_id = {$m('student_id_required')};";
    $sid = [];
    if (in_array('sid_digits', $on)) $sid[] = '!/^\d+$/.test(v.student_id)';
    if (in_array('sid_len', $on)) $sid[] = 'v.student_id.length !== 10';
    if ($sid) $js[] = 'else if (' . implode(' || ', $sid) . ") e.student_id = {$m('student_id_format')};";

    $name = [];
    if (in_array('name_thai', $on)) $name[] = '!/^[ก-ฺเ-๎]+( [ก-ฺเ-๎]+)*$/.test(x)';
    if (in_array('name_chars', $on)) $name[] = '!/^[\p{L}\p{M}]+( [\p{L}\p{M}]+)*$/u.test(x)';
    foreach (['first_name', 'last_name'] as $f) {
        $js[] = "x = v.$f; if (!x) e.$f = {$m($f . '_required')};";
        if ($name) $js[] = 'else if (' . implode(' || ', $name) . ") e.$f = {$m('thai_only')};";
    }

    $js[] = "if (!photo) e.photo = {$m('photo_required')};";
    $js[] = "else if (photo.size > " . MAX_UPLOAD . ") e.photo = {$m('photo_size')};";
    if (in_array('image_type', $on)) {
        $js[] = "else if (!/\.(png|jpe?g)$/i.test(photo.name) || ['image/png', 'image/jpeg'].indexOf(photo.type) < 0) e.photo = {$m('photo_type')};";
    }

    $js[] = "if (!v.email) e.email = {$m('email_required')};";
    $js[] = "else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v.email)) e.email = {$m('email_format')};";
    $js[] = "if (!v.phone) e.phone = {$m('phone_required')};";
    if (in_array('phone_len', $on)) $js[] = "else if (!/^\d{1,10}$/.test(v.phone)) e.phone = {$m('phone_format')};";
    $js[] = "if (!v.password) e.password = {$m('password_required')};";
    $js[] = "else if (v.password.length < 8) e.password = {$m('password_short')};";
    $js[] = "if (v.password && v.password !== v.password_confirm) e.password_confirm = {$m('password_mismatch')};";

    return "window.checkProfile = function (v, photo) {\n  var e = {}, x;\n  " . implode("\n  ", $js) . "\n  return e;\n};";
}
