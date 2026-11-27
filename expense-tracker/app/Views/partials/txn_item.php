<?php /** @var array $t یک تراکنش (با category_name) */ $isIncome = $t['type'] === 'income'; ?>
<li class="flex items-center justify-between gap-3 px-4 py-3">
  <div class="min-w-0">
    <p class="truncate text-sm font-medium"><?= e($t['category_name']) ?>
      <?php if (!empty($t['note'])): ?><span class="font-normal text-slate-500">— <?= e($t['note']) ?></span><?php endif; ?></p>
    <p class="text-xs text-slate-400"><?= e($t['txn_date']) ?></p>
  </div>
  <div class="flex shrink-0 items-center gap-2">
    <span class="text-sm font-semibold <?= $isIncome ? 'text-emerald-600' : 'text-rose-600' ?>">
      <?= $isIncome ? '+' : '−' ?><?= e(money($t['amount'])) ?></span>
    <?php if (!empty($actions)): ?>
      <a href="<?= e(url('/transactions/' . (int)$t['id'] . '/edit')) ?>" class="<?= ui('btn-ghost') ?>">ویرایش</a>
      <form method="post" action="<?= e(url('/transactions/' . (int)$t['id'] . '/delete')) ?>" data-confirm="این تراکنش حذف شود؟">
        <?= csrf_field() ?>
        <button type="submit" class="<?= ui('btn-ghost') ?> text-rose-600">حذف</button>
      </form>
    <?php endif; ?>
  </div>
</li>
