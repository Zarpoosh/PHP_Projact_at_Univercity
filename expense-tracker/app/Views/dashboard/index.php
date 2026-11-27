<?php /** @var string $month @var array $totals @var int $balance @var array $recent @var array $pieChart @var array $barChart */
$json = static fn(array $d): string => e(json_encode($d, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
?>
<div class="mb-6 flex flex-wrap items-end justify-between gap-3">
  <h1 class="text-xl font-bold">داشبورد</h1>
  <form method="get" action="<?= e(url('/')) ?>" class="flex items-end gap-2">
    <div>
      <label for="f-month" class="<?= ui('label') ?>">ماه</label>
      <input id="f-month" type="month" name="month" value="<?= e($month) ?>" class="<?= ui('input') ?>" dir="ltr">
    </div>
    <button class="<?= ui('btn-primary') ?>" type="submit">نمایش</button>
  </form>
</div>

<div class="grid gap-4 sm:grid-cols-3">
  <?php foreach ([['درآمد', $totals['income'], 'text-emerald-600'], ['هزینه', $totals['expense'], 'text-rose-600'],
                  ['مانده', $balance, $balance >= 0 ? 'text-indigo-600' : 'text-rose-600']] as [$label, $val, $cls]): ?>
    <div class="<?= ui('card') ?>">
      <p class="text-sm text-slate-500"><?= e($label) ?></p>
      <p class="mt-1 text-xl font-bold <?= e($cls) ?>"><?= e(money($val)) ?></p>
    </div>
  <?php endforeach; ?>
</div>

<div class="mt-6 grid gap-4 lg:grid-cols-2">
  <section class="<?= ui('card') ?>">
    <h2 class="mb-3 font-semibold">هزینه به تفکیک دسته</h2>
    <?php if ($pieChart['labels']): ?>
      <div class="relative h-64"><canvas data-chart="<?= $json($pieChart) ?>" aria-label="نمودار هزینه‌ها" role="img"></canvas></div>
    <?php else: ?><p class="py-12 text-center text-sm text-slate-400">در این ماه هزینه‌ای ثبت نشده است.</p><?php endif; ?>
  </section>
  <section class="<?= ui('card') ?>">
    <h2 class="mb-3 font-semibold">درآمد و هزینهٔ ۶ ماه اخیر</h2>
    <div class="relative h-64"><canvas data-chart="<?= $json($barChart) ?>" aria-label="نمودار ماهانه" role="img"></canvas></div>
  </section>
</div>

<section class="mt-6 <?= ui('card') ?> !p-0">
  <div class="flex items-center justify-between px-4 py-3">
    <h2 class="font-semibold">آخرین تراکنش‌ها</h2>
    <a href="<?= e(url('/transactions/create')) ?>" class="<?= ui('btn-primary') ?>">+ تراکنش جدید</a>
  </div>
  <?php if ($recent): ?>
    <ul class="divide-y divide-slate-100 border-t border-slate-100">
      <?php foreach ($recent as $t) { partial('txn_item', ['t' => $t]); } ?>
    </ul>
  <?php else: ?><p class="border-t border-slate-100 py-8 text-center text-sm text-slate-400">هنوز تراکنشی ثبت نشده است.</p><?php endif; ?>
</section>
