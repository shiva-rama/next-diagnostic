<?php
/**
 * Calcul du diagnostic à partir des réponses : port fidèle de la logique de index.html
 * (finishQuiz). Les contenus viennent de data/contenu.json, source unique partagée avec l'écran.
 */

function contenu(): array
{
	static $c = null;
	if ($c === null) {
		$c = json_decode(file_get_contents(__DIR__ . '/../data/contenu.json'), true, 512, JSON_THROW_ON_ERROR);
	}
	return $c;
}

/**
 * Nettoie les réponses reçues du navigateur : seules les valeurs prévues sont gardées.
 * Format : clés 0–9 → 0/1/2 ; 10, 11, 13 → une option ; 12 → liste d'options ; 14 → texte libre.
 */
function diagnosticNettoyerReponses($brut): array
{
	$c = contenu();
	$brut = is_array($brut) ? $brut : [];
	$r = [];
	for ($i = 0; $i < 10; $i++) {
		if (isset($brut[$i]) && in_array($brut[$i], [0, 1, 2], true)) {
			$r[$i] = $brut[$i];
		}
	}
	foreach ([10 => 'q11', 11 => 'q12', 13 => 'q14'] as $i => $q) {
		if (isset($brut[$i]) && is_string($brut[$i]) && in_array($brut[$i], $c[$q]['options'], true)) {
			$r[$i] = $brut[$i];
		}
	}
	if (isset($brut[12]) && is_array($brut[12])) {
		$r[12] = array_values(array_intersect($c['q13']['options'], $brut[12]));
	}
	if (isset($brut[14]) && is_string($brut[14])) {
		$r[14] = mb_substr(trim($brut[14]), 0, 2000);
	}
	return $r;
}

/** Score /20 : somme des 10 questions de pratiques (réponse absente = 0). */
function diagnosticScore(array $reponses): int
{
	$s = 0;
	for ($i = 0; $i < 10; $i++) {
		$s += (int) ($reponses[$i] ?? 0);
	}
	return $s;
}

function diagnosticProfil(int $score): array
{
	$profils = contenu()['profils'];
	foreach ($profils as $p) {
		if ($score <= $p['max']) {
			return $p;
		}
	}
	return end($profils);
}

/**
 * Résultat complet, tel qu'affiché à l'écran et dans le rapport.
 *
 * @return array{score:int, profil:array, titre:string, sous_titre:string, priorites:string[],
 *               domaines:array, plus_faible:string, phase1:int[], phase2:int[], offre:string, recap:array}
 */
function diagnosticResultat(array $reponses, string $nom = ''): array
{
	$c = contenu();
	$score = diagnosticScore($reponses);
	$profil = diagnosticProfil($score);

	// Domaines : le plus faible est le premier au score minimal (comme à l'écran)
	$domaines = [];
	$plusFaible = '';
	$min = 99;
	foreach ($c['domaines'] as [$nomDomaine, [$a, $b]]) {
		$ds = (int) ($reponses[$a] ?? 0) + (int) ($reponses[$b] ?? 0);
		$niveau = end($c['niveaux_domaine']);
		foreach ($c['niveaux_domaine'] as $n) {
			if ($ds <= $n['max']) {
				$niveau = $n;
				break;
			}
		}
		$domaines[] = ['nom' => $nomDomaine, 'score' => $ds, 'niveau' => $niveau];
		if ($ds < $min) {
			$min = $ds;
			$plusFaible = $nomDomaine;
		}
	}

	// Plan : « Non » → phase 1 (3 premières), « Parfois » → phase 2
	$phase1 = $phase2 = [];
	for ($i = 0; $i < 10; $i++) {
		$v = (int) ($reponses[$i] ?? 0);
		if ($v === 0) {
			$phase1[] = $i;
		} elseif ($v === 1) {
			$phase2[] = $i;
		}
	}

	$prenom = $nom !== '' ? preg_split('/\s+/', trim($nom))[0] : '';

	return [
		'score' => $score,
		'profil' => $profil,
		// « Jean, votre gestion… » : minuscule après la virgule
		'titre' => $prenom !== '' ? $prenom . ', ' . mb_strtolower(mb_substr($profil['titre'], 0, 1)) . mb_substr($profil['titre'], 1) : $profil['titre'],
		'sous_titre' => str_replace('{score}', (string) $score, $profil['sous_titre']),
		'priorites' => $profil['priorites'],
		'domaines' => $domaines,
		'plus_faible' => $plusFaible,
		'phase1' => array_slice($phase1, 0, 3),
		'phase2' => $phase2,
		'offre' => $c['offres'][$reponses[13] ?? ''] ?? $c['offre_defaut'],
		'recap' => [
			'situation' => $reponses[10] ?? '—',
			'priorite' => $reponses[11] ?? '—',
			'essaye' => !empty($reponses[12]) ? implode(' ; ', $reponses[12]) : '—',
			'solution' => $reponses[13] ?? '—',
			'commentaire' => $reponses[14] ?? '',
		],
	];
}
