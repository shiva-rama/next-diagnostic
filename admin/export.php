<?php
/**
 * Export CSV des diagnostics (mêmes filtres que la liste) : séparateur « ; » et UTF-8 avec BOM,
 * pour une ouverture directe dans Excel en français.
 */
require __DIR__ . '/../lib/admin.php';
exigerAdmin();

[$where, $params] = filtresListe($_GET);
$st = db()->prepare("SELECT * FROM diagnostics $where ORDER BY cree_le DESC, id DESC");
$st->execute($params);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="diagnostics-next-' . date('Y-m-d') . '.csv"');
header('Cache-Control: no-store');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");
$entete = ['N°', 'Commencé le', 'Terminé le', 'Statut', 'Nom', 'WhatsApp', 'École', 'E-mail', 'Score /20', 'Profil'];
foreach (reponsesEnClair([]) as $i => $q) {
	$entete[] = 'Q' . ($i + 1) . ' — ' . $q['question'];
}
fputcsv($out, $entete, ';');

while ($l = $st->fetch()) {
	$ligne = [$l['id'], dateFr($l['cree_le']), dateFr($l['termine_le']), STATUTS[$l['statut']], $l['nom'], $l['telephone'], $l['ecole'], $l['email'], $l['score'] ?? '', libelleProfil($l['profil'])];
	foreach (reponsesEnClair(reponsesDe($l)) as $q) {
		$ligne[] = $q['reponse'];
	}
	// Une cellule commençant par = + - @ deviendrait une formule dans Excel
	fputcsv($out, array_map(fn($v) => preg_match('/^[=+\-@]/', (string) $v) ? "'" . $v : $v, $ligne), ';');
}
fclose($out);
