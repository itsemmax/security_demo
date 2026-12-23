<?php

declare(strict_types=1);

// En Docker, l'adresse du client est celle de la passerelle du réseau interne.
// compose.yaml limite donc le port publié à 127.0.0.1 sur la machine hôte.
// Hors Docker, on conserve le contrôle direct de l'adresse du client.
$dockerRuntime = getenv('APP_RUNTIME') === 'docker';
if (!$dockerRuntime && !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1', '::ffff:127.0.0.1'], true)) {
    http_response_code(403);
    exit('Laboratoire accessible uniquement en local.');
}

ini_set('display_errors', '0');
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
header(
    "Content-Security-Policy: " .
    "default-src 'self'; " . 
    "script-src 'none'; " .
    "object-src 'none'; " .
    "base-uri 'none'"
);

function renderHeader(string $title, string $active): void
{
    $safeTitle = htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $links = [
        'index' => ['/', 'Accueil'],
        'login' => ['/login.php', '01 · Connexion'],
        'search' => ['/search.php', '02 · Recherche'],
        'comments' => ['/comments.php', '03 · Commentaires'],
    ];
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= $safeTitle ?> · Security Demo</title>
        <link rel="stylesheet" href="/assets/style.css">
    </head>
    <body>
        <header class="site-header">
            <a class="brand" href="/">&lt;/&gt; Security Demo</a>
            <span class="badge">Laboratoire local</span>
        </header>
        <nav aria-label="Navigation principale">
            <?php foreach ($links as $key => [$url, $label]): ?>
                <a href="<?= $url ?>" <?= $active === $key ? 'aria-current="page"' : '' ?>><?= $label ?></a>
            <?php endforeach; ?>
        </nav>
        <main>
            <p class="notice">Application volontairement vulnérable · Données fictives · Usage local uniquement</p>
    <?php
}

function renderFooter(): void
{
    ?>
        </main>
        <footer>Live coding · SQL Injection &amp; XSS · Version vulnérable</footer>
    </body>
    </html>
    <?php
}

function renderCode(string $code): void
{
    // On échappe le code pédagogique ; les sorties vulnérables sont dans les pages.
    echo '<pre><code>' . htmlspecialchars($code, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</code></pre>';
}

function renderDatabaseError(): void
{
    echo '<div class="message error" role="alert">';
    echo 'La base locale est indisponible ou la requête a échoué. ';
    echo 'Vérifiez MySQL, le module pdo_mysql, les paramètres DB_* et l’import de database.sql. ';
    echo 'Les instructions sont dans README.md.</div>';
}
