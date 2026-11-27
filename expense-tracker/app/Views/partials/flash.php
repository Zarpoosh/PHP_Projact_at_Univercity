<?php
$styles = [
    'success' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
    'error'   => 'bg-rose-50 text-rose-800 ring-rose-200',
    'warning' => 'bg-amber-50 text-amber-800 ring-amber-200',
];
foreach ($messages as $m): ?>
  <div role="alert" class="mb-4 rounded-lg px-4 py-3 text-sm ring-1 <?= e($styles[$m['type']] ?? $styles['warning']) ?>">
    <?= e($m['message']) ?>
  </div>
<?php endforeach; ?>
