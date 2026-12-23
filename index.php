<?php

require_once __DIR__ . '/config/bootstrap.php';

renderHeader('Le labo des failles web', 'index');
?>
<section class="intro">
    <p class="eyebrow">PHP + MySQL · Live coding</p>
    <h1>Le labo des<br><span>failles web.</span></h1>
    <p class="lead">Trois petits formulaires pour observer ce qui se passe lorsque les données utilisateur sont utilisées sans protection.</p>
</section>

<div class="cards">
    <a class="card" href="/login.php">
        <span class="card-number">01 / SQL Injection</span>
        <h2>Connexion</h2>
        <p>Un formulaire d’authentification qui construit sa requête SQL par concaténation.</p>
        <span class="card-link">Ouvrir le formulaire →</span>
    </a>
    <a class="card" href="/search.php">
        <span class="card-number">02 / Reflected XSS</span>
        <h2>Recherche</h2>
        <p>Un terme de recherche réaffiché directement dans la page HTML.</p>
        <span class="card-link">Faire une recherche →</span>
    </a>
    <a class="card" href="/comments.php">
        <span class="card-number">03 / Stored XSS</span>
        <h2>Commentaires</h2>
        <p>Des messages enregistrés en base, puis affichés sans échappement.</p>
        <span class="card-link">Voir les commentaires →</span>
    </a>
</div>

<section class="panel setup-panel">
    <div>
        <p class="eyebrow">Pour commencer</p>
        <h2>Un compte de test est prêt.</h2>
        <p>Après l’import de <code>database.sql</code>, utilisez ces identifiants fictifs sur la page de connexion.</p>
    </div>
    <dl class="credentials">
        <dt>Email</dt><dd><code>admin@example.test</code></dd>
        <dt>Mot de passe</dt><dd><code>demo1234</code></dd>
    </dl>
</section>
<?php renderFooter(); ?>
