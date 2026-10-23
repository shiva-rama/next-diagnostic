<?php
/**
 * Authentification de l'administration : un compte (config admin), mot de passe haché (password_hash),
 * session PHP, jeton anti-CSRF pour les formulaires, blocage après 5 échecs en 15 min par adresse IP.
 */

const AUTH_ECHECS_MAX = 5;
const AUTH_FENETRE_MINUTES = 15;

function sessionDemarrer(): void
{
	if (session_status() === PHP_SESSION_ACTIVE) {
		return;
	}
	$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
	session_name('next_diag_admin');
	session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
	session_start();
}

function adminConnecte(): bool
{
	sessionDemarrer();
	return !empty($_SESSION['admin']);
}

/** À appeler en tête de chaque page d'administration. */
function exigerAdmin(): void
{
	header('X-Robots-Tag: noindex, nofollow');
	header('X-Frame-Options: DENY');
	if (!adminConnecte()) {
		header('Location: login.php');
		exit;
	}
}

function jetonCsrf(): string
{
	sessionDemarrer();
	if (empty($_SESSION['csrf'])) {
		$_SESSION['csrf'] = bin2hex(random_bytes(16));
	}
	return $_SESSION['csrf'];
}

function verifierCsrf(): void
{
	sessionDemarrer();
	if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'])) {
		http_response_code(400);
		exit('Formulaire expiré : rechargez la page.');
	}
}

function ipClient(): string
{
	return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function connexionBloquee(): bool
{
	$st = db()->prepare('SELECT COUNT(*) FROM connexions_admin WHERE ip = ? AND reussie = 0 AND le > (NOW() - INTERVAL ' . AUTH_FENETRE_MINUTES . ' MINUTE)');
	$st->execute([ipClient()]);
	return (int) $st->fetchColumn() >= AUTH_ECHECS_MAX;
}

/** @return string|null message d'erreur, null si connecté */
function connecter(string $utilisateur, string $motDePasse): ?string
{
	if (connexionBloquee()) {
		return 'Trop de tentatives. Réessayez dans ' . AUTH_FENETRE_MINUTES . ' minutes.';
	}
	$c = config()['admin'];
	$ok = $c['mot_de_passe_hash'] !== ''
		&& hash_equals($c['utilisateur'], $utilisateur)
		&& password_verify($motDePasse, $c['mot_de_passe_hash']);
	db()->prepare('INSERT INTO connexions_admin (ip, reussie) VALUES (?, ?)')->execute([ipClient(), $ok ? 1 : 0]);
	if (!$ok) {
		return 'Identifiant ou mot de passe incorrect.';
	}
	sessionDemarrer();
	session_regenerate_id(true);
	$_SESSION['admin'] = $utilisateur;
	return null;
}

function deconnecter(): void
{
	sessionDemarrer();
	$_SESSION = [];
	session_destroy();
}
