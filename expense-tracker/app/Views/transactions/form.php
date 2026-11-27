<?php /** @var string $heading @var string $action @var array $txn @var array $errors @var array $categories */
$type = $txn['type'] ?? 'expense'; ?>
<div class="mx-auto max-w-md <?= ui('card') ?>">
  <h1 class="mb-4 text-xl font-bold"><?= e($heading) ?></h1>
  <form method="post" action="<?= e(url($action)) ?>" class="space-y-4" novalidate>
    <?= csrf_field() ?>
    <fieldset>
      <legend class="<?= ui('label') ?>">نوع</legend>
      <div class="flex gap-3">
        <?php foreach (['expense' => 'هزینه', 'income' => 'درآمد'] as $val => $text): ?>
          <label class="flex flex-1 cursor-pointer items-center justify-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm has-[:checked]:border-indigo-500 has-[:checked]:bg-indigo-50">
            <input type="radio" name="type" value="<?= e($val) ?>" <?= $type === $val ? 'checked' : '' ?>><?= e($text) ?>
          </label>
        <?php endforeach; ?>
      </div>
      <?php if (!empty($errors['type'])): ?><p class="<?= ui('error-text') ?>"><?= e($errors['type']) ?></p><?php endif; ?>
    </fieldset>
    <?php partial('input', ['name' => 'amount', 'label' => 'مبلغ (' . \App\Core\Config::get('app.currency') . ')',
        'value' => (string)($txn['amount'] ?? ''), 'error' => $errors['amount'] ?? '',
        'attrs' => ['inputmode' => 'numeric', 'required' => true, 'maxlength' => 15, 'dir' => 'ltr']]) ?>
    <?php partial('select', ['name' => 'category_id', 'label' => 'دسته', 'selected' => (string)($txn['category_id'] ?? ''),
        'placeholder' => 'انتخاب کنید', 'options' => array_column($categories, 'name', 'id'), 'error' => $errors['category_id'] ?? '']) ?>
    <?php partial('input', ['name' => 'txn_date', 'label' => 'تاریخ', 'type' => 'date', 'value' => (string)($txn['txn_date'] ?? ''),
        'error' => $errors['txn_date'] ?? '', 'attrs' => ['required' => true, 'dir' => 'ltr']]) ?>
    <?php partial('input', ['name' => 'note', 'label' => 'توضیح (اختیاری)', 'value' => (string)($txn['note'] ?? ''),
        'error' => $errors['note'] ?? '', 'attrs' => ['maxlength' => 255]]) ?>
    <div class="flex gap-2">
      <button type="submit" class="<?= ui('btn-primary') ?> flex-1">ذخیره</button>
      <a href="<?= e(url('/transactions')) ?>" class="<?= ui('btn-ghost') ?>">انصراف</a>
    </div>
  </form>
</div>
