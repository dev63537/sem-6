<?php
declare(strict_types=1);

$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
$root = dirname(__DIR__);
$routes = ['/'=>'/index.php', '/admin'=>'/admin/index.php', '/admin/'=>'/admin/index.php'];
$path = $routes[$path] ?? $path;
if (preg_match('~^/(?:index|about|services|portfolio|packages|booking|contact|media|sitemap|admin/index)\.php$~D', $path)) {
    require $root . $path;
    return true;
}

$file = str_contains($path, "\0") ? false : realpath($root . $path);
$assets = realpath($root . '/assets');
if ($path === '/robots.txt' || (str_starts_with($path, '/assets/') && $assets !== false && $file !== false
    && str_starts_with($file, $assets . DIRECTORY_SEPARATOR) && is_file($file)
    && preg_match('/\.(css|js|woff2|woff|webp|jpe?g|png)$/Di', $file))) {
    return false;
}

http_response_code(404);
echo 'Page not found.';
return true;
