<?php
/**
 * Socle commun : configuration, base de données, réponses JSON, échappement HTML.
 */

declare(strict_types=1);

mb_internal_encoding('UTF-8');
date_default_timezone_set('Africa/Brazzaville');

function config(): array
{
	static $config = null;
	if ($config === null) {
		$fichier = __DIR__ . '/../config.php';
		if (!is_file($fichier)) {
			http_response_code(500);
			exit('Configuration absente : copier config.example.php en config.php.');
		}
		$config = require $fichier;
	}
	return $config;
}

function db(): PDO
{
	static $pdo = null;
	if ($pdo === null) {
		$c = config()['db'];
		$pdo = new PDO($c['dsn'], $c['utilisateur'], $c['mot_de_passe'], [
			PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
			PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
			PDO::ATTR_EMULATE_PREPARES => false,
		]);
	}
	return $pdo;
}

/** Échappement HTML. */
function h(?string $texte): string
{
	return htmlspecialchars((string) $texte, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function repondreJson(array $donnees, int $code = 200): void
{
	http_response_code($code);
	header('Content-Type: application/json; charset=utf-8');
	header('Cache-Control: no-store');
	echo json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	exit;
}

/** Jeton du lien de rapport : 32 caractères hexadécimaux (128 bits). */
function nouveauJeton(): string
{
	return bin2hex(random_bytes(16));
}

function jetonValide($jeton): bool
{
	return is_string($jeton) && preg_match('/^[a-f0-9]{32}$/', $jeton) === 1;
}

/** Texte saisi : nettoyé, tronqué. */
function texteCourt($valeur, int $max = 150): string
{
	return is_string($valeur) ? mb_substr(trim(preg_replace('/\s+/u', ' ', $valeur)), 0, $max) : '';
}

function diagnosticParJeton(string $jeton): ?array
{
	$st = db()->prepare('SELECT * FROM diagnostics WHERE jeton = ?');
	$st->execute([$jeton]);
	return $st->fetch() ?: null;
}

function diagnosticParId(int $id): ?array
{
	$st = db()->prepare('SELECT * FROM diagnostics WHERE id = ?');
	$st->execute([$id]);
	return $st->fetch() ?: null;
}

/** Réponses décodées d'une ligne de la table. */
function reponsesDe(array $ligne): array
{
	$r = json_decode($ligne['reponses'] ?? '[]', true);
	return is_array($r) ? $r : [];
}
