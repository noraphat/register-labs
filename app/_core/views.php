<?php
/**
 * Pages of the register flow. Each vN/<page>.php calls one render_* function.
 * Markup follows the POSNAME login page (index.php) and its component classes.
 */

require_once __DIR__ . '/boot.php';

const ICONS = [
    'shopping-bag' => '<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>',
    'alert-circle' => '<circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/>',
    'check' => '<path d="M20 6 9 17l-5-5"/>',
    'check-circle' => '<path d="M21.801 10A10 10 0 1 1 17 3.335"/><path d="m9 11 3 3L22 4"/>',
    'eye' => '<path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/>',
    'eye-off' => '<path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/><path d="m2 2 20 20"/>',
    'log-out' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/>',
    'image' => '<rect width="18" height="18" x="3" y="3" rx="2" ry="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>',
    'arrow-right' => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
    'database' => '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5V19A9 3 0 0 0 21 19V5"/><path d="M3 12A9 3 0 0 0 21 12"/>',
    'play' => '<polygon points="6 3 20 12 6 21 6 3"/>',
];

function icon(string $name, string $class = 'h-5 w-5'): string
{
    return '<svg xmlns="http://www.w3.org/2000/svg" class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ICONS[$name] . '</svg>';
}

const STEP_LABELS = [1 => 'เริ่มต้น', 2 => 'ข้อตกลง', 3 => 'ข้อมูลส่วนตัว', 4 => 'สำเร็จ'];

function asset(string $file): string
{
    return '../assets/' . $file . '?v=' . @filemtime(__DIR__ . '/../assets/' . $file);
}

function page_start(array $ctx, string $title, ?int $step = null, ?string $authId = null, string $width = 'max-w-md'): void
{
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    ?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($title) ?> — POS BAG SHOP</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="<?= asset('app.css') ?>" rel="stylesheet">
    <script>try { if (localStorage.getItem('pos-theme') === 'dark') document.documentElement.classList.add('dark'); } catch (e) {}</script>
</head>
<body>
<div class="min-h-screen bg-login px-4 py-8">
    <div class="mx-auto w-full <?= $width ?>">
        <header class="mb-6 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <div class="grid h-9 w-9 place-items-center rounded-lg bg-primary text-primary-foreground"><?= icon('shopping-bag') ?></div>
                <span class="text-sm font-bold tracking-wide text-primary">POS BAG SHOP</span>
                <?php if (!empty($ctx['version'])): ?>
                    <span class="badge badge-muted" data-testid="version"><?= h($ctx['version']) ?></span>
                <?php endif; ?>
            </div>
            <div class="flex items-center gap-4">
                <?php if ($authId): ?>
                    <div class="text-right text-xs text-muted-foreground">
                        <div>Auth ID</div>
                        <code class="font-mono text-[11px] text-foreground" data-testid="auth-id"><?= h($authId) ?></code>
                    </div>
                <?php endif; ?>
                <?php if (!empty($ctx['version'])): ?>
                    <a class="btn btn-ghost h-9 px-3 text-xs" href="../data/" target="_blank" rel="noopener"><?= icon('database', 'h-4 w-4') ?> ข้อมูลของฉัน</a>
                <?php endif; ?>
            </div>
        </header>
        <?php if ($step): ?>
            <ol class="mb-6 grid grid-cols-4 gap-2" aria-label="ขั้นตอนการสมัคร" data-testid="steps">
                <?php foreach (STEP_LABELS as $n => $label): ?>
                    <li class="flex flex-col items-center gap-1 text-center text-xs <?= $n <= $step ? 'text-primary' : 'text-muted-foreground' ?>"<?= $n === $step ? ' aria-current="step"' : '' ?>>
                        <span class="grid h-8 w-8 place-items-center rounded-full border text-sm font-semibold <?= $n < $step ? 'border-primary bg-primary text-primary-foreground' : ($n === $step ? 'border-primary bg-card' : 'border-border bg-card') ?>">
                            <?= $n < $step ? icon('check', 'h-4 w-4') : $n ?>
                        </span>
                        <?= h($label) ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
        <main class="rounded-xl border border-border bg-card p-6 shadow-soft sm:p-8">
    <?php
}

function page_end(string $inlineJs = '', string $script = 'register.js'): void
{
    ?>
        </main>
    </div>
</div>
<?php if ($inlineJs): ?><script><?= $inlineJs ?></script><?php endif; ?>
<script src="<?= asset($script) ?>"></script>
</body>
</html>
    <?php
}

function alert_box(string $id = 'form-alert', string $message = ''): string
{
    return '<div id="' . $id . '" data-testid="' . $id . '" role="alert" class="mb-4 flex items-start gap-2 rounded-lg border border-destructive/30 bg-destructive/10 px-3 py-2 text-sm text-destructive"' . ($message === '' ? ' hidden' : '') . '>'
        . icon('alert-circle', 'mt-0.5 h-4 w-4 shrink-0') . '<span data-message>' . h($message) . '</span></div>';
}

function field(string $name, string $label, string $input, string $hint = ''): string
{
    return '<div><label class="label" for="' . $name . '">' . h($label) . '</label>' . $input
        . ($hint ? '<p class="mt-1 text-xs text-muted-foreground" id="hint-' . $name . '">' . h($hint) . '</p>' : '')
        . '<p class="field-error" id="err-' . $name . '" data-testid="error-' . $name . '" hidden></p></div>';
}

function text_input(string $name, string $type = 'text', string $extra = ''): string
{
    return '<input id="' . $name . '" name="' . $name . '" type="' . $type . '" class="input" aria-describedby="err-' . $name . '" ' . $extra . '>';
}

/* ---------- step 1 ---------- */

function render_index(array $ctx): void
{
    page_start($ctx, 'สมัครสมาชิก', 1);
    ?>
    <h1 class="text-2xl font-semibold">สมัครสมาชิก</h1>
    <p class="mt-2 text-sm text-muted-foreground">สมัครสมาชิก POS BAG SHOP สำหรับนักศึกษา ใช้เวลาประมาณ 2 นาที เตรียมรหัสนักศึกษาและรูปถ่ายให้พร้อม</p>
    <ul class="mt-5 space-y-2 text-sm">
        <li class="flex gap-2"><?= icon('check-circle', 'h-5 w-5 shrink-0 text-primary') ?>อ่านและยอมรับข้อตกลง</li>
        <li class="flex gap-2"><?= icon('check-circle', 'h-5 w-5 shrink-0 text-primary') ?>กรอกข้อมูลส่วนตัวและตั้งรหัสผ่าน</li>
        <li class="flex gap-2"><?= icon('check-circle', 'h-5 w-5 shrink-0 text-primary') ?>เข้าสู่ระบบด้วยรหัสนักศึกษา</li>
    </ul>
    <?= alert_box() ?>
    <button type="button" class="btn btn-primary mt-6 h-12 w-full text-base" data-start>ถัดไป <?= icon('arrow-right', 'h-4 w-4') ?></button>
    <p class="mt-4 text-center text-sm text-muted-foreground">เป็นสมาชิกแล้ว? <a class="font-medium text-primary hover:underline" href="login.php">เข้าสู่ระบบ</a></p>
    <?php
    page_end();
}

/* ---------- step 2 ---------- */

function render_terms(array $ctx): void
{
    $flow = flow_for_page($ctx['version'], 1);
    page_start($ctx, 'ข้อตกลงและเงื่อนไข', 2, $flow['auth_id']);
    $js = in_array('terms', $ctx['ui'], true)
        ? 'window.checkTerms = function (accepted) { return accepted ? null : ' . json_encode(MSG['terms'], JSON_UNESCAPED_UNICODE) . '; };'
        : '';
    ?>
    <h1 class="text-2xl font-semibold">ข้อตกลงและเงื่อนไข</h1>
    <div class="mt-4 max-h-64 space-y-3 overflow-y-auto rounded-lg border border-border bg-muted/40 p-4 text-sm leading-relaxed" tabindex="0" aria-label="เนื้อหาข้อตกลง">
        <p><strong>1. การเก็บข้อมูล</strong> ร้านจะเก็บรหัสนักศึกษา ชื่อ-นามสกุล รูปถ่าย อีเมล และเบอร์โทร เพื่อใช้ยืนยันตัวตนและติดต่อสมาชิกเท่านั้น</p>
        <p><strong>2. การใช้ข้อมูล</strong> ร้านจะไม่เปิดเผยข้อมูลส่วนบุคคลของสมาชิกแก่บุคคลภายนอก เว้นแต่กฎหมายกำหนด</p>
        <p><strong>3. บัญชีต้องห้าม</strong> ร้านขอสงวนสิทธิ์ระงับบัญชีที่ตรวจพบว่าเกี่ยวข้องกับบัญชีม้าหรือการทุจริต</p>
        <p><strong>4. สิทธิของสมาชิก</strong> สมาชิกขอดู แก้ไข หรือลบข้อมูลของตนได้ทุกเมื่อ ตามพระราชบัญญัติคุ้มครองข้อมูลส่วนบุคคล</p>
        <p class="text-xs text-muted-foreground">ระบบนี้ใช้ในห้องเรียนเพื่อฝึกทดสอบซอฟต์แวร์เท่านั้น</p>
    </div>
    <form id="terms-form" class="mt-5" novalidate>
        <input type="hidden" name="auth_id" value="<?= h($flow['auth_id']) ?>">
        <?= alert_box() ?>
        <label class="flex items-start gap-3 text-sm" for="accepted">
            <input id="accepted" name="accepted" type="checkbox" value="1" class="mt-0.5 h-5 w-5 accent-[var(--primary)]" aria-describedby="err-accepted">
            <span>ฉันได้อ่านและยอมรับข้อตกลงและเงื่อนไข</span>
        </label>
        <p class="field-error" id="err-accepted" data-testid="error-accepted" hidden></p>
        <div class="mt-6 flex gap-3">
            <a class="btn btn-outline h-12 flex-1" href="index.php">ย้อนกลับ</a>
            <button class="btn btn-primary h-12 flex-1 text-base">ยอมรับ</button>
        </div>
    </form>
    <?php
    page_end($js);
}

/* ---------- step 3 ---------- */

function render_profile(array $ctx): void
{
    $flow = flow_for_page($ctx['version'], 2);
    page_start($ctx, 'กรอกข้อมูลส่วนตัว', 3, $flow['auth_id'], 'max-w-xl');
    ?>
    <h1 class="text-2xl font-semibold">กรอกข้อมูลส่วนตัว</h1>
    <p class="mt-1 text-sm text-muted-foreground">กรอกทุกช่อง แล้วกด "ถัดไป"</p>
    <form id="profile-form" class="mt-5" enctype="multipart/form-data" novalidate>
        <input type="hidden" name="auth_id" value="<?= h($flow['auth_id']) ?>">
        <?= alert_box() ?>
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2"><?= field('student_id', 'รหัสนักศึกษา', text_input('student_id', 'text', 'inputmode="numeric" autocomplete="off" placeholder="เช่น 6604820001"')) ?></div>
            <?= field('first_name', 'ชื่อ', text_input('first_name', 'text', 'autocomplete="given-name"')) ?>
            <?= field('last_name', 'นามสกุล', text_input('last_name', 'text', 'autocomplete="family-name"')) ?>
            <div class="sm:col-span-2">
                <label class="label" for="photo">รูปภาพ</label>
                <div class="flex items-center gap-4">
                    <div class="grid h-20 w-20 shrink-0 place-items-center overflow-hidden rounded-lg border border-dashed border-input bg-muted text-muted-foreground">
                        <img data-testid="photo-preview" alt="ตัวอย่างรูปภาพ" class="hidden h-full w-full object-cover">
                        <span data-photo-empty><?= icon('image', 'h-6 w-6') ?></span>
                    </div>
                    <input id="photo" name="photo" type="file" class="block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-secondary file:px-3 file:py-2 file:text-sm file:font-medium" aria-describedby="err-photo">
                </div>
                <p class="field-error" id="err-photo" data-testid="error-photo" hidden></p>
            </div>
            <?= field('email', 'Email', text_input('email', 'email', 'autocomplete="email" placeholder="name@example.com"')) ?>
            <?= field('phone', 'เบอร์โทร', text_input('phone', 'tel', 'inputmode="tel" autocomplete="tel" placeholder="0812345678"')) ?>
            <?= field('password', 'รหัสผ่าน', text_input('password', 'password', 'autocomplete="new-password"'), 'อย่างน้อย 8 ตัวอักษร') ?>
            <?= field('password_confirm', 'ยืนยันรหัสผ่าน', text_input('password_confirm', 'password', 'autocomplete="new-password"')) ?>
        </div>
        <button class="btn btn-primary mt-6 h-12 w-full text-base">ถัดไป <?= icon('arrow-right', 'h-4 w-4') ?></button>
    </form>
    <?php
    page_end(profile_check_js($ctx['ui']));
}

/* ---------- step 4 ---------- */

function render_success(array $ctx): void
{
    $flow = flow_for_page($ctx['version'], 3);
    page_start($ctx, 'สมัครสมาชิกสำเร็จ', 4, $flow['auth_id']);
    ?>
    <div class="flex flex-col items-center text-center">
        <div class="grid h-16 w-16 place-items-center rounded-full bg-primary-soft text-primary"><?= icon('check-circle', 'h-8 w-8') ?></div>
        <h1 class="mt-4 text-2xl font-semibold">สมัครสมาชิกสำเร็จ</h1>
        <p class="mt-2 text-sm text-muted-foreground">รหัสนักศึกษาของคุณคือ</p>
        <p class="num mt-1 text-2xl font-bold tracking-wider" data-testid="success-student-id"><?= h($flow['student_id']) ?></p>
        <p class="mt-3 text-sm text-muted-foreground">ใช้รหัสนักศึกษาและรหัสผ่านที่ตั้งไว้เพื่อเข้าสู่ระบบ</p>
    </div>
    <a class="btn btn-primary mt-6 h-12 w-full text-base" href="login.php">ถัดไป <?= icon('arrow-right', 'h-4 w-4') ?></a>
    <?php
    page_end();
}

/* ---------- login + member home ---------- */

function render_login(array $ctx): void
{
    if (current_member($ctx['version'])) redirect('home.php');
    page_start($ctx, 'เข้าสู่ระบบ', null, null, 'max-w-sm');
    ?>
    <h1 class="text-center text-2xl font-semibold">เข้าสู่ระบบ</h1>
    <p class="mt-1 text-center text-sm text-muted-foreground">สำหรับสมาชิกที่สมัครแล้ว</p>
    <form id="login-form" class="mt-6" novalidate>
        <?= alert_box() ?>
        <div class="space-y-4">
            <div>
                <label class="label" for="login_student_id">รหัสนักศึกษา</label>
                <input id="login_student_id" name="student_id" class="input" inputmode="numeric" autocomplete="username" required>
            </div>
            <div>
                <label class="label" for="login_password">รหัสผ่าน</label>
                <div class="relative">
                    <input id="login_password" name="password" type="password" class="input pr-11" autocomplete="current-password" required>
                    <button type="button" data-toggle-password="login_password" class="absolute right-0 top-0 grid h-11 w-11 place-items-center text-muted-foreground" aria-label="แสดงรหัสผ่าน">
                        <span data-eye="on"><?= icon('eye', 'h-4 w-4') ?></span>
                        <span data-eye="off" class="hidden"><?= icon('eye-off', 'h-4 w-4') ?></span>
                    </button>
                </div>
            </div>
            <button class="btn btn-primary h-12 w-full text-base">เข้าสู่ระบบ</button>
        </div>
    </form>
    <p class="mt-4 text-center text-sm text-muted-foreground">ยังไม่มีบัญชี? <a class="font-medium text-primary hover:underline" href="index.php">สมัครสมาชิก</a></p>
    <?php
    page_end();
}

function render_home(array $ctx): void
{
    $m = current_member($ctx['version']);
    if (!$m) redirect('login.php');
    $photo = upload_url($m['photo']);
    $isImage = (bool) preg_match('/\.(png|jpe?g|gif|webp)$/i', $m['photo']);
    page_start($ctx, 'หน้าสมาชิก', null, null, 'max-w-xl');
    ?>
    <div class="flex flex-col items-center gap-4 text-center sm:flex-row sm:text-left">
        <div class="grid h-24 w-24 shrink-0 place-items-center overflow-hidden rounded-full border border-border bg-muted text-muted-foreground">
            <?php if ($isImage): ?>
                <img src="<?= h($photo) ?>" alt="รูปสมาชิก" data-testid="member-photo" class="h-full w-full object-cover">
            <?php else: ?>
                <span data-testid="member-photo"><?= icon('image', 'h-8 w-8') ?></span>
            <?php endif; ?>
        </div>
        <div>
            <p class="text-sm text-muted-foreground">ยินดีต้อนรับ</p>
            <h1 class="text-2xl font-semibold" data-testid="member-name"><?= h($m['first_name'] . ' ' . $m['last_name']) ?></h1>
            <span class="badge badge-primary mt-1">สมาชิก POS BAG SHOP</span>
        </div>
    </div>
    <dl class="mt-6 divide-y divide-border rounded-lg border border-border text-sm">
        <div class="flex justify-between gap-4 px-4 py-3"><dt class="text-muted-foreground">รหัสนักศึกษา</dt><dd class="num font-medium" data-testid="member-student-id"><?= h($m['student_id']) ?></dd></div>
        <div class="flex justify-between gap-4 px-4 py-3"><dt class="text-muted-foreground">Email</dt><dd class="font-medium break-all" data-testid="member-email"><?= h($m['email']) ?></dd></div>
        <div class="flex justify-between gap-4 px-4 py-3"><dt class="text-muted-foreground">เบอร์โทร</dt><dd class="num font-medium" data-testid="member-phone"><?= h($m['phone']) ?></dd></div>
    </dl>
    <button type="button" class="btn btn-outline mt-6 h-11 w-full" data-logout><?= icon('log-out', 'h-4 w-4') ?> ออกจากระบบ</button>
    <?php
    page_end();
}

/* ---------- data page (register/data/) ---------- */

const DATA_EXAMPLES = [
    ['สมาชิกล่าสุด', 'SELECT version, student_id, first_name, last_name, updated_at FROM members ORDER BY updated_at DESC LIMIT 10'],
    ['เฉพาะเวอร์ชัน', "SELECT * FROM members WHERE version = 'v1'"],
    ['ค้นด้วย LIKE', "SELECT student_id, first_name, email FROM members WHERE email LIKE '%@%'"],
    ['ขั้นตอนการสมัคร', 'SELECT version, step, accepted, student_id, created_at FROM flows ORDER BY created_at DESC LIMIT 10'],
    ['ไปถึงขั้นไหน', 'SELECT * FROM flows WHERE step >= 2 AND accepted = false'],
    ['ชนิดรหัสผ่าน', 'SELECT version, student_id, password_type FROM members'],
];

function render_data_page(): void
{
    require_once __DIR__ . '/data.php';
    data_boot();
    $instructor = is_instructor();
    page_start([], 'ข้อมูลของฉัน', null, null, 'max-w-6xl');
    ?>
    <div id="data-app">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold">ข้อมูลของฉัน</h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    <?php if ($instructor): ?>
                        <span class="badge badge-warning" data-testid="instructor-badge">โหมดผู้สอน</span> เห็นข้อมูลของทุกคน
                    <?php else: ?>
                        แสดงเฉพาะข้อมูลที่<strong>เบราว์เซอร์นี้</strong>ส่งเข้าระบบ ถ้าเพื่อนสมัครทับรหัสเดียวกัน แถวนั้นจะกลายเป็นของเพื่อน
                    <?php endif; ?>
                </p>
            </div>
            <a class="btn btn-outline h-10" href="../">← เลือกเวอร์ชัน</a>
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-[14rem_1fr]">
            <aside aria-label="ตาราง">
                <p class="mb-2 text-xs font-semibold tracking-wide text-muted-foreground">TABLES</p>
                <div class="grid gap-2">
                    <?php foreach (SqlPractice::COLUMNS as $name => $cols): ?>
                        <button type="button" class="flex items-center justify-between rounded-lg border border-border px-3 py-2 text-left text-sm hover:bg-muted<?= $name === 'members' ? ' bg-primary-soft' : '' ?>"
                                data-table-name="<?= h($name) ?>" data-testid="table-pick-<?= h($name) ?>" aria-pressed="<?= $name === 'members' ? 'true' : 'false' ?>">
                            <span class="flex items-center gap-2 font-mono font-medium"><?= icon('database', 'h-4 w-4 text-primary') ?><?= h($name) ?></span>
                            <span class="text-xs text-muted-foreground"><?= count($cols) ?> cols</span>
                        </button>
                    <?php endforeach; ?>
                </div>
                <div class="mt-4 rounded-lg bg-muted/60 p-3 text-xs leading-relaxed text-muted-foreground">
                    <strong class="text-foreground">members</strong> ข้อมูลที่สมัครสำเร็จ (1 แถวต่อรหัสต่อเวอร์ชัน)<br>
                    <strong class="text-foreground">flows</strong> การสมัครแต่ละครั้ง ตาม Auth ID ว่าไปถึงขั้นไหน
                </div>
            </aside>

            <div class="min-w-0 space-y-6">
                <section class="panel" aria-labelledby="browser-title">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 id="browser-title" class="text-lg font-semibold">เรียกดู: <span id="current-table" class="font-mono">members</span></h2>
                        <div class="flex gap-2">
                            <label class="sr-only" for="browser-search">ค้นหาในตาราง</label>
                            <input id="browser-search" type="search" maxlength="100" class="input h-10 w-48" placeholder="ค้นหา…">
                            <button id="browser-refresh" type="button" class="btn btn-outline h-10">รีเฟรช</button>
                        </div>
                    </div>
                    <div id="table-schema" class="mt-3 flex flex-wrap gap-1.5" aria-label="คอลัมน์"></div>
                    <div id="browser-state" class="mt-3" role="status"></div>
                    <div id="browser-table" class="mt-3 overflow-x-auto" data-testid="data-table" hidden></div>
                    <div id="pagination" class="mt-3 flex items-center justify-between text-sm text-muted-foreground" hidden>
                        <span id="page-info"></span>
                        <div class="flex gap-2">
                            <button id="page-prev" type="button" class="btn btn-outline h-9">ก่อนหน้า</button>
                            <button id="page-next" type="button" class="btn btn-outline h-9">ถัดไป</button>
                        </div>
                    </div>
                </section>

                <section class="panel" aria-labelledby="editor-title">
                    <div class="flex items-center justify-between">
                        <h2 id="editor-title" class="text-lg font-semibold">SQL (SELECT เท่านั้น)</h2>
                        <span class="badge badge-muted">READ ONLY</span>
                    </div>
                    <div class="mt-3 flex flex-wrap gap-2" aria-label="ตัวอย่าง query">
                        <?php foreach (DATA_EXAMPLES as [$label, $sql]): ?>
                            <button type="button" class="badge badge-primary cursor-pointer" data-sql-example="<?= h($sql) ?>"><?= h($label) ?></button>
                        <?php endforeach; ?>
                    </div>
                    <label class="label mt-4 flex justify-between" for="sql-editor">SQL query <small id="sql-char-count" class="text-muted-foreground"></small></label>
                    <textarea id="sql-editor" data-testid="sql-editor" class="input h-auto min-h-32 py-2 font-mono text-sm" rows="5" maxlength="<?= SqlPractice::MAX_QUERY_BYTES ?>" spellcheck="false">SELECT * FROM members LIMIT 10</textarea>
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <button id="sql-run" data-testid="sql-run" type="button" class="btn btn-primary"><?= icon('play', 'h-4 w-4') ?> รัน query</button>
                        <button id="sql-clear" type="button" class="btn btn-outline">ล้าง</button>
                        <span class="text-xs text-muted-foreground">Ctrl / ⌘ + Enter เพื่อรัน</span>
                    </div>
                    <div id="query-state" class="mt-3" role="status" data-testid="query-state" hidden></div>
                    <div id="query-result" class="mt-3" data-testid="query-result" hidden></div>
                    <details class="mt-4 text-sm text-muted-foreground">
                        <summary class="cursor-pointer">คำสั่งที่รองรับ</summary>
                        <p class="mt-2">SELECT คอลัมน์ หรือ * · FROM members / flows · WHERE ด้วย = != &lt;&gt; &gt; &lt; &gt;= &lt;= LIKE, AND / OR และวงเล็บ · ORDER BY … ASC / DESC · LIMIT 1–<?= SqlPractice::MAX_ROWS ?></p>
                        <p class="mt-1">ค่าเป็น 'ข้อความ', ตัวเลข, true หรือ false · ไม่รองรับ INSERT, UPDATE, DELETE, DROP, JOIN, UNION, ฟังก์ชัน และ comment</p>
                    </details>
                </section>
            </div>
        </div>

        <details class="mt-8 text-sm text-muted-foreground"<?= $instructor ? ' open' : '' ?>>
            <summary class="cursor-pointer">สำหรับผู้สอน</summary>
            <?php if ($instructor): ?>
                <button id="admin-leave" type="button" class="btn btn-outline mt-3 h-10">ออกจากโหมดผู้สอน</button>
            <?php else: ?>
                <form id="admin-form" class="mt-3 flex max-w-sm gap-2">
                    <label class="sr-only" for="admin-key">รหัสผู้สอน</label>
                    <input id="admin-key" name="key" type="password" class="input h-10" placeholder="รหัสผู้สอน" autocomplete="off">
                    <button class="btn btn-secondary h-10">เข้าโหมดผู้สอน</button>
                </form>
            <?php endif; ?>
            <div id="admin-state" class="mt-2" role="status" hidden></div>
        </details>
    </div>
    <?php
    page_end('', 'data.js');
}
