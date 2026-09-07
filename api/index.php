<?php
declare(strict_types=1);

$projectRoot = dirname(__DIR__);
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$relativePath = trim(is_string($requestPath) ? $requestPath : '/', '/');

if ($relativePath === '') {
    $relativePath = 'index.php';
}

$relativePath = str_replace('\\', '/', $relativePath);
if (str_contains($relativePath, '..') || !str_ends_with(strtolower($relativePath), '.php')) {
    http_response_code(404);
    exit('Not Found');
}

$targetPath = realpath($projectRoot . DIRECTORY_SEPARATOR . $relativePath);
$rootPath = realpath($projectRoot);

if ($targetPath === false || $rootPath === false || strpos($targetPath, $rootPath . DIRECTORY_SEPARATOR) !== 0) {
    http_response_code(404);
    exit('Not Found');
}

$_SERVER['SCRIPT_NAME'] = '/' . $relativePath;
require $targetPath;