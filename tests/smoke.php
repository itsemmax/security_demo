<?php

declare(strict_types=1);

// À lancer dans le conteneur : docker compose exec -T web php tests/smoke.php
// Ces tests vérifient la version volontairement vulnérable du laboratoire.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

function check(bool $condition, string $description): void
{
    if (!$condition) {
        throw new RuntimeException($description);
    }

    echo "OK  {$description}\n";
}

function connectDatabase(): PDO
{
    $host = getenv('DB_HOST') ?: 'db';
    $port = getenv('DB_PORT') ?: '3306';
    $name = getenv('DB_NAME') ?: 'security_demo';
    $user = getenv('DB_USER') ?: 'security_demo';
    $password = getenv('DB_PASSWORD');

    return new PDO(
        "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
        $user,
        $password === false ? '' : $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
}

function request(string $path, ?array $form = null): array
{
    $options = [
        'method' => $form === null ? 'GET' : 'POST',
        'ignore_errors' => true,
        'follow_location' => 0,
        'timeout' => 10,
    ];

    if ($form !== null) {
        $options['header'] = 'Content-Type: application/x-www-form-urlencoded';
        $options['content'] = http_build_query($form);
    }

    $body = @file_get_contents(
        'http://127.0.0.1:8000' . $path,
        false,
        stream_context_create(['http' => $options])
    );
    $headers = $http_response_header ?? [];

    if ($body === false || !preg_match('/^HTTP\/\S+\s+(\d{3})/', $headers[0] ?? '', $match)) {
        throw new RuntimeException("Aucune réponse HTTP exploitable pour {$path}");
    }

    return ['status' => (int) $match[1], 'body' => $body, 'headers' => $headers];
}

$pdo = null;
$testComments = [];
$exitCode = 0;

try {
    check(in_array('mysql', PDO::getAvailableDrivers(), true), 'Extension pdo_mysql disponible');
    $pdo = connectDatabase();
    $users = $pdo->query(
        "SELECT email, password FROM users WHERE email IN ('admin@example.test', 'alice@example.test')"
    )->fetchAll(PDO::FETCH_KEY_PAIR);
    check(
        ($users['admin@example.test'] ?? null) === 'demo1234'
        && ($users['alice@example.test'] ?? null) === 'alice1234',
        'Base accessible et deux comptes fictifs initialisés'
    );
    $pdo->query('SELECT id, content FROM comments LIMIT 1');
    check(true, 'Table comments accessible');

    foreach (['/', '/login.php', '/search.php', '/comments.php', '/assets/style.css'] as $path) {
        check(request($path)['status'] === 200, "GET {$path} répond 200");
    }

    $response = request('/login.php', ['email' => 'admin@example.test', 'password' => 'demo1234']);
    check(
        $response['status'] === 200 && str_contains($response['body'], 'Connexion réussie pour admin@example.test'),
        'Connexion avec le compte fictif valide'
    );
    $response = request('/login.php', ['email' => 'admin@example.test', 'password' => 'incorrect']);
    check(
        $response['status'] === 200 && str_contains($response['body'], 'Identifiants incorrects.'),
        'Mauvais mot de passe refusé'
    );
    $response = request('/login.php', ['email' => "admin@example.test' -- ", 'password' => 'incorrect']);
    check(
        $response['status'] === 200 && str_contains($response['body'], 'Connexion réussie pour admin@example.test'),
        'Démonstration SQLi locale conservée'
    );

    $runId = bin2hex(random_bytes(12));
    $reflected = '<strong data-smoke="' . $runId . '">Recherche locale</strong>';
    $response = request('/search.php?' . http_build_query(['q' => $reflected]));
    check(
        $response['status'] === 200 && str_contains($response['body'], $reflected),
        'Recherche : HTML réaffiché sans échappement'
    );

    $testComments = [
        "Smoke {$runId} : commentaire normal",
        "Smoke {$runId} : l'école, \"guillemets\", café 🧪\nDeuxième ligne",
        '<strong data-smoke="' . $runId . '">Commentaire HTML local</strong>',
    ];

    foreach ($testComments as $index => $content) {
        $response = request('/comments.php', ['content' => $content]);
        $hasRedirect = count(array_filter(
            $response['headers'],
            static fn (string $header): bool => preg_match('/^Location:\s*\/comments\.php\s*$/i', $header) === 1
        )) === 1;
        check($response['status'] === 303 && $hasRedirect, 'Publication du commentaire ' . ($index + 1) . ' avec redirection 303');

        // Une nouvelle connexion confirme que le POST a réellement persisté la donnée.
        $freshConnection = connectDatabase();
        $statement = $freshConnection->prepare('SELECT content FROM comments WHERE BINARY content = :content');
        $statement->execute(['content' => $content]);
        check($statement->fetchColumn() === $content, 'Commentaire ' . ($index + 1) . ' conservé exactement en base');
        $freshConnection = null;
    }

    for ($visit = 1; $visit <= 2; $visit++) {
        $response = request('/comments.php');
        check(
            $response['status'] === 200
            && count(array_filter($testComments, static fn (string $content): bool => str_contains($response['body'], $content))) === count($testComments),
            "Visite {$visit} : commentaires persistants et HTML affiché sans échappement"
        );
    }

    foreach (['/database.sql', '/config/database.php', '/Dockerfile', '/compose.yaml', '/README.md', '/tests/smoke.php'] as $path) {
        check(request($path)['status'] === 404, "Fichier interne {$path} non exposé");
    }
} catch (Throwable $exception) {
    fwrite(STDERR, 'ÉCHEC : ' . $exception->getMessage() . "\n");
    $exitCode = 1;
} finally {
    if ($pdo !== null && $testComments !== []) {
        try {
            $delete = $pdo->prepare('DELETE FROM comments WHERE BINARY content = :content');
            foreach ($testComments as $content) {
                $delete->execute(['content' => $content]);
            }
            echo "OK  Nettoyage des seuls commentaires créés par ce test\n";
        } catch (Throwable $exception) {
            fwrite(STDERR, 'ÉCHEC du nettoyage : ' . $exception->getMessage() . "\n");
            $exitCode = 1;
        }
    }
}

if ($exitCode === 0) {
    echo "Tests HTTP et MySQL réussis. L'exécution JavaScript reste à vérifier dans un navigateur.\n";
}

exit($exitCode);
