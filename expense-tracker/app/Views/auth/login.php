<?php use App\Core\Config;
$maxTries = (int)Config::get('security.max_email_attempts');
$lockMin  = (int)ceil(Config::get('security.lockout_seconds') / 60);
?>
<div class="mx-auto mt-8 max-w-sm <?= ui('card') ?>">
  <h1 class="mb-1 text-xl font-bold text-center">ورود به حساب</h1>
  <!-- <p class="mb-4 text-sm text-slate-500">با ایمیل و رمزی که هنگام ثبت‌نام ساخته‌اید وارد شوید.</p> -->

  <?php if (!empty($errors['form'])): ?>
    <div role="alert" class="mb-4 rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-800 ring-1 ring-rose-200"><?= e($errors['form']) ?></div>
  <?php endif; ?>

  <form method="post" action="<?= e(url('/login')) ?>" class="space-y-4" novalidate>
    <?= csrf_field() ?>
    <?php partial('input', ['name' => 'email', 'label' => 'ایمیل', 'type' => 'email', 'value' => old($old, 'email'),
        'hint' => '     (name@example.com)',
        'attrs' => ['autocomplete' => 'username', 'required' => true, 'maxlength' => 190, 'dir' => 'ltr',
                    'autocapitalize' => 'none', 'spellcheck' => 'false']]) ?>
    <?php partial('input', ['name' => 'password', 'label' => 'رمز عبور', 'type' => 'password',
        'hint' => 'به بزرگی و کوچکی حروف حساس است؛ Caps Lock را بررسی کنید.',
        'attrs' => ['autocomplete' => 'current-password', 'required' => true, 'maxlength' => 128, 'dir' => 'ltr']]) ?>
    <button type="submit" class="<?= ui('btn-primary') ?> w-full">ورود</button>
  </form>

  <p class="mt-4 text-center text-xs text-slate-400">
    برای امنیت حساب، پس از <?= $maxTries ?> تلاش ناموفق، ورود به‌مدت <?= $lockMin ?> دقیقه قفل می‌شود.
  </p>
  <p class="mt-3 text-center text-sm text-slate-500">حساب ندارید؟ <a class="text-indigo-600 hover:underline" href="<?= e(url('/register')) ?>">ثبت‌نام</a></p>
</div>
