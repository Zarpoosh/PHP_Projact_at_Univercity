<?php
/** @var int $page @var int $pages @var string $base مسیر @var array $query پارامترهای فیلتر */
if ($pages <= 1) { return; }
$href = static fn(int $p): string => url($base . '?' . http_build_query(array_filter($query, 'strlen') + ['page' => $p]));
?>
<nav class="mt-4 flex items-center justify-between text-sm" aria-label="صفحه‌بندی">
  <?php if ($page > 1): ?><a class="<?= ui('btn-ghost') ?>" href="<?= e($href($page - 1)) ?>">‹ قبلی</a><?php else: ?><span></span><?php endif; ?>
  <span class="text-slate-500">صفحهٔ <?= (int)$page ?> از <?= (int)$pages ?></span>
  <?php if ($page < $pages): ?><a class="<?= ui('btn-ghost') ?>" href="<?= e($href($page + 1)) ?>">بعدی ›</a><?php else: ?><span></span><?php endif; ?>
</nav>
