<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$base = rtrim(safeLink($studio['site_url'] ?? ''), '/');
if (!$base) { http_response_code(404); exit; }
header('Content-Type: application/xml; charset=UTF-8');
echo '<?xml version="1.0" encoding="UTF-8"?>', '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
foreach (['index','about','services','portfolio','packages','booking','contact'] as $route) {
    echo '<url><loc>', escape($base . '/' . $route . '.php'), '</loc></url>';
}
echo '</urlset>';
