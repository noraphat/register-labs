<?php
// หน้าแรกของเว็บ
// โค้ดของเว็บอยู่ที่ app/web/ ที่เดียว (เวอร์ชันไหนดูที่ 'name' ใน web/version.php)
// หน้านี้พาไปที่ web/ ให้เลย ผลคือ URL ที่ชุดเทสต์ใช้ไม่เปลี่ยน ไม่ว่าจะเอาเวอร์ชันไหนมาทับ
require __DIR__ . '/_core/boot.php';

if (is_file(__DIR__ . '/web/version.php')) {
    redirect('./web/index.php');
}

$versions = array_map(
    static fn(string $path): string => basename(dirname($path)),
    glob(__DIR__ . '/v[1-5]/version.php') ?: []
);

if (count($versions) === 1) {
    redirect('./' . $versions[0] . '/index.php');
}

if (!$versions) {
    http_response_code(500);
    exit('ไม่พบโฟลเดอร์เวอร์ชันใน app/ — ต้องมีโฟลเดอร์ v1..v5 อยู่หนึ่งโฟลเดอร์');
}

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Register Lab — POS BAG SHOP</title>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="assets/app.css?v=<?= @filemtime(__DIR__ . '/assets/app.css') ?>" rel="stylesheet">
</head>
<body>
<div class="grid min-h-screen place-items-center bg-login p-4">
    <main class="w-full max-w-sm rounded-xl border border-border bg-card p-8 shadow-soft">
        <p class="text-sm font-bold tracking-wide text-primary">POS BAG SHOP</p>
        <h1 class="mt-1 text-2xl font-semibold">ระบบสมัครสมาชิก</h1>
        <p class="mt-2 text-sm text-muted-foreground">เวอร์ชันที่อยู่ใน repo นี้</p>
        <nav class="mt-6 grid gap-2" aria-label="เวอร์ชัน">
            <?php foreach ($versions as $v): ?>
                <a class="btn btn-outline h-12 justify-between" href="<?= $v ?>/"><span>เวอร์ชัน <?= $v ?></span><span aria-hidden="true">→</span></a>
            <?php endforeach; ?>
        </nav>
        <p class="mt-6 text-xs text-muted-foreground">ไฟล์สำหรับทดสอบ: <a class="text-primary hover:underline" href="testfiles/">testfiles/</a></p>
    </main>
</div>
</body>
</html>
