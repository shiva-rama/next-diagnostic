<?php
/**
 * Conversion HTML → PDF par Gotenberg (Chromium), comme NsPdfGotenbergRendu dans Next/functions/PDF.php :
 * le document part en multipart sous le nom index.html (imposé par Gotenberg).
 *
 * Offre gratuite Render : l'instance s'endort après un quart d'heure et répond 502/503/504
 * (ou ne répond pas) pendant son réveil ; on réessaie jusqu'à config gotenberg.reveil_secondes.
 */

function gotenbergPdf(string $html): string
{
	$c = config()['gotenberg'];
	if (empty($c['url'])) {
		throw new RuntimeException('Gotenberg non configuré');
	}

	$dossier = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'next-diag-' . bin2hex(random_bytes(6));
	mkdir($dossier, 0700);
	$fichier = $dossier . DIRECTORY_SEPARATOR . 'index.html';
	file_put_contents($fichier, $html);

	$champs = [
		'files' => new CURLFile($fichier, 'text/html', 'index.html'),
		// A4, marges gérées par le CSS du rapport (@page)
		'paperWidth' => '8.27',
		'paperHeight' => '11.69',
		'marginTop' => '0',
		'marginBottom' => '0',
		'marginLeft' => '0',
		'marginRight' => '0',
		'preferCssPageSize' => 'true',
		'printBackground' => 'true',
	];

	$limite = time() + (int) ($c['reveil_secondes'] ?? 60);
	$codesReveil = [0, 502, 503, 504];
	try {
		do {
			$ch = curl_init(rtrim($c['url'], '/') . '/forms/chromium/convert/html');
			curl_setopt_array($ch, [
				CURLOPT_POST => true,
				CURLOPT_POSTFIELDS => $champs,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_CONNECTTIMEOUT => 20,
				CURLOPT_TIMEOUT => 90,
			]);
			if (!empty($c['utilisateur'])) {
				curl_setopt($ch, CURLOPT_USERPWD, $c['utilisateur'] . ':' . $c['mot_de_passe']);
			}
			$pdf = curl_exec($ch);
			$code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
			$erreur = curl_error($ch);
			curl_close($ch);

			if ($code === 200 && is_string($pdf) && strncmp($pdf, '%PDF', 4) === 0) {
				return $pdf;
			}
			if (!in_array($code, $codesReveil, true)) {
				break; // erreur définitive (400, 401…) : inutile d'insister
			}
			sleep(5);
		} while (time() < $limite);
	} finally {
		@unlink($fichier);
		@rmdir($dossier);
	}

	throw new RuntimeException("Gotenberg indisponible (HTTP $code" . ($erreur ? ", $erreur" : '') . ')');
}
