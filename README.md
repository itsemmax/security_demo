# Security Demo — application PHP locale

Support du live coding « Les failles de sécurité – SQL Injection et XSS ».
Cette première étape prépare une application **volontairement vulnérable**, avec des comptes fictifs, pour les démonstrations locales.

## Ce qui est prêt

| Page | Démonstration |
| --- | --- |
| `index.php` | Accueil et accès aux exercices |
| `login.php` | Injection SQL : concaténation de l’email et du mot de passe dans une requête |
| `search.php` | XSS réfléchie : affichage direct du paramètre `q` |
| `comments.php` | XSS stockée : commentaires enregistrés puis affichés sans échappement |

L’insertion des commentaires utilise PDO avec une requête préparée : la faille de cet exercice est leur **affichage HTML**. Les mots de passe des comptes de démonstration sont volontairement stockés en clair. N’utilisez aucune donnée réelle et ne publiez pas cette application.

## Démarrer avec Docker

Prérequis : **Docker Desktop démarré en mode conteneurs Linux**, Docker Compose et un navigateur. PHP et MySQL sont fournis par les conteneurs ; aucune installation native de ces outils n’est nécessaire.

Dans PowerShell, à la racine du projet :

```powershell
.\dev.ps1 up
```

Le script trouve Docker, construit PHP avec `pdo_mysql`, démarre MySQL et attend que les services soient prêts. Au premier démarrage, `database.sql` crée automatiquement les tables et les comptes fictifs.

Ouvrez **http://127.0.0.1:8082/**.

Le port 8082 a été choisi pour éviter les applications existantes qui occupent déjà les ports 8000 et 8080. Les autres conteneurs Docker ne sont pas modifiés.

La commande Compose équivalente est :

```powershell
docker compose up -d --build --wait
```

Si PowerShell ne trouve pas `docker`, le script `dev.ps1` le recherche dans les emplacements d’installation usuels. Vous pouvez aussi appeler directement l’exécutable installé sur cette machine :

```powershell
$docker = 'C:\Users\Youcode\AppData\Local\Programs\DockerDesktop\resources\bin\docker.exe'
& $docker compose up -d --build --wait
```

## Comptes de démonstration

| Email | Mot de passe |
| --- | --- |
| `admin@example.test` | `demo1234` |
| `alice@example.test` | `alice1234` |

## Connexion entre le site et MySQL

| Élément | Configuration Docker |
| --- | --- |
| Service `web` | PHP 8.4 avec PDO MySQL et le routeur `router.php` |
| Service `db` | MySQL 8.4 |
| Adresse de MySQL depuis PHP | `db:3306` |
| Base | `security_demo` |
| Utilisateur de l’application | `security_demo` |
| Mot de passe de cet utilisateur | `security_demo_local` par défaut |
| Stockage | Volume Docker `db_data`, conservé à l’arrêt |
| Accès depuis le navigateur | `127.0.0.1:8082` uniquement |

Dans Docker, `localhost` désigne le conteneur courant. Le site utilise donc **`DB_HOST=db`**, le nom du service MySQL. L’application possède son propre compte de base de données et n’utilise pas `root`.

MySQL n’a aucun port publié sur Windows. Le site attend la vérification de santé de la base avant de démarrer. Les fichiers du projet sont montés dans `/app` en lecture seule pour les conteneurs : vos modifications PHP et CSS sont visibles sans reconstruire l’image. Une modification du `Dockerfile` nécessite de relancer `up` pour reconstruire.

`APP_RUNTIME=docker` autorise le nom `db` et adapte le contrôle d’accès PHP au réseau Docker. Dans ce mode, la restriction à cette machine repose sur le port publié uniquement sur **127.0.0.1** dans `compose.yaml`. Le routeur continue de bloquer les fichiers internes. Ne changez pas cette publication en `0.0.0.0` et ne créez pas de tunnel public vers ce laboratoire.

### Configuration optionnelle

Les valeurs par défaut permettent de démarrer directement. Pour les personnaliser, copiez `.env.example` vers `.env` si ce dernier n’existe pas, puis modifiez-le :

```powershell
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
```

| Variable | Valeur par défaut | Usage |
| --- | --- | --- |
| `APP_PORT` | `8082` | Port du site sur Windows |
| `DB_PASSWORD` | `security_demo_local` | Mot de passe du compte applicatif |
| `DB_ROOT_PASSWORD` | `security_demo_root_local` | Mot de passe d’administration MySQL |

Ces mots de passe sont des valeurs fictives pour le laboratoire local. Les comptes MySQL et leurs mots de passe sont initialisés **uniquement lorsque le volume est vide**. Modifier `.env` ne change pas le mot de passe d’un compte déjà enregistré dans MySQL ; les deux configurations doivent rester cohérentes.

De même, modifier `database.sql` ne réimporte pas automatiquement ce fichier dans une base existante. Ne supprimez pas le volume pour une simple modification de code : il contient vos commentaires et vos comptes.

## Commandes utiles

Toutes les commandes se lancent depuis le dossier du projet :

| Commande PowerShell | Action |
| --- | --- |
| `.\dev.ps1 up` | Construire et démarrer les services ; attendre leur disponibilité |
| `.\dev.ps1 status` | Voir l’état des services |
| `.\dev.ps1 logs` | Afficher les derniers journaux PHP et MySQL |
| `.\dev.ps1 test` | Exécuter les tests d’intégration locaux |
| `.\dev.ps1 db` | Ouvrir le client MySQL avec le compte applicatif |
| `.\dev.ps1 down` | Arrêter et retirer les conteneurs en conservant la base |

Pour `db`, saisissez le mot de passe `DB_PASSWORD` lorsque MySQL le demande (`security_demo_local` par défaut). Exemples de requêtes de vérification :

```sql
SHOW TABLES;
SELECT id, email FROM users;
SELECT id, content FROM comments ORDER BY id DESC;
```

Pour vérifier la persistance, publiez un commentaire, exécutez `down`, puis `up` : le commentaire doit toujours être visible. Le fichier SQL d’initialisation n’efface pas les données existantes.

## Vérifications locales

Les tests automatisés se lancent avec :

```powershell
.\dev.ps1 test
```

Le script `tests/smoke.php` vérifie la connexion PDO, les tables et les comptes, les pages HTTP, la connexion normale et son échec, l’injection SQL prévue, les sorties HTML non échappées et l’enregistrement des commentaires. Il supprime uniquement les commentaires qu’il a créés. L’exécution réelle du JavaScript doit être vérifiée dans le navigateur avec les essais ci-dessous.

Ces essais vérifient que l’environnement et les failles prévues sont disponibles ; les protections seront ajoutées dans les étapes suivantes.

1. **Connexion normale** : connectez-vous avec `admin@example.test` / `demo1234`, puis vérifiez qu’un mauvais mot de passe échoue.
2. **Injection SQL** : dans le champ email, saisissez `admin@example.test' -- `, en conservant l’espace final après `--`. Saisissez un mot de passe quelconque. La connexion doit réussir : la concaténation permet de commenter la condition portant sur le mot de passe.
3. **Recherche normale** : recherchez `Bonjour` ; le texte doit apparaître dans la page.
4. **XSS réfléchie** : recherchez `<script>alert('XSS locale')</script>`. Une boîte de dialogue doit s’afficher dans votre navigateur.
5. **Commentaire normal** : publiez `Mon premier commentaire`, puis rechargez la page ; il doit rester visible.
6. **XSS stockée** : publiez `<img src=x onerror="alert('XSS stockee')">`. Une boîte de dialogue doit apparaître et réapparaître au rechargement de la page des commentaires.
7. **Fichiers internes** : ouvrez `/database.sql` et `/config/database.php` ; le serveur doit répondre `404`.

Pour vider tous les commentaires après la démonstration, ouvrez `.\dev.ps1 db`, puis exécutez volontairement :

```sql
USE security_demo;
DELETE FROM comments;
```

La correction de l’authentification avec `prepare()`, `execute()` et `bindValue()`, l’échappement avec `htmlspecialchars()`, la validation avec `filter_var()` et la CSP font partie des prochaines étapes du live coding.

## En cas de problème avec Docker

- **Docker indisponible** : démarrez Docker Desktop, vérifiez le mode conteneurs Linux et utilisez le chemin complet de `docker.exe` si nécessaire.
- **PowerShell refuse le script `dev.ps1`** : utilisez les commandes `docker compose` directement avec l’exécutable ci-dessus ; aucun changement de politique Windows n’est nécessaire.
- **Port 8082 occupé** : choisissez un autre `APP_PORT` dans `.env`, relancez `up` et ouvrez cette nouvelle adresse.
- **Démarrage ou état de santé en échec** : exécutez `status`, puis `logs`. Le premier démarrage télécharge les images et initialise MySQL.
- **`Access denied` après modification de `.env`** : vérifiez le mot de passe réellement enregistré dans le volume ; une nouvelle variable d’environnement ne modifie pas le compte existant.
- **Base ou tables absentes** : vérifiez les journaux de `db`. Le script d’initialisation est lancé uniquement lors de la création d’un volume vide.
- **`could not find driver`** : relancez `up` pour construire l’image PHP fournie avec `pdo_mysql`.

## Alternative : exécution sans Docker

Cette option exige PHP 8 ou supérieur avec `pdo_mysql` et un serveur MySQL/MariaDB natif déjà installé et démarré. Elle utilise une base différente de celle du conteneur Docker, qui n’expose pas son port.

Depuis PowerShell, ouvrez le client MySQL :

```powershell
mysql --default-character-set=utf8mb4 -u root -p
```

Dans le client MySQL, adaptez le chemin si le projet a été déplacé :

```sql
SOURCE C:/Users/Youcode/OneDrive/Bureau/live coding/security-demo/database.sql;
EXIT;
```

Sans les variables injectées par Docker, `config/database.php` utilise ces valeurs :

| Variable | Valeur par défaut |
| --- | --- |
| `DB_HOST` | `127.0.0.1` |
| `DB_PORT` | `3306` |
| `DB_NAME` | `security_demo` |
| `DB_USER` | `root` |
| `DB_PASSWORD` | chaîne vide |

Définissez les variables nécessaires dans le même terminal que celui utilisé pour PHP. Le fichier `.env` de Compose n’est pas chargé automatiquement par PHP natif.

```powershell
$env:DB_PASSWORD = 'votre-mot-de-passe-local'
php -S 127.0.0.1:8001 router.php
```

Ouvrez **http://127.0.0.1:8001/**. `Ctrl+C` arrête ce serveur. Laissez `APP_RUNTIME` non défini pour cette exécution : le contrôle de l’adresse locale est alors appliqué dans PHP, et seuls `127.0.0.1`, `localhost` et `::1` sont acceptés comme hôtes de base de données.

Si `php` ou `mysql` n’est pas reconnu, utilisez le chemin complet d’une installation existante. Par exemple, uniquement si XAMPP est installé à cet emplacement : `& 'C:\xampp\php\php.exe' -v` et `& 'C:\xampp\mysql\bin\mysql.exe' -u root -p`.
