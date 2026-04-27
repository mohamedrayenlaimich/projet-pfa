<?php
require_once '../../includes/auth.php';
requireRole('adherent');
$user = getCurrentUser();
$db   = getDB();
$uid  = $_SESSION['user_id'];

// Demande existante
$existing = $db->prepare("SELECT * FROM demande_coach WHERE idUtilisateur=? ORDER BY dateEnvoi DESC LIMIT 1");
$existing->execute([$uid]);
$existing = $existing->fetch();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (!$existing || $existing['statut']==='refuse')) {
    $typeRole   = sanitize($_POST['typeRole'] ?? 'coach');
    $specialite = sanitize($_POST['specialite'] ?? '');
    $experience = (int)($_POST['experience'] ?? 0);
    $motivation = sanitize($_POST['motivation'] ?? '');
    $cvPath     = null;

    if (!$specialite)        $errors[] = "Spécialité obligatoire.";
    if ($experience < 0)     $errors[] = "Expérience invalide.";

    // Upload CV
    if (isset($_FILES['cv']) && $_FILES['cv']['error'] === 0) {
        $allowed = ['application/pdf','application/msword','application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        if (!in_array($_FILES['cv']['type'], $allowed)) {
            $errors[] = "Format CV invalide (PDF ou Word uniquement).";
        } elseif ($_FILES['cv']['size'] > 5*1024*1024) {
            $errors[] = "CV trop volumineux (max 5 Mo).";
        } else {
            $ext     = pathinfo($_FILES['cv']['name'], PATHINFO_EXTENSION);
            $cvPath  = 'cv_' . $uid . '_' . time() . '.' . $ext;
            if (!move_uploaded_file($_FILES['cv']['tmp_name'], UPLOAD_DIR . $cvPath)) {
                $errors[] = "Erreur lors de l'upload du CV.";
                $cvPath = null;
            }
        }
    }

    if (empty($errors)) {
        $db->prepare("INSERT INTO demande_coach (idUtilisateur,typeRole,specialite,experience,motivation,cvPath) VALUES (?,?,?,?,?,?)")
           ->execute([$uid, $typeRole, $specialite, $experience, $motivation, $cvPath]);
        flashMessage('success', 'Candidature soumise. Notre équipe examinera votre profil sous peu.');
        header('Location: ../../pages/dashboard/adherent.php'); exit();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>MOMENTUM – Candidature Coach</title>
<link rel="stylesheet" href="../../assets/css/style.css">
<style>
.upload-zone{border:2px dashed var(--clr-border);border-radius:var(--radius-lg);padding:2.5rem;text-align:center;cursor:pointer;transition:var(--transition);background:var(--clr-surface-2);}
.upload-zone:hover,.upload-zone.drag{border-color:var(--clr-accent);background:rgba(200,255,0,.05);}
.upload-zone input{display:none;}
.choice-grid { display:grid; grid-template-columns:1fr 1fr; gap:.8rem; margin:.5rem 0; }
</style>
</head>
<body>
<div class="app-layout">
<aside class="sidebar">
  <div class="sidebar-logo">
    <div class="logo-brand">MOMENTUM</div>
    <div class="logo-sub">Performance d'Élite</div>
  </div>
  <nav class="sidebar-nav">
    <span class="nav-section-label">Mon Entraînement</span>
    <a href="../dashboard/adherent.php" class="nav-item"><span class="nav-icon">📊</span> Tableau de bord</a>
    <span class="nav-section-label">Évolution</span>
    <a href="coach_request.php" class="nav-item active"><span class="nav-icon">🎯</span> Devenir Coach</a>
    <a href="logout.php" class="nav-item" style="margin-top:auto;color:var(--clr-danger)"><span class="nav-icon">🚪</span> Déconnexion</a>
  </nav>
  <div class="sidebar-footer">
    <div class="user-info">
      <div class="user-avatar"><?= strtoupper(mb_substr($user['prenom'],0,1)) ?></div>
      <div>
        <div class="user-name"><?= htmlspecialchars($user['prenom'].' '.$user['nom']) ?></div>
        <div class="user-role">ATHLÈTE</div>
      </div>
    </div>
  </div>
</aside>

<main class="main-content">
  <div class="topbar">
    <div class="topbar-title" style="font-weight:900;text-transform:uppercase;">🎯 Candidature Coach / Nutritionniste</div>
  </div>

  <div class="page-content animate-fade" style="max-width:700px">
    <?php if(!empty($errors)):?>
    <div class="alert alert-danger mb-3">
      <?php foreach($errors as $e):?><div>⚠️ <?= htmlspecialchars($e) ?></div><?php endforeach;?>
    </div>
    <?php endif;?>

    <?php if($existing && $existing['statut']==='en_attente'):?>
    <div class="card" style="text-align:center;padding:3rem">
      <div style="font-size:3rem;margin-bottom:1rem;color:var(--clr-warning);">⏳</div>
      <h2 style="font-weight:900;text-transform:uppercase;">Candidature En Cours d'Examen</h2>
      <p class="text-muted mt-2">Votre candidature a été soumise le <?= date('d M Y', strtotime($existing['dateEnvoi'])) ?>.<br>L'équipe administrative vous contactera sous peu.</p>
      <div class="card mt-4" style="text-align:left;max-width:400px;margin:1.5rem auto 0;background:var(--clr-surface-2);">
        <div class="flex justify-between text-sm mb-2"><span class="text-muted" style="text-transform:uppercase;letter-spacing:.05em;">Rôle</span><span class="badge badge-primary"><?= strtoupper($existing['typeRole']) ?></span></div>
        <div class="flex justify-between text-sm mb-2"><span class="text-muted" style="text-transform:uppercase;letter-spacing:.05em;">Spécialité</span><strong><?= htmlspecialchars($existing['specialite']) ?></strong></div>
        <div class="flex justify-between text-sm"><span class="text-muted" style="text-transform:uppercase;letter-spacing:.05em;">Expérience</span><strong><?= $existing['experience'] ?> ANS</strong></div>
      </div>
      <a href="../dashboard/adherent.php" class="btn btn-ghost mt-4">← Retour au Tableau de bord</a>
    </div>

    <?php elseif($existing && $existing['statut']==='approuve'):?>
    <div class="card" style="text-align:center;padding:3rem">
      <div style="font-size:3rem;margin-bottom:1rem">🎉</div>
      <h2 style="font-weight:900;text-transform:uppercase;color:var(--clr-accent);">Félicitations !</h2>
      <p class="text-muted mt-2">Votre rôle a été approuvé par l'administration. Veuillez vous reconnecter pour accéder à votre nouvel espace de travail.</p>
      <a href="logout.php" class="btn btn-primary mt-4">Se Reconnecter Maintenant</a>
    </div>

    <?php else:?>
    <?php if($existing && $existing['statut']==='refuse'):?>
    <div class="alert alert-danger mb-3">❌ Votre candidature précédente a été refusée. Vous pouvez en soumettre une nouvelle.
      <?php if($existing['commentaireAdmin']):?><br><strong>Raison :</strong> <?= htmlspecialchars($existing['commentaireAdmin']) ?><?php endif;?>
    </div>
    <?php endif;?>

    <div class="card mb-4" style="background:linear-gradient(135deg,rgba(200,255,0,.1),rgba(200,255,0,.02));border:1px solid rgba(200,255,0,.2)">
      <h3 style="margin-bottom:.5rem;font-weight:900;text-transform:uppercase;letter-spacing:.05em;color:var(--clr-accent);">ℹ️ Processus de Candidature</h3>
      <ol style="color:var(--clr-text);font-size:.85rem;padding-left:1.2rem;line-height:2;font-weight:600;">
        <li>Complétez ce formulaire et joignez votre CV</li>
        <li>L'équipe administrative examine vos qualifications</li>
        <li>Après approbation, votre niveau d'accès est mis à jour</li>
        <li>Reconnectez-vous pour accéder à l'espace Coach</li>
      </ol>
    </div>

    <form method="POST" enctype="multipart/form-data" class="card">
      <h3 style="margin-bottom:1.5rem;font-weight:900;text-transform:uppercase;">📝 Formulaire de Candidature</h3>
      <div class="flex flex-col gap-4">
        <div class="form-group">
          <label class="form-label">Rôle Souhaité</label>
          <div class="choice-grid">
            <div class="choice-card selected" id="cc-coach" onclick="selectRole(this,'coach')">
              <span class="choice-icon">🏋️</span>
              <span class="choice-title">Coach d'Élite</span>
              <span class="choice-desc">Programmes & Suivi</span>
            </div>
            <div class="choice-card" id="cc-nutri" onclick="selectRole(this,'nutritionniste')">
              <span class="choice-icon">🥗</span>
              <span class="choice-title">Nutritionniste</span>
              <span class="choice-desc">Plans Alimentaires</span>
            </div>
          </div>
          <input type="hidden" name="typeRole" id="typeRole-input" value="coach">
        </div>

        <div class="form-group">
          <label class="form-label">Spécialité Principale</label>
          <input class="form-input" name="specialite" placeholder="Ex. Musculation, Yoga, Nutrition Sportive..." value="<?= htmlspecialchars($_POST['specialite']??'') ?>" required>
        </div>

        <div class="form-group">
          <label class="form-label">Années d'Expérience Professionnelle</label>
          <input class="form-input" type="number" name="experience" min="0" max="50" placeholder="5" value="<?= htmlspecialchars($_POST['experience']??'') ?>" required>
        </div>

        <div class="form-group">
          <label class="form-label">Lettre de Motivation</label>
          <textarea class="form-input" name="motivation" rows="5" placeholder="Décrivez votre parcours, vos certifications et pourquoi vous souhaitez rejoindre MOMENTUM..."><?= htmlspecialchars($_POST['motivation']??'') ?></textarea>
        </div>

        <div class="form-group">
          <label class="form-label">CV (PDF ou Word, max 5 Mo)</label>
          <div class="upload-zone" id="upload-zone" onclick="document.getElementById('cv-input').click()">
            <input type="file" name="cv" id="cv-input" accept=".pdf,.doc,.docx">
            <div id="upload-placeholder">
              <div style="font-size:2rem;margin-bottom:.5rem;color:var(--clr-text-muted);">📄</div>
              <div style="font-weight:700;margin-bottom:.3rem;text-transform:uppercase;letter-spacing:.05em;">Glissez & Déposez le CV</div>
              <div class="text-muted text-sm">ou cliquez pour parcourir les fichiers</div>
            </div>
            <div id="upload-chosen" style="display:none">
              <div style="font-size:2rem;margin-bottom:.5rem;color:var(--clr-accent);">✅</div>
              <div id="upload-name" style="font-weight:700;color:var(--clr-accent);"></div>
            </div>
          </div>
        </div>

        <div class="flex gap-2 mt-2 pt-3" style="border-top:1px solid var(--clr-border);">
          <a href="../dashboard/adherent.php" class="btn btn-ghost btn-full">← Annuler</a>
          <button type="submit" class="btn btn-primary btn-full btn-lg" id="submit-req">Soumettre la Candidature 🚀</button>
        </div>
      </div>
    </form>
    <?php endif;?>
  </div>
</main>
</div>

<script>
function selectRole(el, val) {
  document.querySelectorAll('.choice-card').forEach(c => c.classList.remove('selected'));
  el.classList.add('selected');
  document.getElementById('typeRole-input').value = val;
}
const fileInput = document.getElementById('cv-input');
const zone = document.getElementById('upload-zone');
if (fileInput) {
  fileInput.addEventListener('change', function() {
    if (this.files[0]) showFile(this.files[0].name);
  });
  zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('drag'); });
  zone.addEventListener('dragleave', () => zone.classList.remove('drag'));
  zone.addEventListener('drop', e => {
    e.preventDefault(); zone.classList.remove('drag');
    if (e.dataTransfer.files[0]) {
      fileInput.files = e.dataTransfer.files;
      showFile(e.dataTransfer.files[0].name);
    }
  });
}
function showFile(name) {
  document.getElementById('upload-placeholder').style.display = 'none';
  document.getElementById('upload-chosen').style.display = 'block';
  document.getElementById('upload-name').textContent = name;
}
const form = document.querySelector('form');
if (form) form.addEventListener('submit', function() {
  const btn = document.getElementById('submit-req');
  if (btn) { btn.disabled = true; btn.textContent = 'Soumission en cours...'; }
});
</script>
</body>
</html>
