<?php
require_once '../includes/auth.php';
requireLogin();

$db  = getDB();
$uid = (int)$_SESSION['user_id'];

$errors  = [];
$success = false;

/* ── helpers ─────────────────────────────────────── */
function redirect_back(string $msg, string $type = 'success'): void {
    flashMessage($type, $msg);
    $role = getUserRole();
    switch ($role) {
        case 'admin':     header('Location: ' . BASE_URL . '/pages/admin/dashboard.php#profile'); break;
        case 'adherent':  header('Location: ' . BASE_URL . '/pages/dashboard/adherent.php#profile'); break;
        default:          header('Location: ' . BASE_URL . '/pages/dashboard/coach.php#profile');
    }
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_back('Méthode non autorisée.', 'danger');
}

$action = $_POST['action'] ?? '';

/* ══════════════════════════════════════════════════
   ACTION 1 : update general info
══════════════════════════════════════════════════ */
if ($action === 'update_info') {
    $nom    = sanitize($_POST['nom']    ?? '');
    $prenom = sanitize($_POST['prenom'] ?? '');
    $email  = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);

    if (!$nom || !$prenom || !$email) {
        redirect_back('Tous les champs sont requis.', 'danger');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        redirect_back('Email invalide.', 'danger');
    }

    // Check email not taken by another user
    $chk = $db->prepare("SELECT idUtilisateur FROM utilisateur WHERE email = ? AND idUtilisateur != ?");
    $chk->execute([$email, $uid]);
    if ($chk->fetch()) {
        redirect_back('Cet email est déjà utilisé.', 'danger');
    }

    $db->prepare("UPDATE utilisateur SET nom=?, prenom=?, email=? WHERE idUtilisateur=?")
       ->execute([$nom, $prenom, $email, $uid]);

    // Update session
    $_SESSION['nom']    = $nom;
    $_SESSION['prenom'] = $prenom;
    $_SESSION['email']  = $email;

    redirect_back('Informations mises à jour avec succès !');
}

/* ══════════════════════════════════════════════════
   ACTION 2 : change password
══════════════════════════════════════════════════ */
if ($action === 'change_password') {
    $current = $_POST['currentPassword'] ?? '';
    $new     = $_POST['newPassword']     ?? '';
    $confirm = $_POST['confirmPassword'] ?? '';

    if (!$current || !$new || !$confirm) {
        redirect_back('Tous les champs mot de passe sont requis.', 'danger');
    }
    if ($new !== $confirm) {
        redirect_back('Les mots de passe ne correspondent pas.', 'danger');
    }
    if (strlen($new) < 8) {
        redirect_back('Le mot de passe doit contenir au moins 8 caractères.', 'danger');
    }

    // Verify current password
    $row = $db->prepare("SELECT motDePasse FROM utilisateur WHERE idUtilisateur = ?");
    $row->execute([$uid]);
    $row = $row->fetch();
    if (!$row || !password_verify($current, $row['motDePasse'])) {
        redirect_back('Mot de passe actuel incorrect.', 'danger');
    }

    $hash = password_hash($new, PASSWORD_DEFAULT);
    $db->prepare("UPDATE utilisateur SET motDePasse=? WHERE idUtilisateur=?")->execute([$hash, $uid]);

    redirect_back('Mot de passe modifié avec succès !');
}

/* ══════════════════════════════════════════════════
   ACTION 3 : upload avatar
══════════════════════════════════════════════════ */
if ($action === 'upload_avatar') {
    if (empty($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
        redirect_back('Erreur lors du téléchargement de l\'image.', 'danger');
    }

    $file     = $_FILES['avatar'];
    $allowed  = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    $maxSize  = 3 * 1024 * 1024; // 3 MB

    // Validate mime type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mime, $allowed)) {
        redirect_back('Format non autorisé. Utilisez JPG, PNG, WEBP ou GIF.', 'danger');
    }
    if ($file['size'] > $maxSize) {
        redirect_back('L\'image est trop lourde (max 3 Mo).', 'danger');
    }

    // Delete old avatar
    $old = $db->prepare("SELECT photo FROM utilisateur WHERE idUtilisateur=?");
    $old->execute([$uid]);
    $oldPhoto = $old->fetchColumn();
    if ($oldPhoto) {
        $oldPath = __DIR__ . '/../assets/uploads/avatars/' . $oldPhoto;
        if (file_exists($oldPath)) @unlink($oldPath);
    }

    // Save new avatar
    $ext      = pathinfo($file['name'], PATHINFO_EXTENSION) ?: 'jpg';
    $filename = 'avatar_' . $uid . '_' . time() . '.' . $ext;
    $dest     = __DIR__ . '/../assets/uploads/avatars/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        redirect_back('Impossible de sauvegarder l\'image.', 'danger');
    }

    $db->prepare("UPDATE utilisateur SET photo=? WHERE idUtilisateur=?")->execute([$filename, $uid]);

    redirect_back('Photo de profil mise à jour !');
}

/* ══════════════════════════════════════════════════
   ACTION 4 : update sportif profile (adherent only)
══════════════════════════════════════════════════ */
if ($action === 'update_sportif') {
    requireRole('adherent');

    $age     = (int)($_POST['age']   ?? 0);
    $poids   = (float)($_POST['poids']  ?? 0);
    $taille  = (float)($_POST['taille'] ?? 0);
    $sexe    = in_array($_POST['sexe'] ?? '', ['homme','femme']) ? $_POST['sexe'] : 'homme';
    $niveau  = in_array($_POST['niveauActivite'] ?? '', ['débutant','intermédiaire','avancé'])
               ? $_POST['niveauActivite'] : 'débutant';
    $objectif = sanitize($_POST['objectif'] ?? '');

    if ($age < 10 || $poids < 20 || $taille < 50) {
        redirect_back('Données physiques invalides.', 'danger');
    }

    // Upsert sportif row
    $exists = $db->prepare("SELECT idSportif FROM sportif WHERE idSportif=?");
    $exists->execute([$uid]);

    if ($exists->fetch()) {
        $db->prepare("UPDATE sportif SET age=?,poids=?,taille=?,sexe=?,niveauActivite=?,objectif=? WHERE idSportif=?")
           ->execute([$age, $poids, $taille, $sexe, $niveau, $objectif, $uid]);
    } else {
        $db->prepare("INSERT INTO sportif (idSportif,age,poids,taille,sexe,niveauActivite,objectif) VALUES (?,?,?,?,?,?,?)")
           ->execute([$uid, $age, $poids, $taille, $sexe, $niveau, $objectif]);
    }

    redirect_back('Profil physique mis à jour !');
}

redirect_back('Action non reconnue.', 'danger');
