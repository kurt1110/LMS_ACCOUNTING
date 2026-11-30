<?php

$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (!is_string($requestPath)) {
    http_response_code(400);
    exit('400 Bad Request');
}

$requestPath = rawurldecode($requestPath);
if (preg_match('#^/(?:config|includes|process|routes|database|scripts|vendor)(?:/|$)#i', $requestPath)
    || preg_match('#(^|/)\.#', $requestPath)
) {
    http_response_code(404);
    exit('404 Not Found');
}

$projectRoot = realpath(__DIR__);
$requestedFile = realpath(__DIR__ . DIRECTORY_SEPARATOR . ltrim(
    str_replace('/', DIRECTORY_SEPARATOR, $requestPath),
    DIRECTORY_SEPARATOR
));

if ($requestedFile !== false && $projectRoot !== false) {
    foreach (['config', 'includes', 'process', 'routes', 'database', 'scripts', 'vendor'] as $privateDirectory) {
        $privatePath = $projectRoot . DIRECTORY_SEPARATOR . $privateDirectory . DIRECTORY_SEPARATOR;
        if (str_starts_with($requestedFile, $privatePath)) {
            http_response_code(404);
            exit('404 Not Found');
        }
    }
}

if (
    $requestPath !== '/'
    && $requestedFile !== false
    && $projectRoot !== false
    && str_starts_with($requestedFile, $projectRoot . DIRECTORY_SEPARATOR)
    && is_file($requestedFile)
) {
    return false;
}

require __DIR__ . '/portal.php';
