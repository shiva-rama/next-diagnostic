<?php
/**
 * Enregistrement du diagnostic, appelé par index.html (apiSend) :
 *   init     {nom, tel, ecole, email}       → crée la ligne, renvoie {token}
 *   progress {token, qi, answers}           → met à jour les réponses (diagnostic en cours)
 *   complete {token, answers}               → termine : score recalculé ici, renvoie {token, report_url}
 */

require __DIR__ . '/../lib/app.php';
require __DIR__ . '/../lib/diagnostic.php';
require __DIR__ . '/../lib/rapport.php';

header('X-Robots-Tag: noindex');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	repondreJson(['ok' => false, 'erreur' => 'Méthode non autorisée'], 405);
}

$brut = file_get_contents('php://input', false, null, 0, 65536);
$p = json_decode($brut ?: '', true);
if (!is_array($p)) {
	repondreJson(['ok' => false, 'erreur' => 'Requête invalide'], 400);
}

try {
	switch ($p['action'] ?? '') {
		case 'init':
			$nom = texteCourt($p['nom'] ?? '');
			$tel = texteCourt($p['tel'] ?? '', 40);
			if ($nom === '' || $tel === '') {
				repondreJson(['ok' => false, 'erreur' => 'Nom et téléphone obligatoires'], 422);
			}
			$jeton = nouveauJeton();
			db()->prepare('INSERT INTO diagnostics (jeton, nom, telephone, ecole, email, reponses) VALUES (?, ?, ?, ?, ?, ?)')
				->execute([$jeton, $nom, $tel, texteCourt($p['ecole'] ?? ''), texteCourt($p['email'] ?? ''), '{}']);
			repondreJson(['ok' => true, 'token' => $jeton]);

		case 'progress':
			$ligne = ligneDuJeton($p);
			if ($ligne['statut'] !== 'termine') { // une réponse tardive n'écrase pas un diagnostic terminé
				$reponses = diagnosticNettoyerReponses($p['answers'] ?? []);
				$qi = max(0, min(14, (int) ($p['qi'] ?? 0)));
				db()->prepare("UPDATE diagnostics SET reponses = ?, question = GREATEST(question, ?), statut = 'en_cours' WHERE id = ?")
					->execute([json_encode($reponses, JSON_UNESCAPED_UNICODE), $qi, $ligne['id']]);
			}
			repondreJson(['ok' => true, 'token' => $ligne['jeton']]);

		case 'complete':
			$ligne = ligneDuJeton($p);
			$reponses = diagnosticNettoyerReponses($p['answers'] ?? []);
			$score = diagnosticScore($reponses);
			db()->prepare("UPDATE diagnostics SET reponses = ?, question = 14, statut = 'termine', score = ?, profil = ?, termine_le = COALESCE(termine_le, NOW()) WHERE id = ?")
				->execute([json_encode($reponses, JSON_UNESCAPED_UNICODE), $score, diagnosticProfil($score)['cle'], $ligne['id']]);
			rapportOublierPdf($ligne['jeton']); // réponses modifiées : le PDF sera régénéré
			repondreJson(['ok' => true, 'token' => $ligne['jeton'], 'report_url' => 'api/rapport.php?t=' . $ligne['jeton']]);

		default:
			repondreJson(['ok' => false, 'erreur' => 'Action inconnue'], 400);
	}
} catch (Throwable $e) {
	error_log('[diagnostic] lead.php : ' . $e->getMessage());
	repondreJson(['ok' => false, 'erreur' => 'Erreur serveur'], 500);
}

function ligneDuJeton(array $p): array
{
	$jeton = $p['token'] ?? '';
	$ligne = jetonValide($jeton) ? diagnosticParJeton($jeton) : null;
	if (!$ligne) {
		repondreJson(['ok' => false, 'erreur' => 'Diagnostic introuvable'], 404);
	}
	return $ligne;
}
