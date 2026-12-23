<?php

require_once __DIR__ . '/config/database.php';

$comments = [];
$databaseError = false;
$emptyComment = false;

try {
    $pdo = database();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $content = is_string($_POST['content'] ?? null) ? $_POST['content'] : '';
        
        if (trim($content) === '') {
            $emptyComment = true;
        } else {
            // L'insertion préparée évite une SQLi ici, mais ne protège PAS de XSS.
            $statement = $pdo->prepare('INSERT INTO comments (content) VALUES (:content)');
            $statement->execute(['content' => $content]);
            header('Location: /comments.php', true, 303);
            exit;
        }
    }

    $comments = $pdo->query('SELECT id, content FROM comments ORDER BY id DESC')->fetchAll();
} catch (PDOException | RuntimeException $exception) {
    $databaseError = true;
}

renderHeader('Commentaires', 'comments');
?>
<p class="eyebrow">03 / Stored XSS</p>
<h1>Commentaires</h1>
<p class="lead">Les messages sont conservés en base et affichés à chaque visite.</p>
<div class="demo-grid">
    <section class="panel">
        <h2>Laisser un commentaire</h2>
        <form method="post" action="/comments.php">
            <label for="content">Votre message</label>
            <textarea id="content" name="content" rows="4" placeholder="Bonjour le labo !" required></textarea>
            <button type="submit">Publier le commentaire →</button>
        </form>
        <?php if ($emptyComment): ?>
            <div class="message error" role="alert">Saisissez un commentaire.</div>
        <?php endif; ?>
        <?php if ($databaseError): ?>
            <?php renderDatabaseError(); ?>
        <?php else: ?>
            <div class="result">
                <h3>Messages enregistrés</h3>
                <?php if ($comments === []): ?>
                    <p class="muted">Aucun commentaire pour le moment. À vous de commencer.</p>
                <?php endif; ?>
                <?php foreach ($comments as $comment): ?>
                    <article class="comment">
                        <p class="comment-id">Message #<?= (int) $comment['id'] ?></p>
                        <!-- VULNÉRABLE : le contenu stocké est interprété comme du HTML. -->
                        <div class="user-content"><?= htmlspecialchars($comment['content']) ?></div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
    <aside class="panel explanation">
        <h2>Le point à observer</h2>
        <p>La saisie reste en base. Si elle contient du JavaScript, celui-ci peut s’exécuter à nouveau lorsque la page est consultée.</p>
        <p>Une requête préparée protège l’insertion SQL. L’échappement au moment de l’affichage reste nécessaire pour se protéger des XSS.</p>
        <?php renderCode('foreach ($comments as $comment) {' . "\n" . '    echo $comment[\'content\']; // Sans échappement' . "\n" . '}'); ?>
    </aside>
</div>
<?php renderFooter(); ?>
