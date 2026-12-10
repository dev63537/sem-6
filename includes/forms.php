<?php
declare(strict_types=1);

function submissionToken(): string
{
    $token = bin2hex(random_bytes(24));
    return $token . hash_hmac('sha256', $token, csrf());
}

function submissionKey(array $data): string
{
    $token = input($data, 'submission');
    if (!preg_match('/^[a-f0-9]{112}$/D', $token)
        || !hash_equals(hash_hmac('sha256', substr($token, 0, 48), csrf()), substr($token, 48))) {
        return '';
    }
    return hash('sha256', $token);
}

function formInput(string $name, string $label, string $value = '', string $type = 'text', bool $required = true, int $limit = 255): void
{
    ?>
    <label><?= escape($label) ?><input type="<?= escape($type) ?>" name="<?= escape($name) ?>" value="<?= escape($value) ?>" maxlength="<?= $limit ?>"<?= $required ? ' required' : '' ?>></label>
    <?php
}

function formErrors(array $errors): void
{
    if ($errors): ?>
        <ul class="form-errors" role="alert"><?php foreach ($errors as $error): ?><li><?= escape($error) ?></li><?php endforeach; ?></ul>
    <?php endif;
}
