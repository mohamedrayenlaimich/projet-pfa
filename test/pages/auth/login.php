<?php
require_once '../../includes/auth.php';
if (isLoggedIn()) redirectToDashboard();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = sanitize($_POST['email'] ?? '');
    $password = $_POST['motDePasse'] ?? '';
    if ($email && $password) {
        $db   = getDB();
        $stmt = $db->prepare("SELECT * FROM utilisateur WHERE email = ? AND statut = 'actif'");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['motDePasse'])) {
            $_SESSION['user_id'] = $user['idUtilisateur'];
            $_SESSION['role']    = $user['typeUtilisateur'];
            $_SESSION['nom']     = $user['nom'];
            $_SESSION['prenom']  = $user['prenom'];
            $_SESSION['email']   = $user['email'];
            if ($user['typeUtilisateur'] === 'admin') {
                $db->prepare("UPDATE admin SET dernierConnexion = NOW() WHERE idAdmin = ?")->execute([$user['idUtilisateur']]);
            }
            redirectToDashboard();
        } else {
            $error = 'Email ou mot de passe incorrect, ou compte suspendu.';
        }
    } else {
        $error = 'Veuillez remplir tous les champs.';
    }
}
$flash = getFlash();
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>MOMENTUM – Connexion</title>
<link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
<div class="auth-page">

  <!-- Panel gauche -->
  <div class="auth-panel">
    <div class="auth-logo">
      <div class="logo-brand">MOMENTUM</div>
      <div class="logo-sub">Performance d'Élite</div>
    </div>

    <h1 class="auth-title">Bon Retour</h1>
    <p class="auth-subtitle">Connectez-vous à votre espace personnel</p>

    <?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] ?> mb-3"><?= htmlspecialchars($flash['message']) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
    <div class="alert alert-danger mb-3">⚠ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" id="login-form">
      <div class="flex flex-col gap-3">
        <div class="form-group">
          <label class="form-label" for="email">Adresse Email</label>
          <input class="form-input" type="email" id="email" name="email"
            placeholder="vous@exemple.com"
            value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
            required autocomplete="email">
        </div>
        <div class="form-group">
          <label class="form-label" for="motDePasse">Mot de passe</label>
          <div style="position:relative">
            <input class="form-input" type="password" id="motDePasse" name="motDePasse"
              placeholder="••••••••" required autocomplete="current-password"
              style="padding-right:2.8rem">
            <button type="button" id="toggle-pwd"
              style="position:absolute;right:.9rem;top:50%;transform:translateY(-50%);color:var(--clr-text-muted);font-size:1rem;background:none;border:none;cursor:pointer">👁</button>
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-full btn-lg" id="login-btn">
          <span>Se connecter</span><span>→</span>
        </button>
      </div>
    </form>

    <div class="auth-divider">ou</div>

    <p class="text-center text-muted">
      Pas encore de compte ?
      <a href="register.php" class="auth-link">Créer un compte</a>
    </p>
  </div>

  <!-- Visuel droit -->
  <div class="auth-visual">
    <div class="auth-visual-bg"></div>
    <!-- Decorative elements -->
    <div style="position:absolute;top:3rem;right:3rem;display:flex;flex-direction:column;gap:1rem;z-index:2;">
      <div style="background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.08);border-radius:var(--radius-lg);padding:1.2rem 1.5rem;min-width:170px;">
        <div style="font-size:.72rem;color:rgba(255,255,255,.4);text-transform:uppercase;letter-spacing:.1em;margin-bottom:.3rem;">Adhérents actifs</div>
        <div style="font-size:2rem;font-weight:900;color:var(--clr-accent);">1 240+</div>
      </div>
      <div style="background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.08);border-radius:var(--radius-lg);padding:1.2rem 1.5rem;min-width:170px;">
        <div style="font-size:.72rem;color:rgba(255,255,255,.4);text-transform:uppercase;letter-spacing:.1em;margin-bottom:.3rem;">Coachs certifiés</div>
        <div style="font-size:2rem;font-weight:900;color:#fff;">48</div>
      </div>
    </div>
    <div class="auth-visual-content">
      <h2>VOTRE<br><span>TRANSFORMATION</span><br>COMMENCE ICI.</h2>
      <p>Programmes personnalisés, suivi quotidien et coachs experts — tout au même endroit.</p>
      <ul class="auth-features">
        <li>Programmes adaptés à votre profil physique</li>
        <li>Suivi de progression en temps réel</li>
        <li>Communication directe avec votre coach</li>
        <li>Recommandations IA basées sur vos données</li>
      </ul>
    </div>
  </div>
</div>

<script>
document.getElementById('toggle-pwd').addEventListener('click', function() {
  const pwd = document.getElementById('motDePasse');
  pwd.type = pwd.type === 'password' ? 'text' : 'password';
  this.textContent = pwd.type === 'password' ? '👁' : '🙈';
});
document.getElementById('login-form').addEventListener('submit', function() {
  const btn = document.getElementById('login-btn');
  btn.innerHTML = '<span style="display:inline-block;animation:spin 1s linear infinite;border:2px solid #000;border-top-color:transparent;border-radius:50%;width:14px;height:14px"></span> Connexion...';
  btn.disabled = true;
});
</script>
</body>
</html>
