<?php
// Lists the sample files students upload in the worksheet.
header('Content-Type: text/html; charset=utf-8');
$files = array_filter(glob(__DIR__ . '/*'), fn($f) => basename($f) !== 'index.php');
?>
<!DOCTYPE html>
<html lang="th"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>ไฟล์ทดสอบ</title>
<link href="../assets/app.css" rel="stylesheet"></head>
<body class="p-6"><main class="mx-auto max-w-md panel">
<h1 class="text-xl font-semibold">ไฟล์ทดสอบ</h1>
<ul class="mt-4 space-y-2 text-sm">
<?php foreach ($files as $f): $n = basename($f); ?>
  <li class="flex justify-between"><a class="text-primary hover:underline" href="<?= htmlspecialchars($n) ?>" download><?= htmlspecialchars($n) ?></a><span class="text-muted-foreground"><?= number_format(filesize($f) / 1024, 0) ?> KB</span></li>
<?php endforeach; ?>
</ul></main></body></html>
