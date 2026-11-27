<?php
/**
 * @var string $name  @var string $label
 * اختیاری: $type, $value, $error, $attrs (آرایهٔ attribute ها), $hint (راهنمای زیر فیلد)
 */
$type  = $type ?? 'text';
$value = $value ?? '';
$error = $error ?? '';
$hint  = $hint ?? '';
$attrs = $attrs ?? [];

$attrString = '';
foreach ($attrs as $k => $v) {
    $attrString .= ' ' . e($k) . ($v === true ? '' : '="' . e($v) . '"');
}
// برای screen reader: راهنما و خطا به فیلد وصل می‌شوند
$describedBy = trim(($hint !== '' ? "h-$name " : '') . ($error !== '' ? "e-$name" : ''));
?>
<div>
  <label for="f-<?= e($name) ?>" class="<?= ui('label') ?>">
    <?= e($label) ?><?php if (!empty($attrs['required'])): ?> <span class="text-rose-600" aria-hidden="true">*</span><?php endif; ?>
  </label>
  <input id="f-<?= e($name) ?>" name="<?= e($name) ?>" type="<?= e($type) ?>"
         value="<?= $type === 'password' ? '' : e($value) ?>"
         class="<?= ui('input') ?> <?= $error ? 'border-rose-400' : '' ?>"
         <?= $error ? 'aria-invalid="true"' : '' ?>
         <?= $describedBy !== '' ? 'aria-describedby="' . e($describedBy) . '"' : '' ?><?= $attrString ?>>
  <?php if ($hint !== ''): ?><p id="h-<?= e($name) ?>" class="mt-1 text-xs text-slate-500"><?= e($hint) ?></p><?php endif; ?>
  <?php if ($error !== ''): ?><p id="e-<?= e($name) ?>" class="<?= ui('error-text') ?>" role="alert"><?= e($error) ?></p><?php endif; ?>
</div>
