<?php
declare(strict_types=1);

// Vercel front controller for portfolio pages, CMS pages, and their management endpoints.
$path = '/' . trim((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
$routes = [
    '/' => 'index.php',
    '/index.php' => 'index.php',
    '/project.php' => 'project.php',
    '/privacy.php' => 'privacy.php',
    '/terms.php' => 'terms.php',
    '/media.php' => 'media.php',
    '/api/contact.php' => 'api/contact.php',
    '/cms' => 'cms/index.php',
    '/cms/index.php' => 'cms/index.php',
    '/cms/login.php' => 'cms/login.php',
    '/api/manage.php' => 'api/manage.php',
];
$root = dirname(__DIR__);
if (!isset($routes[$path])) {
    http_response_code(404);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>404</title><h1>Page not found.</h1><p><a href="/">Continue</a></p></html>';
    exit;
}
$_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = $path === '/' ? '/index.php' : $path;
chdir(dirname($root . '/' . $routes[$path]));
require $root . '/' . $routes[$path];
