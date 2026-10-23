<?php
/**
 * Modèle de configuration. Copier en config.php (jamais commité) et renseigner.
 * En ligne, config.php est généré par le déploiement (.github/workflows/deploy.yml) à partir des secrets GitHub.
 *
 * Mot de passe admin : mettre son hachage, obtenu avec
 *   php -r "echo password_hash('votre-mot-de-passe', PASSWORD_DEFAULT), PHP_EOL;"
 */
return [
	'db' => [
		'dsn' => 'mysql:host=127.0.0.1;port=3306;dbname=next_diagnostic;charset=utf8mb4',
		'utilisateur' => 'root',
		'mot_de_passe' => '',
	],
	// Service Gotenberg (Chromium) de l'application NEXT, voir Next/config.inc.php
	'gotenberg' => [
		'url' => 'https://gotenberg-7-3mbc.onrender.com',
		'utilisateur' => '',
		'mot_de_passe' => '',
		// Offre gratuite Render : l'instance dort après 15 min et répond 502/503 au réveil
		'reveil_secondes' => 75,
	],
	'admin' => [
		'utilisateur' => 'admin',
		'mot_de_passe_hash' => '',
	],
];
