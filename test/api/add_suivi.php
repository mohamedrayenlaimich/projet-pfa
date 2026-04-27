<?php
require_once '../includes/auth.php';
requireRole('adherent');
$db  = getDB();
$uid = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $poids    = (float)($_POST['poidsActuel'] ?? 0);
    $perf     = sanitize($_POST['performance'] ?? '');
    $objectif = (int)($_POST['objectifAtteint'] ?? 0);

    if ($poids >= 20 && $poids <= 300) {
        $db->prepare("INSERT INTO suivi (idSportif, poidsActuel, performance, objectifAtteint) VALUES (?,?,?,?)")
           ->execute([$uid, $poids, $perf, $objectif]);
        flashMessage('success', 'Suivi ajouté avec succès !');
    } else {
        flashMessage('danger', 'Poids invalide.');
    }
}
header('Location: ' . BASE_URL . '/pages/dashboard/adherent.php');
exit();
