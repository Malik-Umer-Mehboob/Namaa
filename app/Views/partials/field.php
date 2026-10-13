<?php
$name = $name ?? '';
$label = $label ?? '';
$type = $type ?? 'text';
$required = !empty($required);
$value = old($name, $value ?? '');
$err = error($name);
$id = $id ?? $name;
$hint = $hint ?? null;
$attrs = $attrs ?? '';
$dir = $dir ?? null;
$inputmode = $inputmode ?? null;
$autocomplete = $autocomplete ?? null;
$maxlength = $maxlength ?? null;
$placeholder = $placeholder ?? null;
$class = $dir === 'rtl' ? 'field rtl-field' : 'field';
?>
<div class="<?= e($class) ?>">
    <label for="<?= e($id) ?>"><?= e($label) ?><?php if ($required): ?> <span class="req">*</span><?php endif; ?></label>
    <input
        id="<?= e($id) ?>"
        name="<?= e($name) ?>"
        type="<?= e($type) ?>"
        value="<?= e((string) $value) ?>"
        <?= $required ? 'required' : '' ?>
        <?= $dir ? 'dir="' . e($dir) . '"' : '' ?>
        <?= $inputmode ? 'inputmode="' . e($inputmode) . '"' : '' ?>
        <?= $autocomplete ? 'autocomplete="' . e($autocomplete) . '"' : '' ?>
        <?= $maxlength ? 'maxlength="' . e((string) $maxlength) . '"' : '' ?>
        <?= $placeholder ? 'placeholder="' . e($placeholder) . '"' : '' ?>
        aria-invalid="<?= $err ? 'true' : 'false' ?>"
        <?= $err ? 'aria-describedby="' . e($id) . '-error"' : '' ?>
        <?= $attrs ?>
    >
    <?php if ($err): ?><p class="error" id="<?= e($id) ?>-error"><?= e($err) ?></p><?php endif; ?>
    <?php if ($hint && !$err): ?><p class="hint"><?= e($hint) ?></p><?php endif; ?>
</div>
<?php unset($name, $label, $type, $required, $value, $err, $id, $hint, $attrs, $dir, $inputmode, $autocomplete, $maxlength, $placeholder, $class); ?>
