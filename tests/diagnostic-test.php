<?php
/**
 * Tests du calcul du diagnostic (lib/diagnostic.php), sans base de données.
 * Lancer : php tests/diagnostic-test.php  (exécuté aussi avant chaque déploiement)
 */

require __DIR__ . '/../lib/diagnostic.php';

$echecs = 0;
function verifier(bool $condition, string $libelle): void
{
	global $echecs;
	echo ($condition ? 'PASS ' : 'FAIL ') . $libelle . PHP_EOL;
	if (!$condition) {
		$echecs++;
	}
}

$c = contenu();

// Nettoyage : seules les valeurs prévues sont gardées
$r = diagnosticNettoyerReponses([0 => 2, 1 => 5, 2 => '1', 10 => $c['q11']['options'][0], 11 => 'inventé', 12 => [$c['q13']['options'][1], 'pirate'], 14 => str_repeat('a', 3000)]);
verifier($r[0] === 2 && !isset($r[1]) && !isset($r[2]), 'pratiques : 0/1/2 entiers uniquement');
verifier($r[10] === $c['q11']['options'][0] && !isset($r[11]), 'questions à choix : options connues uniquement');
verifier($r[12] === [$c['q13']['options'][1]], 'choix multiples filtrés');
verifier(mb_strlen($r[14]) === 2000, 'texte libre limité à 2000 caractères');
verifier(diagnosticNettoyerReponses('pas un tableau') === [], 'entrée invalide → aucune réponse');

// Score et profils (bornes 7 / 13)
$pratiques = fn(array $v) => array_combine(range(0, 9), $v);
verifier(diagnosticScore([]) === 0, 'aucune réponse → 0/20');
verifier(diagnosticScore($pratiques(array_fill(0, 10, 2))) === 20, 'tout « Oui » → 20/20');
verifier(diagnosticProfil(7)['cle'] === 'rouge' && diagnosticProfil(8)['cle'] === 'fragile', 'borne zone rouge / fragile (7 | 8)');
verifier(diagnosticProfil(13)['cle'] === 'fragile' && diagnosticProfil(14)['cle'] === 'bonne', 'borne fragile / bonne base (13 | 14)');

// Résultat complet (même cas que le test navigateur : 9/20, fragile)
$rep = $pratiques([2, 0, 1, 2, 0, 1, 2, 0, 0, 1]) + [13 => 'Un système pour plusieurs écoles, avec pilotage à distance'];
$res = diagnosticResultat($rep, 'Awa Test Nkouka');
verifier($res['score'] === 9 && $res['profil']['cle'] === 'fragile', 'cas type : 9/20, fragile');
verifier($res['titre'] === 'Awa, ça tient grâce à vos efforts — mais ça vous coûte cher.', 'titre personnalisé, minuscule après la virgule');
verifier($res['sous_titre'] === str_replace('{score}', '9', $c['profils'][1]['sous_titre']), 'sous-titre avec le score');
verifier(array_column($res['domaines'], 'score') === [2, 3, 1, 1, 2], 'scores par domaine');
verifier($res['plus_faible'] === 'Données & organisation', 'domaine le plus faible : premier au score minimal');
verifier($res['phase1'] === [1, 4, 7] && $res['phase2'] === [2, 5, 9], 'plan : 3 premiers « Non » en phase 1, « Parfois » en phase 2');
verifier($res['offre'] === 'Premium — 49 500 FCFA/mois', 'offre recommandée selon la question 14');
verifier(diagnosticResultat([])['offre'] === $c['offre_defaut'], 'offre par défaut sans réponse 14');
verifier(diagnosticResultat([])['titre'] === $c['profils'][0]['titre'], 'sans nom : titre sans prénom');

echo PHP_EOL . ($echecs ? "$echecs échec(s)" : 'Tous les tests passent') . PHP_EOL;
exit($echecs ? 1 : 0);
