<?php
/** Fiche d'un diagnostic : coordonnées, résultat, scores par domaine, 15 réponses, PDF, WhatsApp, suppression. */
require __DIR__ . '/../lib/admin.php';
exigerAdmin();

$ligne = diagnosticParId((int) ($_GET['id'] ?? 0));
if (!$ligne) {
	http_response_code(404);
	pageDebut('Introuvable');
	echo '<p class="carte vide">Ce diagnostic n’existe pas (ou plus). <a href="index.php">Retour à la liste</a></p>';
	pageFin();
	exit;
}

$reponses = reponsesDe($ligne);
$termine = $ligne['statut'] === 'termine';
$r = diagnosticResultat($reponses, $ligne['nom']);

pageDebut($ligne['ecole'] ?: $ligne['nom']);
?>
<p><a class="lien" href="index.php">← Tous les diagnostics</a></p>
<div class="entete">
	<div>
		<h1><?= h($ligne['ecole'] ?: 'École non renseignée') ?></h1>
		<p class="discret"><?= h($ligne['nom']) ?> · commencé le <?= h(dateFr($ligne['cree_le'])) ?><?= $termine ? ' · terminé le ' . h(dateFr($ligne['termine_le'])) : '' ?></p>
	</div>
	<div class="boutons">
		<?php if ($termine): ?><a class="bouton" href="pdf.php?id=<?= (int) $ligne['id'] ?>">Télécharger le PDF</a><?php endif ?>
		<a class="bouton whatsapp" href="<?= h(lienWhatsapp($ligne['telephone'])) ?>" target="_blank" rel="noopener">WhatsApp</a>
	</div>
</div>

<div class="grille">
	<section class="carte">
		<h2>Contact</h2>
		<dl class="infos">
			<dt>Nom</dt><dd><?= h($ligne['nom']) ?></dd>
			<dt>WhatsApp</dt><dd><?= h($ligne['telephone']) ?></dd>
			<dt>École</dt><dd><?= h($ligne['ecole'] ?: '—') ?></dd>
			<dt>E-mail</dt><dd><?= $ligne['email'] !== '' ? '<a href="mailto:' . h($ligne['email']) . '">' . h($ligne['email']) . '</a>' : '—' ?></dd>
			<dt>Statut</dt><dd><span class="etiquette <?= h($ligne['statut']) ?>"><?= h(STATUTS[$ligne['statut']]) ?></span><?= $termine ? '' : ' — arrêté à la question ' . ((int) $ligne['question'] + 1) . '/15' ?></dd>
		</dl>
	</section>

	<section class="carte">
		<h2>Résultat<?= $termine ? '' : ' (provisoire)' ?></h2>
		<p class="score"><span class="pastille <?= h($r['profil']['couleur']) ?>"></span><b><?= $r['score'] ?>/20</b> <?= h($r['profil']['label']) ?></p>
		<table class="tableau compact">
			<thead><tr><th>Domaine</th><th>Score</th><th>Niveau</th></tr></thead>
			<tbody>
			<?php foreach ($r['domaines'] as $d): ?>
				<tr><td><?= h($d['nom']) ?></td><td><b><?= $d['score'] ?>/4</b></td><td><span class="pastille <?= h($d['niveau']['couleur']) ?>"></span><?= h($d['niveau']['label']) ?></td></tr>
			<?php endforeach ?>
			</tbody>
		</table>
		<p class="discret">Offre recommandée : <b><?= h($r['offre']) ?></b></p>
	</section>
</div>

<section class="carte">
	<h2>Réponses</h2>
	<ol class="reponses">
		<?php foreach (reponsesEnClair($reponses) as $i => $q): ?>
			<li><span class="discret"><?= h($q['question']) ?></span><br><b><?= nl2br(h($q['reponse'])) ?></b></li>
		<?php endforeach ?>
	</ol>
</section>

<?php if ($termine): ?>
<section class="carte">
	<h2>Lien du rapport du client</h2>
	<p class="discret">Le client peut télécharger son rapport avec ce lien (à ne partager qu’avec lui).</p>
	<?php
	// Racine du site (gère un sous-dossier en local : /Next-diagnostic/admin/fiche.php → /Next-diagnostic)
	$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
	$racine = ($https ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME']))), '/');
	?>
	<input class="lien-rapport" readonly value="<?= h($racine . '/api/rapport.php?t=' . $ligne['jeton']) ?>" onclick="this.select()">
</section>
<?php endif ?>

<form class="supprimer" method="post" action="supprimer.php" onsubmit="return confirm('Supprimer définitivement ce diagnostic et son rapport ?')">
	<input type="hidden" name="csrf" value="<?= h(jetonCsrf()) ?>">
	<input type="hidden" name="id" value="<?= (int) $ligne['id'] ?>">
	<button class="lien danger">Supprimer ce diagnostic</button>
</form>
<?php
pageFin();
