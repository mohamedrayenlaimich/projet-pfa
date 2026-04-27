<?php
require_once '../../includes/auth.php';
if (isLoggedIn()) redirectToDashboard();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom      = sanitize($_POST['nom'] ?? '');
    $prenom   = sanitize($_POST['prenom'] ?? '');
    $email    = sanitize($_POST['email'] ?? '');
    $pwd      = $_POST['motDePasse'] ?? '';
    $pwdConf  = $_POST['motDePasseConf'] ?? '';
    $age      = (int)($_POST['age'] ?? 0);
    $poids    = (float)($_POST['poids'] ?? 0);
    $taille   = (float)($_POST['taille'] ?? 0);
    $sexe     = sanitize($_POST['sexe'] ?? 'homme');
    $niveau   = sanitize($_POST['niveauActivite'] ?? 'débutant');
    $objectif = sanitize($_POST['objectif'] ?? '');
    $terms    = isset($_POST['terms']);

    if (!$nom || !$prenom)            $errors[] = "Nom et prénom obligatoires.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Email invalide.";
    if (strlen($pwd) < 6)             $errors[] = "Mot de passe min. 6 caractères.";
    if ($pwd !== $pwdConf)            $errors[] = "Les mots de passe ne correspondent pas.";
    if ($age < 10 || $age > 100)      $errors[] = "Âge invalide.";
    if ($poids < 20 || $poids > 300)  $errors[] = "Poids invalide.";
    if ($taille < 100 || $taille > 250) $errors[] = "Taille invalide.";
    if (!$terms)                      $errors[] = "Vous devez accepter la politique de confidentialité.";

    if (empty($errors)) {
        $db = getDB();
        $chk = $db->prepare("SELECT idUtilisateur FROM utilisateur WHERE email = ?");
        $chk->execute([$email]);
        if ($chk->fetch()) {
            $errors[] = "Cet email est déjà utilisé.";
        } else {
            try {
                $db->beginTransaction();
                $hash = password_hash($pwd, PASSWORD_DEFAULT);
                $s1 = $db->prepare("INSERT INTO utilisateur (nom,prenom,email,motDePasse,typeUtilisateur) VALUES (?,?,?,?,'adherent')");
                $s1->execute([$nom, $prenom, $email, $hash]);
                $id = $db->lastInsertId();
                $s2 = $db->prepare("INSERT INTO sportif (idSportif,age,poids,taille,sexe,niveauActivite,objectif) VALUES (?,?,?,?,?,?,?)");
                $s2->execute([$id, $age, $poids, $taille, $sexe, $niveau, $objectif]);
                $db->commit();
                $_SESSION['user_id'] = $id;
                $_SESSION['role']    = 'adherent';
                $_SESSION['nom']     = $nom;
                $_SESSION['prenom']  = $prenom;
                $_SESSION['email']   = $email;
                flashMessage('success', 'Bienvenue ' . $prenom . ' ! Votre compte a été créé.');
                header('Location: ' . BASE_URL . '/pages/dashboard/adherent.php');
                exit();
            } catch (Exception $e) {
                $db->rollBack();
                $errors[] = "Erreur serveur. Réessayez.";
            }
        }
    }
}
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>MOMENTUM – Inscription</title>
<link rel="stylesheet" href="../../assets/css/style.css">
<style>
.auth-panel{width:520px;min-width:520px;}
</style>
</head>
<body>
<div class="auth-page">
  <div class="auth-panel">
    <div class="auth-logo">
      <div class="logo-brand">MOMENTUM</div>
      <div class="logo-sub">Performance d'Élite</div>
    </div>

    <!-- Wizard header -->
    <div class="wizard-header">
      <div class="wizard-meta">
        <span class="wizard-step-text" id="step-text">ÉTAPE 01 SUR 03</span>
        <span class="wizard-phase" id="step-phase">CRÉATION DE COMPTE</span>
      </div>
      <div class="wizard-bar">
        <div class="wizard-bar-fill" id="wizard-fill" style="width:33%"></div>
      </div>
    </div>

    <?php if (!empty($errors)): ?>
    <div class="alert alert-danger mb-3">
      <?php foreach($errors as $e): ?><div>⚠ <?= htmlspecialchars($e) ?></div><?php endforeach; ?>
    </div>
    <?php endif; ?>

    <form method="POST" id="reg-form">
      <!-- STEP 1 -->
      <div class="step-panel active" id="step1">
        <h2 class="auth-title" style="font-size:1.5rem;">Créer votre compte</h2>
        <p class="auth-subtitle">Tous les membres commencent comme adhérent</p>
        <div class="flex flex-col gap-3">
          <div class="grid-2">
            <div class="form-group">
              <label class="form-label">Prénom</label>
              <input class="form-input" name="prenom" placeholder="Mohamed" value="<?= htmlspecialchars($_POST['prenom']??'') ?>" required>
            </div>
            <div class="form-group">
              <label class="form-label">Nom</label>
              <input class="form-input" name="nom" placeholder="Alami" value="<?= htmlspecialchars($_POST['nom']??'') ?>" required>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Email</label>
            <input class="form-input" type="email" name="email" placeholder="vous@exemple.com" value="<?= htmlspecialchars($_POST['email']??'') ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label">Mot de passe</label>
            <input class="form-input" type="password" name="motDePasse" id="pwd" placeholder="Min. 6 caractères" required>
          </div>
          <div class="form-group">
            <label class="form-label">Confirmer le mot de passe</label>
            <input class="form-input" type="password" name="motDePasseConf" id="pwdConf" placeholder="Répétez le mot de passe" required>
            <span class="form-error" id="pwd-err" style="display:none;">Les mots de passe ne correspondent pas</span>
          </div>
          <button type="button" class="btn btn-primary btn-full btn-lg" onclick="goStep2()">ÉTAPE SUIVANTE →</button>
        </div>
      </div>

      <!-- STEP 2 -->
      <div class="step-panel" id="step2">
        <h2 class="auth-title" style="font-size:1.5rem;">Profil Physique</h2>
        <p class="auth-subtitle">Des mesures précises aident notre IA à concevoir la trajectoire parfaite</p>
        <div class="flex flex-col gap-3">
          <div class="grid-2">
            <div class="form-group">
              <label class="form-label">Âge</label>
              <input class="form-input" type="number" name="age" min="10" max="100" placeholder="25" value="<?= htmlspecialchars($_POST['age']??'') ?>" required>
            </div>
            <div class="form-group">
              <label class="form-label">Poids (KG)</label>
              <input class="form-input" type="number" step="0.1" name="poids" min="20" max="300" placeholder="75" value="<?= htmlspecialchars($_POST['poids']??'') ?>" required>
            </div>
          </div>
          <div class="grid-2">
            <div class="form-group">
              <label class="form-label">Taille (CM)</label>
              <input class="form-input" type="number" step="0.1" name="taille" min="100" max="250" placeholder="175" value="<?= htmlspecialchars($_POST['taille']??'') ?>" required>
            </div>
            <div class="form-group">
              <label class="form-label">Sexe</label>
              <select class="form-select" name="sexe">
                <option value="homme" <?= ($_POST['sexe']??'')=='homme'?'selected':'' ?>>Homme</option>
                <option value="femme" <?= ($_POST['sexe']??'')=='femme'?'selected':'' ?>>Femme</option>
              </select>
            </div>
          </div>

          <div class="form-group">
            <label class="form-label">Sélectionnez Votre Objectif Principal</label>
            <div class="choice-grid">
              <div class="choice-card selected" onclick="selectLevel(this,'débutant')">
                <span class="choice-icon">💪</span>
                <span class="choice-title">Gain Musculaire</span>
                <span class="choice-desc">Hypertrophie & fondation de la force</span>
              </div>
              <div class="choice-card" onclick="selectLevel(this,'intermédiaire')">
                <span class="choice-icon">🔥</span>
                <span class="choice-title">Perte de Poids</span>
                <span class="choice-desc">Oxydation des graisses & pic métabolique</span>
              </div>
              <div class="choice-card" onclick="selectLevel(this,'avancé')">
                <span class="choice-icon">⚡</span>
                <span class="choice-title">Endurance</span>
                <span class="choice-desc">Endurance & longévité athlétique</span>
              </div>
            </div>
            <input type="hidden" name="niveauActivite" id="niveau-input" value="<?= htmlspecialchars($_POST['niveauActivite']??'débutant') ?>">
          </div>

          <!-- IMC Live -->
          <div id="imc-box" style="background:var(--clr-surface-2);border-radius:var(--radius-md);padding:1rem;border:1px solid var(--clr-border);display:none">
            <div style="display:flex;justify-content:space-between;align-items:center">
              <span class="text-muted text-sm" style="text-transform:uppercase;letter-spacing:.06em;font-size:.7rem;">IMC Calculé</span>
              <span id="imc-val" style="font-size:1.4rem;font-weight:900;color:var(--clr-accent)"></span>
            </div>
            <div id="imc-bar-wrap" style="height:4px;background:var(--clr-border);border-radius:99px;margin-top:.6rem;overflow:hidden">
              <div id="imc-bar" style="height:100%;width:0%;border-radius:99px;transition:all .4s ease"></div>
            </div>
            <p id="imc-label" class="text-sm mt-1" style="font-weight:700;font-size:.75rem;"></p>
          </div>

          <div class="flex gap-2">
            <button type="button" class="btn btn-ghost btn-full" onclick="goStep(1)">← PRÉCÉDENT</button>
            <button type="button" class="btn btn-primary btn-full btn-lg" onclick="goStep3()">ÉTAPE SUIVANTE →</button>
          </div>
        </div>
      </div>

      <!-- STEP 3 -->
      <div class="step-panel" id="step3">
        <h2 class="auth-title" style="font-size:1.5rem;">Vos objectifs</h2>
        <p class="auth-subtitle">Nous allons calibrer votre expérience</p>
        <div class="flex flex-col gap-3">
          <div class="form-group">
            <label class="form-label">Objectif principal</label>
            <select class="form-select" name="objectif">
              <option value="Perte de poids">Perte de poids</option>
              <option value="Prise de masse">Prise de masse musculaire</option>
              <option value="Endurance">Améliorer l'endurance</option>
              <option value="Flexibilité">Flexibilité & mobilité</option>
              <option value="Forme générale">Forme générale</option>
            </select>
          </div>
          <div class="form-group" style="display: flex; align-items: flex-start; gap: 0.5rem; margin-top: 1rem; padding: 1rem; background: var(--clr-surface-2); border-radius: var(--radius-sm); border: 1px solid var(--clr-border);">
            <input type="checkbox" name="terms" id="terms" required style="margin-top: 0.25rem; accent-color: var(--clr-primary);">
            <label for="terms" class="text-sm text-muted" style="line-height: 1.4; font-size: 0.85rem; cursor: pointer;">
              J'accepte les <a href="#" class="auth-link">Conditions Générales d'Utilisation</a> et je consens à ce que mes données personnelles soient traitées conformément à la <a href="#" class="auth-link">Politique de Confidentialité</a>.
            </label>
          </div>
          <div class="flex gap-2 mt-2">
            <button type="button" class="btn btn-ghost btn-full" onclick="goStep(2)">← PRÉCÉDENT</button>
            <button type="submit" class="btn btn-primary btn-full btn-lg" id="submit-btn">CRÉER MON COMPTE 🚀</button>
          </div>
        </div>
      </div>
    </form>

    <p class="text-center text-muted mt-3" style="font-size:.83rem;">
      Déjà inscrit ? <a href="login.php" class="auth-link">Se connecter</a>
    </p>
  </div>

  <!-- Visuel droit -->
  <div class="auth-visual">
    <div class="auth-visual-bg"></div>
    <div style="position:absolute;top:3rem;right:2rem;display:flex;flex-direction:column;gap:.8rem;z-index:2;width:200px;">
      <div style="background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.08);border-radius:var(--radius-md);padding:1rem;">
        <div style="font-size:.65rem;color:rgba(255,255,255,.4);text-transform:uppercase;letter-spacing:.1em;margin-bottom:.3rem;">PRÉCISION</div>
        <div style="font-size:.82rem;color:rgba(255,255,255,.7);line-height:1.5;">Chaque métrique est analysée pour optimiser votre potentiel.</div>
      </div>
      <div style="background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.08);border-radius:var(--radius-md);padding:1rem;">
        <div style="font-size:.65rem;color:rgba(255,255,255,.4);text-transform:uppercase;letter-spacing:.1em;margin-bottom:.3rem;">ADAPTABILITÉ</div>
        <div style="font-size:.82rem;color:rgba(255,255,255,.7);line-height:1.5;">Des plans qui évoluent avec votre force.</div>
      </div>
      <div style="background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.08);border-radius:var(--radius-md);padding:1rem;">
        <div style="font-size:.65rem;color:rgba(255,255,255,.4);text-transform:uppercase;letter-spacing:.1em;margin-bottom:.3rem;">RÉSULTATS</div>
        <div style="font-size:.82rem;color:rgba(255,255,255,.7);line-height:1.5;">Guidé par les données, atteint par vos efforts.</div>
      </div>
    </div>
    <div class="auth-visual-content">
      <p style="font-size:.82rem;color:rgba(255,255,255,.4);font-style:italic;margin-bottom:2rem;">"L'élan se construit par la constance. Commencez le vôtre aujourd'hui."</p>
      <h2 style="font-size:2.5rem;">REJOIGNEZ LA<br><span>COMMUNAUTÉ</span><br>MOMENTUM.</h2>
      <p>Plus de 1 200 adhérents font confiance à notre plateforme pour atteindre leurs objectifs fitness.</p>
    </div>
  </div>
</div>

<script>
let currentStep = 1;
const stepMeta = {
  1: {text:'ÉTAPE 01 SUR 03', phase:'CRÉATION DE COMPTE', fill:'33%'},
  2: {text:'ÉTAPE 02 SUR 03', phase:'PROFIL PHYSIQUE', fill:'66%'},
  3: {text:'ÉTAPE 03 SUR 03', phase:'VOS OBJECTIFS', fill:'100%'},
};
function goStep(n) {
  document.getElementById('step'+currentStep).classList.remove('active');
  currentStep = n;
  document.getElementById('step'+n).classList.add('active');
  const m = stepMeta[n];
  document.getElementById('step-text').textContent = m.text;
  document.getElementById('step-phase').textContent = m.phase;
  document.getElementById('wizard-fill').style.width = m.fill;
  window.scrollTo(0,0);
}
function goStep2() {
  const pwd = document.getElementById('pwd').value;
  const conf = document.getElementById('pwdConf').value;
  if (pwd !== conf) { document.getElementById('pwd-err').style.display='block'; return; }
  document.getElementById('pwd-err').style.display='none';
  goStep(2);
}
function goStep3() {
  const p = parseFloat(document.querySelector('[name=poids]').value);
  const t = parseFloat(document.querySelector('[name=taille]').value);
  if (!isNaN(p) && !isNaN(t) && t > 0) updateIMC(p, t);
  goStep(3);
}
function updateIMC(p, t) {
  const imc = p / ((t/100)*(t/100));
  document.getElementById('imc-val').textContent = imc.toFixed(1);
  document.getElementById('imc-box').style.display = 'block';
  let color, label, pct;
  if (imc < 18.5) { color='#0099ff'; label='Sous-poids'; pct=20; }
  else if (imc < 25) { color='#00cc66'; label='Poids normal ✓'; pct=45; }
  else if (imc < 30) { color='#ffaa00'; label='Surpoids'; pct=65; }
  else { color='#ff4444'; label='Obésité'; pct=85; }
  document.getElementById('imc-bar').style.background = color;
  document.getElementById('imc-bar').style.width = pct + '%';
  document.getElementById('imc-label').textContent = label;
  document.getElementById('imc-label').style.color = color;
}
['poids','taille'].forEach(n => {
  document.querySelector('[name='+n+']').addEventListener('input', function() {
    const p = parseFloat(document.querySelector('[name=poids]').value);
    const t = parseFloat(document.querySelector('[name=taille]').value);
    if (!isNaN(p) && !isNaN(t) && t > 0) updateIMC(p, t);
  });
});
function selectLevel(el, val) {
  document.querySelectorAll('.choice-card').forEach(c => c.classList.remove('selected'));
  el.classList.add('selected');
  document.getElementById('niveau-input').value = val;
}
document.getElementById('reg-form').addEventListener('submit', function() {
  const btn = document.getElementById('submit-btn');
  btn.disabled = true;
  btn.textContent = 'Création en cours...';
});
</script>
</body>
</html>
