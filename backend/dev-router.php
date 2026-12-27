<?php
// Local preview only (npm run dev): built page from dist/php-preview, PHP files from backend/public.
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path === '/api.php' || $path === '/panel.php') {
    require __DIR__ . '/public' . $path;
    return true;
}
return false;
