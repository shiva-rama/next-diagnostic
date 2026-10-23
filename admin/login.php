<?php
require __DIR__ . '/../lib/admin.php';

header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: DENY');

if (adminConnecte()) {
	header('Location: index.php');
	exit;
}

$erreur = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	verifierCsrf();
	$erreur = connecter((string) ($_POST['utilisateur'] ?? ''), (string) ($_POST['mot_de_passe'] ?? ''));
	if ($erreur === null) {
		header('Location: index.php');
		exit;
	}
}

pageDebut('Connexion');
?>
<form class="carte connexion" method="post" action="login.php">
	<h1>Espace administration</h1>
	<p class="discret">Consultez les diagnostics et les rapports des écoles.</p>
	<?php if ($erreur): ?><p class="alerte" role="alert"><?= h($erreur) ?></p><?php endif ?>
	<input type="hidden" name="csrf" value="<?= h(jetonCsrf()) ?>">
	<label for="utilisateur">Identifiant</label>
	<input id="utilisateur" name="utilisateur" autocomplete="username" required autofocus value="<?= h($_POST['utilisateur'] ?? '') ?>">
	<label for="mot_de_passe">Mot de passe</label>
	<input id="mot_de_passe" name="mot_de_passe" type="password" autocomplete="current-password" required>
	<button class="bouton">Se connecter</button>
</form>
<?php
pageFin();
