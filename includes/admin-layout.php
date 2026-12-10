<?php
declare(strict_types=1);

function adminStart(string $title, bool $authenticated = true): void
{
    ?>
    <!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex"><title><?= escape($title) ?> | Studio owner</title>
    <link rel="stylesheet" href="../assets/css/site.css"><link rel="stylesheet" href="../assets/css/admin.css">
    </head><body class="owner"><a class="skip-link" href="#main">Skip to content</a>
    <header class="owner-bar"><a href="index.php"><strong>Krishna</strong> Wedding Studio</a><div>
    <a href="../index.php">View website ↗</a>
    <?php if ($authenticated): ?><form action="index.php" method="post"><?php csrfField(); ?><button name="action" value="logout">Sign out</button></form><?php endif; ?>
    </div></header><div class="owner-layout<?= $authenticated ? '' : ' owner-login' ?>">
    <?php if ($authenticated): ?>
    <nav aria-label="Owner tools">
        <?php foreach (['dashboard'=>'Overview','bookings'=>'Bookings','customers'=>'Customers','gallery'=>'Gallery','services'=>'Services','packages'=>'Packages',
                         'enquiries'=>'Enquiries','testimonials'=>'Testimonials','payments'=>'Payments','reports'=>'Reports','settings'=>'Settings','password'=>'Password'] as $key=>$label): ?>
            <a href="index.php?view=<?= $key ?>"<?= ($GLOBALS['view'] ?? '') === $key ? ' aria-current="page"' : '' ?>><?= $label ?></a>
        <?php endforeach; ?>
    </nav>
    <?php endif; ?>
    <main id="main">
    <h1><?= escape($title) ?></h1>
    <?php if (!empty($_SESSION['admin_flash'])): ?>
    <p class="owner-notice" role="status"><?= escape($_SESSION['admin_flash']) ?></p>
    <?php unset($_SESSION['admin_flash']); endif;
}

function adminEnd(): void
{
    echo '</main></div></body></html>';
}

function adminNotice(string $message, string $location): never
{
    $_SESSION['admin_flash'] = $message;
    redirect('index.php?' . $location);
}

function ownerLog(PDO $db, string $action, ?string $kind = null, ?int $id = null): void
{
    query($db, 'INSERT INTO activity_logs (admin_id,action,entity_type,entity_id) VALUES (?,?,?,?)',
        [$_SESSION['admin'] ?? null, $action, $kind, $id]);
}

function ownerTable(array $headers, array $rows): void
{
    if (!$rows) {
        echo '<p class="owner-empty">No records match.</p>';
        return;
    }
    ?>
    <div class="owner-table"><table><thead><tr>
    <?php foreach ($headers as $header): ?><th scope="col"><?= escape($header) ?></th><?php endforeach; ?>
    </tr></thead><tbody>
    <?php foreach ($rows as $row): ?><tr><?php foreach ($row as $cell): ?><td><?= $cell ?></td><?php endforeach; ?></tr><?php endforeach; ?>
    </tbody></table></div>
    <?php
}

function adminLink(string $label, string $query): string
{
    return '<a class="owner-link" href="' . escape('index.php?' . $query) . '">' . escape($label) . '</a>';
}

function adminField(string $name, string $label, array $row, string $type = 'text', array $options = [], bool $required = false): void
{
    $value = (string) ($row[$name] ?? '');
    ?>
    <label><?= escape($label) ?>
    <?php if ($type === 'textarea'): ?>
        <textarea name="<?= $name ?>" rows="4"<?= $required ? ' required' : '' ?>><?= escape($value) ?></textarea>
    <?php elseif ($type === 'select'): ?>
        <select name="<?= $name ?>"<?= $required ? ' required' : '' ?>>
        <?php foreach ($options as $key => $caption): ?><option value="<?= escape((string) $key) ?>"<?= (string) $key === $value ? ' selected' : '' ?>><?= escape($caption) ?></option><?php endforeach; ?>
        </select>
    <?php elseif ($type === 'checkbox'): ?>
        <span class="check"><input type="checkbox" name="<?= $name ?>" value="1"<?= $value === '1' ? ' checked' : '' ?>> Enabled</span>
    <?php else: ?>
        <input name="<?= $name ?>" type="<?= $type ?>" value="<?= escape($value) ?>"<?= $type === 'number' ? ' min="0" step="0.01"' : '' ?><?= $required ? ' required' : '' ?>>
    <?php endif; ?>
    </label>
    <?php
}

function isMoney(string $value): bool
{
    return preg_match('/^[0-9]{1,8}(?:\.[0-9]{1,2})?$/D', $value) === 1;
}

function saveImage(array $upload): string
{
    if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'] ?? '')
        || ($upload['size'] ?? 0) < 1 || $upload['size'] > 5 * 1024 * 1024) {
        throw new DomainException('Upload a valid image of at most 5 MB.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
    $dimensions = @getimagesize($upload['tmp_name']);
    $allowed = ['image/jpeg' => ['jpg', 'jpeg'], 'image/png' => ['png'], 'image/webp' => ['webp']];
    $extension = strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION));
    if (!$dimensions || ($dimensions['mime'] ?? '') !== $mime || $dimensions[0] > 10000 || $dimensions[1] > 10000
        || !in_array($extension, $allowed[$mime] ?? [], true)) {
        throw new DomainException('Use a genuine JPEG, PNG, or WebP image no larger than 10,000 pixels on either side.');
    }
    $name = bin2hex(random_bytes(16)) . '.' . $allowed[$mime][0];
    if (!move_uploaded_file($upload['tmp_name'], __DIR__ . '/../uploads/' . $name)) {
        throw new RuntimeException('The uploads folder is not writable.');
    }
    return $name;
}

function removeImage(string $filename): void
{
    if (preg_match('~^[a-f0-9]{32}\.(jpg|png|webp)$~D', $filename)) {
        $file = __DIR__ . '/../uploads/' . $filename;
        if (is_file($file) && !unlink($file)) { error_log('A studio image could not be removed.'); }
    }
}
