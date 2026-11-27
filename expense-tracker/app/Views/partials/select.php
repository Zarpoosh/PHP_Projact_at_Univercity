<?php
/** @var string $name @var string $label @var array $options [value => label]; اختیاری: $selected, $error, $placeholder */
$selected = (string)($selected ?? '');
$error = $error ?? '';
?>
<div>
  <label for="f-<?= e($name) ?>" class="<?= ui('label') ?>"><?= e($label) ?></label>
  <select id="f-<?= e($name) ?>" name="<?= e($name) ?>" class="<?= ui('input') ?> <?= $error ? 'border-rose-400' : '' ?>">
    <?php if (isset($placeholder)): ?><option value=""><?= e($placeholder) ?></option><?php endif; ?>
    <?php foreach ($options as $val => $text): ?>
      <option value="<?= e($val) ?>" <?= (string)$val === $selected ? 'selected' : '' ?>><?= e($text) ?></option>
    <?php endforeach; ?>
  </select>
  <?php if ($error): ?><p class="<?= ui('error-text') ?>"><?= e($error) ?></p><?php endif; ?>
</div>
