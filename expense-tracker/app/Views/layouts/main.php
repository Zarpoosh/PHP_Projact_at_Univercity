<?php
use App\Core\{Config, Session};
/** @var string $content */
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($title ?? 'صفحه') ?> | <?= e(Config::get('app.name')) ?></title>
  <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased">
  <?php partial('navbar') ?>
  <main class="mx-auto max-w-5xl px-4 py-6">
    <?php partial('flash', ['messages' => Session::pullFlash()]) ?>
    <?= $content ?>
  </main>
  <script src="<?= e(asset('js/chart.umd.js')) ?>" defer></script>
  <script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
