<?php
use App\Core\{Auth, Config};
$user = Auth::user();
$link = 'rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900';
?>
<header class="border-b border-slate-200 bg-white">
  <nav class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-2 px-4 py-3">
    <a href="<?= e(url('/')) ?>" class="text-lg font-bold text-indigo-600"><?= e(Config::get('app.name')) ?></a>
    <button type="button" data-toggle="#nav-menu" class="<?= ui('btn-ghost') ?> md:hidden" aria-label="منو">☰</button>
    <div id="nav-menu" class="hidden w-full flex-col gap-1 md:flex md:w-auto md:flex-row md:items-center">
      <?php if ($user): ?>
        <a class="<?= $link ?>" href="<?= e(url('/')) ?>">داشبورد</a>
        <a class="<?= $link ?>" href="<?= e(url('/transactions')) ?>">تراکنش‌ها</a>
        <a class="<?= $link ?>" href="<?= e(url('/categories')) ?>">دسته‌ها</a>
        <span class="px-3 py-2 text-sm text-slate-400"><?= e($user['name']) ?></span>
        <form method="post" action="<?= e(url('/logout')) ?>">
          <?= csrf_field() ?>
          <button type="submit" class="<?= ui('btn-ghost') ?> w-full md:w-auto">خروج</button>
        </form>
      <?php else: ?>
        <a class="<?= $link ?>" href="<?= e(url('/login')) ?>">ورود</a>
        <a class="<?= $link ?>" href="<?= e(url('/register')) ?>">ثبت‌نام</a>
      <?php endif; ?>
    </div>
  </nav>
</header>
