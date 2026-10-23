<?php
/** Liste des diagnostics : recherche, filtres, statistiques, pagination. */
require __DIR__ . '/../lib/admin.php';
exigerAdmin();

const PAR_PAGE = 50;

[$where, $params, $f] = filtresListe($_GET);
$page = max(1, (int) ($_GET['page'] ?? 1));

$st = db()->prepare("SELECT COUNT(*) total, SUM(statut = 'termine') termines, ROUND(AVG(score), 1) moyenne,
	SUM(profil = 'rouge') rouge, SUM(profil = 'fragile') fragile, SUM(profil = 'bonne') bonne FROM diagnostics $where");
$st->execute($params);
$stats = $st->fetch();
$pages = max(1, (int) ceil($stats['total'] / PAR_PAGE));
$page = min($page, $pages);

$st = db()->prepare("SELECT id, nom, telephone, ecole, statut, score, profil, question, cree_le FROM diagnostics $where ORDER BY cree_le DESC, id DESC LIMIT " . PAR_PAGE . ' OFFSET ' . (($page - 1) * PAR_PAGE));
$st->execute($params);
$lignes = $st->fetchAll();

$requete = fn(array $plus = []) => '?' . http_build_query(array_filter(array_merge($f, $plus), fn($v) => $v !== '' && $v !== null));

pageDebut('Diagnostics');
?>
<div class="entete">
	<h1>Diagnostics</h1>
	<a class="bouton secondaire" href="export.php<?= h($requete()) ?>">Exporter (Excel)</a>
</div>

<section class="stats" aria-label="Statistiques">
	<div><b><?= (int) $stats['total'] ?></b>diagnostics</div>
	<div><b><?= (int) $stats['termines'] ?></b>terminés</div>
	<div><b><?= $stats['moyenne'] !== null ? h(str_replace('.', ',', (string) $stats['moyenne'])) . '/20' : '—' ?></b>score moyen</div>
	<div><b><span class="pastille red"></span><?= (int) $stats['rouge'] ?></b>zone rouge</div>
	<div><b><span class="pastille amber"></span><?= (int) $stats['fragile'] ?></b>fragiles</div>
	<div><b><span class="pastille green"></span><?= (int) $stats['bonne'] ?></b>bonne base</div>
</section>

<form class="filtres" method="get">
	<input type="search" name="q" value="<?= h($f['q']) ?>" placeholder="Nom, école, téléphone, e-mail…" aria-label="Rechercher">
	<select name="statut" aria-label="Statut">
		<option value="">Tous les statuts</option>
		<?php foreach (STATUTS as $cle => $label): ?><option value="<?= $cle ?>" <?= $f['statut'] === $cle ? 'selected' : '' ?>><?= h($label) ?></option><?php endforeach ?>
	</select>
	<select name="profil" aria-label="Profil">
		<option value="">Tous les profils</option>
		<?php foreach (['rouge', 'fragile', 'bonne'] as $cle): ?><option value="<?= $cle ?>" <?= $f['profil'] === $cle ? 'selected' : '' ?>><?= h(libelleProfil($cle)) ?></option><?php endforeach ?>
	</select>
	<label>Du <input type="date" name="du" value="<?= h($f['du']) ?>"></label>
	<label>au <input type="date" name="au" value="<?= h($f['au']) ?>"></label>
	<button class="bouton">Filtrer</button>
	<?php if (array_filter($f)): ?><a class="lien" href="index.php">Effacer</a><?php endif ?>
</form>

<?php if (!$lignes): ?>
	<p class="carte vide">Aucun diagnostic<?= array_filter($f) ? ' pour ces critères' : ' pour l’instant' ?>.</p>
<?php else: ?>
<div class="tableau-defile">
<table class="tableau">
	<thead><tr><th>Date</th><th>Contact</th><th>École</th><th>Statut</th><th>Score</th><th></th></tr></thead>
	<tbody>
	<?php foreach ($lignes as $l): ?>
		<tr>
			<td class="nowrap"><?= h(dateFr($l['cree_le'])) ?></td>
			<td><a href="fiche.php?id=<?= (int) $l['id'] ?>"><b><?= h($l['nom']) ?></b></a><br><span class="discret"><?= h($l['telephone']) ?></span></td>
			<td><?= h($l['ecole'] ?: '—') ?></td>
			<td><span class="etiquette <?= h($l['statut']) ?>"><?= h(STATUTS[$l['statut']]) ?></span><?php if ($l['statut'] !== 'termine'): ?><br><span class="discret">question <?= (int) $l['question'] + 1 ?>/15</span><?php endif ?></td>
			<td class="nowrap"><?php if ($l['score'] !== null): ?><span class="pastille <?= couleurProfil($l['profil']) ?>"></span><b><?= (int) $l['score'] ?>/20</b> <span class="discret"><?= h(libelleProfil($l['profil'])) ?></span><?php else: ?>—<?php endif ?></td>
			<td class="nowrap actions"><a href="fiche.php?id=<?= (int) $l['id'] ?>">Fiche</a><?php if ($l['statut'] === 'termine'): ?> · <a href="pdf.php?id=<?= (int) $l['id'] ?>">PDF</a><?php endif ?></td>
		</tr>
	<?php endforeach ?>
	</tbody>
</table>
</div>
<?php if ($pages > 1): ?>
	<nav class="pagination" aria-label="Pages">
		<?php if ($page > 1): ?><a href="<?= h($requete(['page' => $page - 1])) ?>">← Précédente</a><?php endif ?>
		<span>Page <?= $page ?> / <?= $pages ?></span>
		<?php if ($page < $pages): ?><a href="<?= h($requete(['page' => $page + 1])) ?>">Suivante →</a><?php endif ?>
	</nav>
<?php endif ?>
<?php endif ?>
<?php
pageFin();
