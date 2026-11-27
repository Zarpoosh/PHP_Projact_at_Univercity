<?php /** @var array $result @var array $categories @var array $filters */
$catOptions = array_column($categories, 'name', 'id'); ?>
<div class="mb-4 flex items-center justify-between">
  <h1 class="text-xl font-bold">تراکنش‌ها</h1>
  <a href="<?= e(url('/transactions/create')) ?>" class="<?= ui('btn-primary') ?>">+ تراکنش جدید</a>
</div>

<form method="get" action="<?= e(url('/transactions')) ?>" class="<?= ui('card') ?> mb-4 grid gap-3 sm:grid-cols-4 sm:items-end">
  <div>
    <label for="f-month" class="<?= ui('label') ?>">ماه</label>
    <input id="f-month" type="month" name="month" value="<?= e($filters['month']) ?>" class="<?= ui('input') ?>" dir="ltr">
  </div>
  <?php partial('select', ['name' => 'type', 'label' => 'نوع', 'selected' => $filters['type'], 'placeholder' => 'همه',
      'options' => ['income' => 'درآمد', 'expense' => 'هزینه']]) ?>
  <?php partial('select', ['name' => 'category', 'label' => 'دسته', 'selected' => $filters['category'],
      'placeholder' => 'همه', 'options' => $catOptions]) ?>
  <button class="<?= ui('btn-primary') ?>" type="submit">فیلتر</button>
</form>

<div class="<?= ui('card') ?> !p-0">
  <?php if ($result['rows']): ?>
    <ul class="divide-y divide-slate-100">
      <?php foreach ($result['rows'] as $t) { partial('txn_item', ['t' => $t, 'actions' => true]); } ?>
    </ul>
  <?php else: ?><p class="py-10 text-center text-sm text-slate-400">تراکنشی پیدا نشد.</p><?php endif; ?>
</div>
<?php partial('pagination', ['page' => $result['page'], 'pages' => $result['pages'],
    'base' => '/transactions', 'query' => $filters]) ?>
