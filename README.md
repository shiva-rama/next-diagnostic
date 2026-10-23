# Diagnostic NEXT

Diagnostic gratuit de 15 questions pour les écoles : résultats immédiats, rapport complet en PDF, enregistrement de chaque évaluation et espace d'administration. PHP ≥ 8.0 + MySQL, sans outil de build. Conception : [docs/conception.md](docs/conception.md).

| Adresse | Rôle |
|---|---|
| `/` (`index.html`) | Le diagnostic |
| `/api/lead.php` | Enregistrement (étapes `init` → `progress` → `complete`) |
| `/api/rapport.php?t=<jeton>` | PDF du rapport d'un client (bouton « Imprimer / Enregistrer en PDF ») |
| `/admin/` | Administration : liste, recherche, fiche, PDF, export Excel |

Les contenus (questions, profils, recommandations, offres, sections du rapport) sont dans **`data/contenu.json`**, lu à la fois par la page et par le PDF : une modification s'applique aux deux.

## En local (WAMP)

1. Créer la base : `CREATE DATABASE next_diagnostic CHARACTER SET utf8mb4;` puis importer `sql/schema.sql`.
2. Copier `config.example.php` en `config.php` et renseigner la base et le hachage du mot de passe admin :
   `php -r "echo password_hash('mon-mot-de-passe', PASSWORD_DEFAULT);"`
3. Ouvrir http://localhost/Next-diagnostic/ et http://localhost/Next-diagnostic/admin/
4. Tests du calcul : `php tests/diagnostic-test.php`

## PDF

Généré par le service **Gotenberg** de l'application NEXT (sur Render, voir `Next/config.inc.php`). L'offre gratuite s'endort après 15 min d'inactivité : le premier PDF peut prendre jusqu'à une minute (message d'attente côté client, nouvels essais côté serveur). Les PDF sont gardés dans `storage/pdf/` et régénérés si le diagnostic change. Si le service ne répond pas, le bouton retombe sur l'impression du navigateur.

## Mise en ligne (Hostinger)

À faire une fois :

1. **hPanel → Domaines → Sous-domaines** : créer `diagnostic.next-edu.io` et noter son dossier (ex. `public_html/diagnostic`).
2. **hPanel → Bases de données → MySQL** : créer une base et un utilisateur (noter nom de la base, utilisateur, mot de passe ; l'hôte est en général `localhost`).
3. **phpMyAdmin** (depuis la même page) → la base → **Importer** → `sql/schema.sql`.
4. **hPanel → Avancé → PHP** : version 8.0 ou plus. **SSL** activé pour le sous-domaine.
5. **GitHub → Settings → Secrets and variables → Actions** : créer les secrets ci-dessous.

| Secret | Valeur |
|---|---|
| `FTP_SERVER` | Hôte FTP (adresse IP de hPanel → Fichiers → Comptes FTP) |
| `FTP_USERNAME` / `FTP_PASSWORD` | Compte FTP |
| `FTP_SERVER_DIR` | Dossier du sous-domaine vu par ce compte FTP, terminé par `/` (ex. `public_html/diagnostic/`) |
| `DB_HOST` | Hôte MySQL (souvent `localhost`) |
| `DB_NAME` / `DB_USER` / `DB_PASSWORD` | Base créée à l'étape 2 |
| `ADMIN_USER` | Identifiant de l'administration (facultatif, `admin` par défaut) |
| `ADMIN_PASSWORD` | Mot de passe de l'administration (10 caractères minimum) |
| `GOTENBERG_URL` | Facultatif : autre service PDF que celui de NEXT |

Ensuite, chaque push sur `main` lance [.github/workflows/deploy.yml](.github/workflows/deploy.yml) : vérification PHP, tests, création de `config.php` à partir des secrets (jamais sur GitHub), envoi FTP.

## Sécurité

- `config.php`, `lib/`, `storage/`, `sql/`, `docs/`, `tests/` : inaccessibles depuis le web (`.htaccess`).
- Le score est recalculé par le serveur ; les réponses reçues sont filtrées (seules les options prévues sont gardées).
- Lien du rapport : jeton aléatoire de 128 bits, propre à chaque client.
- Administration : mot de passe haché, session, protection CSRF, blocage après 5 échecs en 15 min.
