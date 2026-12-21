<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$frontendMatch = preg_match('#^/frontend/views/(login|register|dashboard)\.html$#', $path, $matches);
if ($frontendMatch) {
    $file = dirname(__DIR__) . '/frontend/views/' . $matches[1] . '.html';
    if (is_file($file)) {
        header('Content-Type: text/html; charset=UTF-8');
        readfile($file);
        return true;
    }
}
if (is_file(__DIR__ . $path) && $path !== '/') {
    return false;
}
require __DIR__ . '/index.php';
