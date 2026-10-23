<?php
/**
 * Outils de l'administration : filtres de la liste (partagés avec l'export CSV), libellés des réponses,
 * lien WhatsApp, gabarit HTML des pages.
 */

require_once __DIR__ . '/app.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/diagnostic.php';

const STATUTS = ['commence' => 'Commencé', 'en_cours' => 'En cours', 'termine' => 'Terminé'];

/** Filtres lus dans $_GET → [clause WHERE, paramètres, filtres normalisés]. */
function filtresListe(array $get): array
{
	$f = [
		'q' => texteCourt($get['q'] ?? '', 100),
		'statut' => array_key_exists($get['statut'] ?? '', STATUTS) ? $get['statut'] : '',
		'profil' => in_array($get['profil'] ?? '', ['rouge', 'fragile', 'bonne'], true) ? $get['profil'] : '',
		'du' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $get['du'] ?? '') ? $get['du'] : '',
		'au' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $get['au'] ?? '') ? $get['au'] : '',
	];
	$where = [];
	$params = [];
	if ($f['q'] !== '') {
		$where[] = '(nom LIKE ? OR ecole LIKE ? OR telephone LIKE ? OR email LIKE ?)';
		$like = '%' . addcslashes($f['q'], '%_\\') . '%';
		array_push($params, $like, $like, $like, $like);
	}
	if ($f['statut'] !== '') {
		$where[] = 'statut = ?';
		$params[] = $f['statut'];
	}
	if ($f['profil'] !== '') {
		$where[] = 'profil = ?';
		$params[] = $f['profil'];
	}
	if ($f['du'] !== '') {
		$where[] = 'cree_le >= ?';
		$params[] = $f['du'] . ' 00:00:00';
	}
	if ($f['au'] !== '') {
		$where[] = 'cree_le <= ?';
		$params[] = $f['au'] . ' 23:59:59';
	}
	return [$where ? 'WHERE ' . implode(' AND ', $where) : '', $params, $f];
}

/** Les 15 questions et la réponse donnée, en clair. @return array<int, array{question:string, reponse:string}> */
function reponsesEnClair(array $reponses): array
{
	$c = contenu();
	$libelles = [];
	foreach ($c['options_pratiques'] as [$label, $valeur]) {
		$libelles[$valeur] = $label;
	}
	$lignes = [];
	foreach ($c['pratiques'] as $i => $question) {
		$lignes[] = ['question' => $question, 'reponse' => isset($reponses[$i]) ? $libelles[$reponses[$i]] : '—'];
	}
	foreach ([10 => 'q11', 11 => 'q12', 12 => 'q13', 13 => 'q14', 14 => 'q15'] as $i => $q) {
		$valeur = $reponses[$i] ?? '';
		$lignes[] = ['question' => $c[$q]['question'], 'reponse' => is_array($valeur) ? (implode(' ; ', $valeur) ?: '—') : ($valeur !== '' ? $valeur : '—')];
	}
	return $lignes;
}

/** Lien wa.me : 06 xxx xx xx (Congo) → 24206xxxxxxx. */
function lienWhatsapp(string $telephone): string
{
	$chiffres = preg_replace('/\D/', '', $telephone);
	if (strlen($chiffres) === 9 && $chiffres[0] === '0') {
		$chiffres = '242' . $chiffres;
	}
	return 'https://wa.me/' . $chiffres;
}

function libelleProfil(?string $cle): string
{
	foreach (contenu()['profils'] as $p) {
		if ($p['cle'] === $cle) {
			return $p['label'];
		}
	}
	return '—';
}

function couleurProfil(?string $cle): string
{
	return ['rouge' => 'red', 'fragile' => 'amber', 'bonne' => 'green'][$cle] ?? 'grey';
}

function dateFr(?string $date, bool $heure = true): string
{
	return $date ? date($heure ? 'd/m/Y H:i' : 'd/m/Y', strtotime($date)) : '—';
}

function pageDebut(string $titre): void
{
	?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= h($titre) ?> — Diagnostics NEXT</title>
<link rel="stylesheet" href="admin.css">
</head>
<body>
<header class="barre">
	<a class="logo" href="index.php">NEXT <span>Diagnostics</span></a>
	<?php if (adminConnecte()): ?>
		<form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= h(jetonCsrf()) ?>"><button class="lien">Se déconnecter</button></form>
	<?php endif ?>
</header>
<main class="page">
	<?php
}

function pageFin(): void
{
	echo "</main>\n</body>\n</html>\n";
}
