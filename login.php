<?php

require_once __DIR__ . '/config/database.php';

$submitted = $_SERVER['REQUEST_METHOD'] === 'POST';
$user = false;
$query = null;
$databaseError = false;

if ($submitted) {
    // if(!isset($_POST['email'])){
    //     exit("test");
    // }
    $email = is_string($_POST['email'] ?? null) ? $_POST['email'] : '';
    if(filter_var($email,FILTER_VALIDATE_EMAIL) == false){
        die('test2');
    }
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    // VULNÉRABLE : les valeurs saisies deviennent directement du code SQL.
    // Les mots de passe fictifs sont en clair uniquement pour ce laboratoire.
    $query = "SELECT id, email FROM users WHERE email = :email AND password = :password LIMIT 1";

    try {
        $stmt = database()->prepare($query);
        $stmt->bindValue(':email',$email,PDO::PARAM_STR);
        $stmt->bindValue(':password',$password,PDO::PARAM_STR);
        $stmt->execute();
        $user = $stmt->fetch();
    } catch (PDOException | RuntimeException $exception) {
        $databaseError = true;
    }
}

renderHeader('Connexion', 'login');
?>
<p class="eyebrow">01 / SQL Injection</p>
<h1>Connexion</h1>
<p class="lead">Ce formulaire insère directement vos saisies dans une requête SQL.</p>
<div class="demo-grid">
    <section class="panel">
        <h2>Se connecter</h2>
        <p class="muted">Compte fictif : <code>admin@example.test</code> / <code>demo1234</code></p>
        <form method="post" action="/login.php">
            <label for="email">Email</label>
            <!-- Un champ texte permet d'observer les saisies pendant le live coding. -->
            <input id="email" name="email" type="text" autocomplete="off" placeholder="admin@example.test" >
            <label for="password">Mot de passe</label>
            <input id="password" name="password" type="password" autocomplete="off" >
            <button type="submit">Se connecter →</button>
        </form>
        <?php if ($databaseError): ?>
            <?php renderDatabaseError(); ?>
        <?php elseif ($submitted && $user): ?>
            <div class="message success" role="status">Connexion réussie pour <?= htmlspecialchars($user['email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>.</div>
        <?php elseif ($submitted): ?>
            <div class="message error" role="status">Identifiants incorrects.</div>
        <?php endif; ?>
    </section>
    <aside class="panel explanation">
        <h2>Le point à observer</h2>
        <p>Les données saisies sont concaténées à la requête. Elles peuvent modifier sa structure et donc le résultat de l’authentification.</p>
        <p>Cette page affiche le résultat du contrôle des identifiants ; elle ne crée pas de session utilisateur.</p>
        <?php if ($query !== null): ?>
            <h3>Requête exécutée</h3>
            <?php renderCode($query); ?>
        <?php else: ?>
            <?php renderCode('$query = "SELECT id, email FROM users WHERE email = \'" . $email . "\' AND password = \'" . $password . "\' LIMIT 1";' . "\n" . '$user = $pdo->query($query)->fetch();'); ?>
        <?php endif; ?>
    </aside>
</div>
<?php renderFooter(); ?>
