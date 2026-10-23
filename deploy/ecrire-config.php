<?php
/**
 * Génère config.php à partir des variables d'environnement (secrets GitHub), pendant le déploiement.
 * Le mot de passe admin est reçu en clair et stocké haché (password_hash).
 * Usage : php deploy/ecrire-config.php > config.php
 */

$requis = ['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASSWORD', 'ADMIN_PASSWORD'];
$manquants = array_filter($requis, fn($v) => (string) getenv($v) === '');
if ($manquants) {
	fwrite(STDERR, 'Secrets GitHub manquants : ' . implode(', ', $manquants) . PHP_EOL);
	exit(1);
}
if (strlen((string) getenv('ADMIN_PASSWORD')) < 10) {
	fwrite(STDERR, 'ADMIN_PASSWORD doit faire au moins 10 caractères.' . PHP_EOL);
	exit(1);
}

$config = [
	'db' => [
		'dsn' => sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', getenv('DB_HOST'), getenv('DB_NAME')),
		'utilisateur' => getenv('DB_USER'),
		'mot_de_passe' => getenv('DB_PASSWORD'),
	],
	'gotenberg' => [
		'url' => getenv('GOTENBERG_URL') ?: 'https://gotenberg-7-3mbc.onrender.com',
		'utilisateur' => getenv('GOTENBERG_USER') ?: '',
		'mot_de_passe' => getenv('GOTENBERG_PASSWORD') ?: '',
		'reveil_secondes' => 75,
	],
	'admin' => [
		'utilisateur' => getenv('ADMIN_USER') ?: 'admin',
		'mot_de_passe_hash' => password_hash(getenv('ADMIN_PASSWORD'), PASSWORD_DEFAULT),
	],
];

echo "<?php\n// Généré par le déploiement (deploy/ecrire-config.php) le " . gmdate('Y-m-d H:i') . " UTC — ne pas modifier sur le serveur.\nreturn " . var_export($config, true) . ";\n";
