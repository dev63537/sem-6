<?php
declare(strict_types=1);

function escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function loadSettings(PDO $database, array $keys): array
{
    $placeholders = implode(', ', array_fill(0, count($keys), '?'));
    $query = $database->prepare("SELECT name, value FROM settings WHERE name IN ({$placeholders})");
    $query->execute($keys);
    return $query->fetchAll(PDO::FETCH_KEY_PAIR);
}

function whatsappLink(string $number, string $message): string
{
    $digits = preg_replace('/\D+/', '', $number);
    return 'https://wa.me/' . $digits . '?text=' . rawurlencode($message);
}

function text(string $english, string $gujarati): string
{
    return ($GLOBALS['lang'] ?? 'en') === 'gu' ? $gujarati : $english;
}

function localized(array $row, string $key): string
{
    return text((string) ($row[$key . '_en'] ?? $row[$key] ?? ''), (string) (($row[$key . '_gu'] ?? '') ?: ($row[$key . '_en'] ?? $row[$key] ?? '')));
}

function safeLink(?string $url): string
{
    return $url !== null && filter_var($url, FILTER_VALIDATE_URL) && strtolower((string) parse_url($url, PHP_URL_SCHEME)) === 'https' ? $url : '';
}

function mediaUrl(?string $path): string
{
    if (preg_match('~^assets/images/[a-z0-9-]+\.webp$~D', $path ?? '')) {
        return $path;
    }
    return preg_match('~^[a-f0-9]{32}\.(jpg|png|webp)$~D', $path ?? '') ? 'media.php?file=' . rawurlencode($path) : '';
}

function money(string|int|float $amount): string
{
    return '₹' . number_format((float) $amount, fmod((float) $amount, 1.0) === 0.0 ? 0 : 2);
}

function csrf(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function checkCsrf(): void
{
    $token = $_POST['_csrf'] ?? null;
    if (!is_string($token) || !hash_equals(csrf(), $token)) {
        http_response_code(403);
        exit(escape(text('The form expired. Reload the page and try again.', 'ફોર્મની સમયમર્યાદા પૂરી થઈ. પાનું ફરી ખોલીને પ્રયાસ કરો.')));
    }
}

function csrfField(): void
{
    echo '<input type="hidden" name="_csrf" value="' . escape(csrf()) . '">';
}

function redirect(string $url): never
{
    header('Location: ' . $url, true, 303);
    exit;
}

function input(array $values, string $key): string
{
    return is_string($values[$key] ?? null) ? trim($values[$key]) : '';
}

function validLength(string $value, int $min, int $max): bool
{
    $length = preg_match_all('/./us', $value);
    return $length !== false && $length >= $min && $length <= $max;
}

function validDate(string $value): bool
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date !== false && $date->format('Y-m-d') === $value && $value >= '1000-01-01';
}

function mobile(string $value): string
{
    $digits = preg_replace('/[\s()+-]/', '', $value);
    return preg_match('/^(?:91)?([6-9][0-9]{9})$/D', $digits, $parts) ? '+91' . $parts[1] : '';
}

function query(PDO $db, string $sql, array $values = []): PDOStatement
{
    $statement = $db->prepare($sql);
    $statement->execute($values);
    return $statement;
}

function studioMail(array $config, string $recipient, string $subject, string $message): bool
{
    $sender = $config['mail_from'] ?? '';
    if (!filter_var($sender, FILTER_VALIDATE_EMAIL) || !filter_var($recipient, FILTER_VALIDATE_EMAIL)
        || preg_match('/[\r\n]/', $sender . $recipient . $subject)) {
        return false;
    }
    try {
        return @mail($recipient, $subject, $message, ['From' => $sender, 'Content-Type' => 'text/plain; charset=UTF-8']);
    } catch (Throwable) {
        return false;
    }
}
