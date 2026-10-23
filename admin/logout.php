<?php
require __DIR__ . '/../lib/admin.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	verifierCsrf();
	deconnecter();
}
header('Location: login.php');
