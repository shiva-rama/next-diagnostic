<?php
/**
 * PDF du rapport complet d'un client : api/rapport.php?t=<jeton>
 * Le jeton (128 bits, aléatoire) est la seule clé : il n'est connu que du client et de l'administration.
 * Échec de Gotenberg → 503 JSON : index.html retombe alors sur l'impression du navigateur.
 */

require __DIR__ . '/../lib/app.php';
require __DIR__ . '/../lib/rapport.php';

header('X-Robots-Tag: noindex');
set_time_limit(180); // réveil du service PDF gratuit : jusqu'à ~1 min

$jeton = $_GET['t'] ?? '';
$ligne = jetonValide($jeton) ? diagnosticParJeton($jeton) : null;
if (!$ligne || $ligne['statut'] !== 'termine') {
	repondreJson(['ok' => false, 'erreur' => 'Rapport introuvable'], 404);
}

try {
	envoyerPdf(rapportPdf($ligne), rapportNomFichier($ligne));
} catch (Throwable $e) {
	error_log('[diagnostic] rapport.php : ' . $e->getMessage());
	repondreJson(['ok' => false, 'erreur' => 'Le service PDF est momentanément indisponible'], 503);
}

function envoyerPdf(string $pdf, string $nom): void
{
	header('Content-Type: application/pdf');
	header('Content-Disposition: attachment; filename="' . $nom . '"');
	header('Content-Length: ' . strlen($pdf));
	header('Cache-Control: private, no-store');
	echo $pdf;
	exit;
}
