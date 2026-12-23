<?php

// Toujours lancer avec : php -S 127.0.0.1:8000 router.php
require_once __DIR__ . '/config/bootstrap.php';

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$routes = [
    '/' => 'index.php',
    '/index.php' => 'index.php',
    '/login.php' => 'login.php',
    '/search.php' => 'search.php',
    '/comments.php' => 'comments.php',
];

if ($path === '/assets/style.css') {
    header('Content-Type: text/css; charset=UTF-8');
    readfile(__DIR__ . '/assets/style.css');
    return;
}

if (isset($routes[$path])) {
    require __DIR__ . '/' . $routes[$path];
    return;
}

// Ne pas exposer le SQL, la configuration ou les fichiers de documentation.
http_response_code(404);
renderHeader('Page introuvable', '');
echo '<h1>Page introuvable</h1><p><a href="/">Revenir à l’accueil</a></p>';
renderFooter();
