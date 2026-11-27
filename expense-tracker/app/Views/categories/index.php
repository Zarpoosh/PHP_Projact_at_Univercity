<?php /** @var array $categories @var array $old @var array $errors */ ?>
<h1 class="mb-4 text-xl font-bold">دسته‌ها</h1>
<div class="grid gap-4 md:grid-cols-2">
  <form method="post" action="<?= e(url('/categories')) ?>" class="<?= ui('card') ?> space-y-4 self-start" novalidate>
    <?= csrf_field() ?>
    <?php partial('input', ['name' => 'name', 'label' => 'دستهٔ جدید', 'value' => old($old, 'name'),
        'error' => $errors['name'] ?? '', 'attrs' => ['required' => true, 'maxlength' => 40]]) ?>
    <button type="submit" class="<?= ui('btn-primary') ?> w-full">افزودن</button>
  </form>
  <ul class="<?= ui('card') ?> divide-y divide-slate-100 !p-0">
    <?php foreach ($categories as $c): ?>
      <li class="flex items-center justify-between px-4 py-3">
        <span class="text-sm"><?= e($c['name']) ?> <span class="text-xs text-slate-400">(<?= (int)$c['txn_count'] ?>)</span></span>
        <form method="post" action="<?= e(url('/categories/' . (int)$c['id'] . '/delete')) ?>" data-confirm="این دسته حذف شود؟">
          <?= csrf_field() ?>
          <button type="submit" class="<?= ui('btn-ghost') ?> text-rose-600">حذف</button>
        </form>
      </li>
    <?php endforeach; ?>
  </ul>
</div>
