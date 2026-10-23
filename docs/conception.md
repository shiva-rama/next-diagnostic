# Diagnostic NEXT — conception

Validée le 23/10/2026.

## Objectif

Le diagnostic gratuit (15 questions) enregistre chaque évaluation, produit le rapport complet en PDF et permet à l'équipe NEXT de consulter toutes les données et tous les rapports.

## Choix techniques

- **Hébergement** : Hostinger (PHP ≥ 8.0 + MySQL), sous-domaine `diagnostic.next-edu.io`, déploiement GitHub Actions → FTP (comme next-landing).
- **Pas d'outil de build** : HTML/CSS/JS et PHP simples.
- **PDF** : service Gotenberg (Chromium) de l'application NEXT, sur Render (`$gotenbergApiUrl` de `Next/config.inc.php`). Offre gratuite : réveil jusqu'à ~60 s, géré par des nouvels essais sur 502/503/504.

## Structure

| Chemin | Rôle |
|---|---|
| `index.html` | Le diagnostic (accroche, coordonnées, 15 questions, résultats, rapport à l'écran) |
| `data/contenu.json` | **Source unique** des contenus : questions, profils, domaines, recommandations, offres, sections fixes du rapport. Lu par `index.html` et par le PHP |
| `api/lead.php` | Reçoit les étapes `init` / `progress` / `complete` |
| `api/rapport.php?t=<jeton>` | PDF du rapport complet d'un client |
| `admin/` | Espace d'administration (connexion, liste, fiche, PDF, export CSV) |
| `lib/` | Base de données, calcul du diagnostic, rendu du rapport, appel Gotenberg, authentification |
| `config.php` | Réglages (base, Gotenberg, mot de passe admin) — **jamais sur GitHub**, généré au déploiement |
| `storage/pdf/` | PDF générés (cache), inaccessibles depuis le web |
| `sql/schema.sql` | Création des tables |

## Données

Table `diagnostics` : jeton aléatoire (clé du lien du rapport), coordonnées (nom, WhatsApp, école, e-mail), réponses (JSON), dernière question atteinte, statut (`commence` → `en_cours` → `termine`), score /20, profil, dates de création et de mise à jour.

Le **score est recalculé côté serveur** à partir des réponses : on ne fait pas confiance à celui envoyé par le navigateur.

Table `connexions_admin` : tentatives de connexion par adresse IP (blocage après 5 échecs en 15 min).

## Rapport PDF

1. `lib/rapport.php` reconstruit le rapport HTML complet depuis la base et `contenu.json` (mêmes calculs que l'écran, portés en PHP dans `lib/diagnostic.php`).
2. `lib/gotenberg.php` l'envoie à `/forms/chromium/convert/html` (fichier `index.html`, A4, fonds imprimés).
3. Le PDF est mis en cache dans `storage/pdf/<jeton>.pdf` (invalidé si le diagnostic est modifié).

Côté client, « Imprimer / Enregistrer en PDF » télécharge `api/rapport.php?t=<jeton>` avec un message d'attente ; en cas d'échec (service indisponible, mode hors ligne), retour à l'impression du navigateur.

## Administration

Connexion par mot de passe (haché avec `password_hash`, dans `config.php`), session PHP, blocage après 5 échecs. Liste avec recherche (nom, école, téléphone) et filtres (statut, profil, période), fiche détaillée (réponses complètes, scores par domaine, PDF, lien WhatsApp), export CSV (Excel, séparateur `;`, UTF-8 avec BOM).

## Sécurité

- `.htaccess` : `lib/`, `storage/`, `sql/`, `docs/`, `tests/` et `config.php` inaccessibles ; pas de liste de dossiers. `data/contenu.json` reste public (contenus affichés par la page).
- Requêtes SQL préparées ; sorties HTML échappées ; tailles des champs limitées.
- Jeton de 32 caractères hexadécimaux (128 bits) : un client ne peut pas deviner le rapport d'un autre.
- Pages `noindex`.

## Liens

- « Réserver ma démonstration gratuite » → `https://landing.next-edu.io/#demo`
- « Découvrir la plateforme NEXT » → `https://landing.next-edu.io/`
- WhatsApp → `242065599691`
