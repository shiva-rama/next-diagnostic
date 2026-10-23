<?php
/** PDF du rapport d'un diagnostic terminé (même document que celui du client). ?regenerer=1 : ignore le cache. */
require __DIR__ . '/../lib/admin.php';
require __DIR__ . '/../lib/rapport.php';
exigerAdmin();
set_time_limit(180); // réveil du service PDF gratuit

$ligne = diagnosticParId((int) ($_GET['id'] ?? 0));
if (!$ligne || $ligne['statut'] !== 'termine') {
	http_response_code(404);
	exit('Rapport introuvable : le diagnostic n’est pas terminé.');
}
if (!empty($_GET['regenerer'])) {
	rapportOublierPdf($ligne['jeton']);
}

try {
	$pdf = rapportPdf($ligne);
} catch (Throwable $e) {
	error_log('[diagnostic] admin/pdf.php : ' . $e->getMessage());
	http_response_code(503);
	pageDebut('Service PDF indisponible');
	echo '<p class="carte vide">Le service PDF ne répond pas pour l’instant (il peut mettre une minute à se réveiller). <a href="pdf.php?id=' . (int) $ligne['id'] . '">Réessayer</a> · <a href="fiche.php?id=' . (int) $ligne['id'] . '">Retour à la fiche</a></p>';
	pageFin();
	exit;
}

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . rapportNomFichier($ligne) . '"');
header('Content-Length: ' . strlen($pdf));
header('Cache-Control: private, no-store');
echo $pdf;
