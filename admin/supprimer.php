<?php
/** Suppression d'un diagnostic et de son PDF (ex. tests, demande du client). */
require __DIR__ . '/../lib/admin.php';
require __DIR__ . '/../lib/rapport.php';
exigerAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	http_response_code(405);
	exit;
}
verifierCsrf();

$ligne = diagnosticParId((int) ($_POST['id'] ?? 0));
if ($ligne) {
	db()->prepare('DELETE FROM diagnostics WHERE id = ?')->execute([$ligne['id']]);
	rapportOublierPdf($ligne['jeton']);
}
header('Location: index.php');
