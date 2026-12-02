<?php
/**
 * Rapport complet d'un diagnostic : HTML (mêmes sections que l'écran « rapport » de index.html)
 * converti en PDF par Gotenberg, puis mis en cache dans storage/pdf/<jeton>.pdf.
 *
 * Les niveaux sont des pastilles de couleur (CSS), pas des émojis : le Chromium du service PDF
 * n'a pas forcément de police émoji.
 */

require_once __DIR__ . '/diagnostic.php';
require_once __DIR__ . '/gotenberg.php';

function rapportDossierPdf(): string
{
	return __DIR__ . '/../storage/pdf';
}

/**
 * Version du rapport : change dès que les contenus ou ce gabarit changent.
 * Le cache <jeton>-<version>.pdf d'une ancienne version n'est alors plus servi (il est régénéré).
 */
function rapportVersion(): string
{
	static $v = null;
	return $v ??= substr(md5(md5_file(__DIR__ . '/../data/contenu.json') . md5_file(__FILE__)), 0, 10);
}

function rapportCheminPdf(string $jeton): string
{
	return rapportDossierPdf() . '/' . $jeton . '-' . rapportVersion() . '.pdf';
}

/** Supprime toutes les versions en cache du rapport d'un client. */
function rapportOublierPdf(string $jeton): void
{
	foreach (glob(rapportDossierPdf() . '/' . $jeton . '*.pdf') ?: [] as $fichier) {
		@unlink($fichier);
	}
}

/** Nom du fichier téléchargé : Diagnostic-NEXT-<école>-<date>.pdf */
function rapportNomFichier(array $ligne): string
{
	$ecole = $ligne['ecole'] !== '' ? $ligne['ecole'] : $ligne['nom'];
	$ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $ecole) ?: 'ecole';
	$slug = trim(preg_replace('/[^A-Za-z0-9]+/', '-', $ascii), '-') ?: 'ecole';
	return 'Diagnostic-NEXT-' . mb_substr($slug, 0, 60) . '-' . date('Y-m-d', strtotime($ligne['termine_le'] ?? $ligne['cree_le'])) . '.pdf';
}

/** PDF du rapport (depuis le cache s'il existe). @throws RuntimeException si Gotenberg échoue */
function rapportPdf(array $ligne): string
{
	$chemin = rapportCheminPdf($ligne['jeton']);
	if (is_file($chemin)) {
		return file_get_contents($chemin);
	}
	$pdf = gotenbergPdf(rapportHtml($ligne));
	if (!is_dir(rapportDossierPdf())) {
		@mkdir(rapportDossierPdf(), 0755, true);
	}
	rapportOublierPdf($ligne['jeton']); // anciennes versions
	@file_put_contents($chemin, $pdf, LOCK_EX); // cache facultatif : un échec d'écriture n'empêche pas le téléchargement
	return $pdf;
}

/** Logo intégré au document (data URI) : le service PDF ne peut pas aller chercher les images du site. */
function rapportLogo(): string
{
	return 'data:image/png;base64,' . base64_encode(file_get_contents(__DIR__ . '/../images/logo-next-clair.png'));
}

function pastille(string $couleur, string $label): string
{
	return '<span class="pastille ' . h($couleur) . '"></span>' . h($label);
}

function rapportHtml(array $ligne): string
{
	$c = contenu();
	$reponses = reponsesDe($ligne);
	$r = diagnosticResultat($reponses, $ligne['nom']);
	$date = date('d/m/Y', strtotime($ligne['termine_le'] ?? $ligne['cree_le']));
	$reco = fn(int $i) => '<li><b>' . h($c['recommandations'][$i][0]) . '</b> — ' . h($c['recommandations'][$i][1]) . ' <i>Gain : ' . h($c['recommandations'][$i][2]) . '</i></li>';

	ob_start();
	?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Rapport de diagnostic NEXT — <?= h($ligne['ecole'] ?: $ligne['nom']) ?></title>
<style>
@page { size: A4; margin: 14mm 14mm 16mm; }
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: "Segoe UI", Roboto, "Helvetica Neue", Arial, "Liberation Sans", "DejaVu Sans", sans-serif; color: #1F2937; font-size: 10.5pt; line-height: 1.5; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
h2 { font-size: 13.5pt; color: #0F2B4C; margin: 16px 0 6px; break-after: avoid; }
.tete { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; border-bottom: 3px solid #0F2B4C; padding-bottom: 10px; margin-bottom: 14px; }
.logo img { display: block; height: 40px; width: auto; }
.contact { margin-top: 5px; font-size: 8.5pt; line-height: 1.45; color: #5B6B7F; }
.contact a { color: #5B6B7F; text-decoration: none; }
.meta { text-align: right; font-size: 9pt; color: #5B6B7F; }
.meta b { color: #0F2B4C; }
.score { display: flex; gap: 16px; align-items: center; background: #F5F8FC; border: 1px solid #DCE5EF; border-radius: 10px; padding: 12px 14px; }
.score .n { font-size: 28pt; font-weight: 800; color: #0F2B4C; white-space: nowrap; }
.score .p { font-size: 13pt; font-weight: 700; color: #0F2B4C; }
.encadre { background: #EFF6FF; border: 1px solid #BFDBFE; border-radius: 10px; padding: 10px 12px; margin: 10px 0; }
.priorite { background: #F5F8FC; border-left: 4px solid #F2A007; border-radius: 0 10px 10px 0; padding: 8px 12px; margin: 6px 0; break-inside: avoid; }
table { width: 100%; border-collapse: collapse; margin: 8px 0; break-inside: avoid; }
th { background: #0F2B4C; color: #fff; padding: 6px 8px; text-align: left; font-size: 9.5pt; }
td { border: 1px solid #DCE5EF; padding: 6px 8px; vertical-align: top; }
.phase { border: 1px solid #DCE5EF; border-radius: 8px; padding: 8px 10px; margin: 6px 0; break-inside: avoid; }
.phase b { color: #0F2B4C; }
.phase ul { margin: 4px 0 2px 18px; }
.phase li { margin: 3px 0; }
.micro { font-size: 9pt; color: #5B6B7F; }
.cta { background: #0F2B4C; color: #fff; border-radius: 10px; padding: 14px; text-align: center; margin-top: 14px; break-inside: avoid; }
.cta b { color: #F2A007; }
.cta a { color: #fff; }
.pastille { display: inline-block; width: 9px; height: 9px; border-radius: 50%; margin-right: 6px; vertical-align: 1px; }
.red { background: #DC2626; } .amber { background: #D97706; } .green { background: #15803D; }
.bloc { break-inside: avoid; }
</style>
</head>
<body>

<div class="tete">
	<div class="logo">
		<img src="<?= rapportLogo() ?>" alt="NEXT">
		<div class="contact"><a href="https://wa.me/<?= h($c['contact']['whatsapp']) ?>"><?= h($c['contact']['telephone']) ?></a><br><a href="mailto:<?= h($c['contact']['email']) ?>"><?= h($c['contact']['email']) ?></a><br><?= h($c['contact']['ville']) ?></div>
	</div>
	<div class="meta"><b>Rapport de diagnostic</b><br><?= h(($ligne['ecole'] ?: 'Votre école') . ' — ' . $ligne['nom']) ?><br><?= h($date) ?><br><i>Document confidentiel</i></div>
</div>

<div class="score">
	<div class="n"><?= $r['score'] ?>/20</div>
	<div><div class="p"><?= pastille($r['profil']['couleur'], $r['profil']['label']) ?></div><?= h($r['titre']) ?><br><span class="micro"><?= h($r['sous_titre']) ?></span></div>
</div>

<div class="encadre"><?= $c['rapport']['promesse'] ?></div>

<h2>Vos priorités</h2>
<?php foreach ($r['priorites'] as $p): ?>
	<div class="priorite"><?= $p ?></div>
<?php endforeach ?>

<div class="bloc">
<h2>Audit par domaine</h2>
<table>
	<tr><th>Domaine</th><th>Score</th><th>Niveau</th></tr>
	<?php foreach ($r['domaines'] as $d): ?>
		<tr><td><?= h($d['nom']) ?></td><td><b><?= $d['score'] ?>/4</b></td><td><?= pastille($d['niveau']['couleur'], $d['niveau']['label']) ?></td></tr>
	<?php endforeach ?>
</table>
</div>

<?php if (!$r['phase1'] && !$r['phase2']): ?>
	<div class="bloc"><h2>Votre plan d’action</h2><div class="phase"><?= $c['plan']['sans_faiblesse'] ?></div></div>
<?php else: ?>
	<!-- Titre, phrase d'introduction et première phase sur la même page -->
	<div class="bloc">
		<h2>Votre plan d’action</h2>
		<p class="micro">Point le plus fragile : <b><?= h($r['plus_faible']) ?></b>. Par où commencer :</p>
		<?php $premiere = $r['phase1'] ? ['phase1', $r['phase1']] : ['phase2', $r['phase2']] ?>
		<div class="phase"><b><?= h($c['plan'][$premiere[0]]) ?></b><ul><?php foreach ($premiere[1] as $i) echo $reco($i) ?></ul></div>
	</div>
	<?php if ($r['phase1'] && $r['phase2']): // phase 2 après la phase 1 (sinon déjà affichée ci-dessus) ?>
		<div class="phase"><b><?= h($c['plan']['phase2']) ?></b><ul><?php foreach ($r['phase2'] as $i) echo $reco($i) ?></ul></div>
	<?php endif ?>
	<div class="phase"><?= $c['plan']['phase3'] ?></div>
<?php endif ?>
<div class="encadre"><b>Offre recommandée pour vous : <?= h($r['offre']) ?>.</b> <?= h($c['offre_note']) ?></div>

<div class="bloc">
<h2>Ce que vous nous avez dit</h2>
<div class="encadre">
	• Aujourd'hui : <?= h($r['recap']['situation']) ?><br>
	• Votre priorité : <?= h($r['recap']['priorite']) ?><br>
	• Déjà essayé sans succès : <?= h($r['recap']['essaye']) ?><br>
	• Solution souhaitée : <?= h($r['recap']['solution']) ?>
	<?php if ($r['recap']['commentaire'] !== ''): ?><br>• Votre message : « <?= h($r['recap']['commentaire']) ?> »<?php endif ?>
</div>
</div>

<div class="bloc">
<h2>Comment NEXT répond point par point</h2>
<table>
	<tr><th>Votre problème</th><th>La réponse NEXT</th></tr>
	<?php foreach ($c['rapport']['reponses_next'] as [$probleme, $reponse]): ?>
		<tr><td><?= h($probleme) ?></td><td><?= h($reponse) ?></td></tr>
	<?php endforeach ?>
</table>
</div>


<div class="bloc">
<h2>Comment on travaille ensemble</h2>
<table>
	<tr><th>Étape</th><th>Ce qu'on fait avec vous</th></tr>
	<?php foreach ($c['rapport']['etapes'] as [$etape, $quoi]): ?>
		<tr><td><b><?= h($etape) ?></b></td><td><?= h($quoi) ?></td></tr>
	<?php endforeach ?>
</table>
</div>

<div class="cta"><?= $c['rapport']['cta'] ?><br><a href="https://landing.next-edu.io/#demo">Réserver ma démonstration : landing.next-edu.io</a></div>

</body>
</html>
<?php
	return ob_get_clean();
}
