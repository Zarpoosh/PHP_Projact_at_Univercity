<?php use App\Core\Config;
$minLen = (int)Config::get('security.min_password_length'); ?>
<div class="mx-auto mt-8 max-w-sm <?= ui('card') ?>">
  <h1 class="mb-1 text-xl text-center font-bold">ثبت‌نام</h1>
  <p class="mb-4 text-sm text-slate-500">فیلدهای دارای <span class="text-rose-600">*</span> الزامی هستند.</p>

  <form method="post" action="<?= e(url('/register')) ?>" class="space-y-4" novalidate>
    <?= csrf_field() ?>
    <?php partial('input', ['name' => 'name', 'label' => 'نام', 'value' => old($old, 'name'), 'error' => $errors['name'] ?? '',
        'hint' => 'نام نمایشی شما در برنامه ',
        'attrs' => ['autocomplete' => 'name', 'required' => true, 'maxlength' => 60]]) ?>
    <?php partial('input', ['name' => 'email', 'label' => 'ایمیل', 'type' => 'email', 'value' => old($old, 'email'), 'error' => $errors['email'] ?? '',
        'hint' => ' (مثال: name@example.com)',
        'attrs' => ['autocomplete' => 'email', 'required' => true, 'maxlength' => 190, 'dir' => 'ltr',
                    'autocapitalize' => 'none', 'spellcheck' => 'false']]) ?>
    <?php partial('input', ['name' => 'password', 'label' => 'رمز عبور', 'type' => 'password', 'error' => $errors['password'] ?? '',
        'hint' => "حداقل $minLen نویسه، شامل دست‌کم یک حرف و یک عدد(1,2,A,b,#,..)",
        'attrs' => ['autocomplete' => 'new-password', 'required' => true, 'maxlength' => 128, 'dir' => 'ltr']]) ?>
    <?php partial('input', ['name' => 'password_confirm', 'label' => 'تکرار رمز عبور', 'type' => 'password', 'error' => $errors['password_confirm'] ?? '',
        'hint' => 'همان رمز بالا را دقیقاً دوباره وارد کنید.',
        'attrs' => ['autocomplete' => 'new-password', 'required' => true, 'maxlength' => 128, 'dir' => 'ltr']]) ?>
    <button type="submit" class="<?= ui('btn-primary') ?> w-full">ساخت حساب</button>
  </form>
  <p class="mt-4 text-center text-sm text-slate-500">حساب دارید؟ <a class="text-indigo-600 hover:underline" href="<?= e(url('/login')) ?>">ورود</a></p>
</div>
