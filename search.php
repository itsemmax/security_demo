<?php

require_once __DIR__ . '/config/bootstrap.php';

$submitted = array_key_exists('q', $_GET);
$search = is_string($_GET['q'] ?? null) ? $_GET['q'] : '';

renderHeader('Recherche', 'search');
?>
<p class="eyebrow">02 / Reflected XSS</p>
<h1>Recherche</h1>
<p class="lead">La valeur envoyée dans l’URL est réaffichée immédiatement dans le HTML.</p>
<div class="demo-grid">
    <section class="panel">
        <h2>Rechercher dans le labo</h2>
        <form method="get" action="/search.php">
            <label for="q">Votre recherche</label>
            <input id="q" name="q" type="text" placeholder="Par exemple : PHP" required>
            <button type="submit">Rechercher →</button>
        </form>
        <?php if ($submitted): ?>
            <div class="result">
                <h3>Terme recherché</h3>
                <!-- VULNÉRABLE : aucune protection à l'affichage de la saisie. -->
                <div class="user-content"><?= htmlspecialchars($search) ?></div>
                <p class="muted">Recherche fictive : aucun catalogue n’est interrogé.</p>
            </div>
        <?php endif; ?>
    </section>
    <aside class="panel explanation">
        <h2>Le point à observer</h2>
        <p>Le navigateur interprète le texte reçu comme du HTML. Du JavaScript peut ainsi s’exécuter dans cette page.</p>
        <p>La saisie vient du paramètre <code>q</code> de l’URL et n’est pas enregistrée en base.</p>
        <?php renderCode('$search = $_GET[\'q\'] ?? \'\';' . "\n" . 'echo $search; // Affichage sans échappement'); ?>
    </aside>
</div>
<?php renderFooter(); ?>
