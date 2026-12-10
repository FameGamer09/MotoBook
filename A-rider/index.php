<?php

declare(strict_types=1);
require_once __DIR__.'/config/app.php';
require_once __DIR__.'/includes/db.php';

$isApiCall = (bool) preg_match('#^/api/#i', ($_SERVER['PATH_INFO'] ?? '') ?: ($_SERVER['REQUEST_URI'] ?? ''));
if ($isApiCall) {
    $_SERVER['PATH_INFO'] = $_SERVER['PATH_INFO'] ?? parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $route = preg_replace('#^.*/A-rider#', '', $_SERVER['PATH_INFO'] ?? '');
    $route = '/'.ltrim($route, '/');
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    require __DIR__.'/api/index.php';
    exit;
}

$riderDashboardUrl = rtrim(PROJECT_URL_BASE, '/').'/rider/dashboard';
header('Location: '.$riderDashboardUrl, true, 302);
exit;
