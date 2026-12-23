<?php

declare(strict_types=1);

// Exécuté par Docker en ligne de commande ; jamais exposé par le routeur HTTP.
require_once __DIR__ . '/../config/database.php';

try {
    database()->query('SELECT id FROM users LIMIT 1');
    database()->query('SELECT id FROM comments LIMIT 1');

    $context = stream_context_create(['http' => ['timeout' => 2]]);
    if (@file_get_contents('http://127.0.0.1:8000/', false, $context) === false) {
        throw new RuntimeException('Le serveur HTTP ne répond pas.');
    }

    exit(0);
} catch (Throwable $exception) {
    fwrite(STDERR, "Le serveur web ou la base de données est indisponible.\n");
    exit(1);
}
