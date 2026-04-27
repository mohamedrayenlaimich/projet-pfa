<?php
require_once '../../includes/auth.php';
requireRole('admin');
$user = getCurrentUser();
$db   = getDB();

$totalU  = $db->query("SELECT COUNT(*) FROM utilisateur")->fetchColumn();
$totalAd = $db->query("SELECT COUNT(*) FROM utilisateur WHERE typeUtilisateur='adherent'")->fetchColumn();
$totalCo = $db->query("SELECT COUNT(*) FROM utilisateur WHERE typeUtilisateur IN ('coach','nutritionniste')")->fetchColumn();
$pending = $db->query("SELECT COUNT(*) FROM demande_coach WHERE statut='en_attente'")->fetchColumn();
$demandes = $db->query("SELECT d.*,u.nom,u.prenom,u.email FROM demande_coach d JOIN utilisateur u ON d.idUtilisateur=u.idUtilisateur WHERE d.statut='en_attente' ORDER BY d.dateEnvoi ASC")->fetchAll();
$lastUsers = $db->query("SELECT * FROM utilisateur ORDER BY dateInscription DESC LIMIT 10")->fetchAll();
$flash = getFlash();

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'approve_demande') {
        $did=$_POST['idDemande']; $uid2=$_POST['idUtilisateur'];
        $role=sanitize($_POST['typeRole']); $spec=sanitize($_POST['specialite']); $exp=(int)$_POST['experience'];
        $db->beginTransaction();
        $db->prepare("UPDATE utilisateur SET typeUtilisateur=? WHERE idUtilisateur=?")->execute([$role,$uid2]);
        $db->prepare("INSERT INTO coach (idCoach,specialite,experience) VALUES (?,?,?) ON DUPLICATE KEY UPDATE specialite=VALUES(specialite),experience=VALUES(experience)")->execute([$uid2,$spec,$exp]);
        $db->prepare("UPDATE demande_coach SET statut='approuve',dateTraitement=NOW() WHERE idDemande=?")->execute([$did]);
        $db->commit();
        flashMessage('success','Demande approuvée. Rôle '.$role.' attribué.');
        header('Location: dashboard.php'); exit();
    }
    if ($action === 'refuse_demande') {
        $did=$_POST['idDemande']; $comm=sanitize($_POST['commentaireAdmin']);
        $db->prepare("UPDATE demande_coach SET statut='refuse',dateTraitement=NOW(),commentaireAdmin=? WHERE idDemande=?")->execute([$comm,$did]);
        flashMessage('warning','Demande refusée.');
        header('Location: dashboard.php'); exit();
    }
    if ($action === 'suspend_user') {
        $db->prepare("UPDATE utilisateur SET statut='suspendu' WHERE idUtilisateur=?")->execute([$_POST['idUtilisateur']]);
        flashMessage('warning','Utilisateur suspendu.'); header('Location: dashboard.php'); exit();
    }
    if ($action === 'activate_user') {
        $db->prepare("UPDATE utilisateur SET statut='actif' WHERE idUtilisateur=?")->execute([$_POST['idUtilisateur']]);
        flashMessage('success','Utilisateur activé.'); header('Location: dashboard.php'); exit();
    }
}

$avatarUrl = $user['photo']
    ? BASE_URL.'/assets/uploads/avatars/'.htmlspecialchars($user['photo'])
    : null;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>MOMENTUM – Centre de Contrôle Admin</title>
<link rel="stylesheet" href="../../assets/css/style.css">
<style>
.profile-avatar-wrap{position:relative;display:inline-block;}
.profile-avatar-wrap img,.profile-avatar-big{width:90px;height:90px;border-radius:50%;object-fit:cover;border:3px solid var(--clr-danger);background:var(--clr-surface-3);display:flex;align-items:center;justify-content:center;font-size:2rem;font-weight:900;color:var(--clr-danger);}
.avatar-edit-btn{position:absolute;bottom:0;right:0;background:var(--clr-danger);color:#fff;border-radius:50%;width:26px;height:26px;display:flex;align-items:center;justify-content:center;font-size:.85rem;border:2px solid var(--clr-surface);cursor:pointer;transition:var(--transition);}
.avatar-edit-btn:hover{filter:brightness(1.2);}
.dashboard-hero {
  background: linear-gradient(135deg, var(--clr-surface) 0%, var(--clr-bg) 100%);
  border: 1px solid var(--clr-border);
  border-radius: var(--radius-lg);
  padding: 2rem;
  margin-bottom: 2rem;
  display: flex;
  justify-content: space-between;
  align-items: center;
}
.hero-greeting { font-size: 1.8rem; font-weight: 900; margin-bottom: 0.5rem; letter-spacing: -0.02em; }
.hero-greeting span { 
  background: linear-gradient(135deg, var(--clr-danger) 0%, #ffffff 100%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  display: inline-block;
}
.glow-text { text-shadow: 0 0 15px rgba(255,68,68,0.4); }

/* --- AURA THEME FOR ADMIN --- */
body {
  background: #020202; /* Deep space black */
  position: relative;
}
body::before {
  content: '';
  position: fixed;
  inset: -50%;
  width: 200%;
  height: 200%;
  background: 
    radial-gradient(circle at 50% 50%, rgba(255,68,68,0.08) 0%, transparent 40%),
    radial-gradient(circle at 80% 20%, rgba(255,68,68,0.05) 0%, transparent 40%);
  animation: aura-spin 30s linear infinite;
  z-index: -1;
  pointer-events: none;
}
@keyframes aura-spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}

.admin-sidebar {
  background: rgba(10,0,0,0.6) !important;
  border-right: 1px solid rgba(255,68,68,0.15) !important;
  box-shadow: 5px 0 30px rgba(255,0,0,0.05);
}
.admin-topbar {
  background: rgba(10,0,0,0.4) !important;
  border-bottom: 1px solid rgba(255,68,68,0.15) !important;
  box-shadow: 0 5px 30px rgba(255,0,0,0.05);
}
.stat-card-aura {
  background: rgba(20, 10, 10, 0.6);
  backdrop-filter: blur(20px);
  -webkit-backdrop-filter: blur(20px);
  border: 1px solid rgba(255, 68, 68, 0.2);
  border-radius: var(--radius-lg);
  padding: 1.5rem; display: flex; align-items: center; gap: 1.2rem;
  transition: all 0.3s ease;
  position: relative;
  overflow: hidden;
}
.stat-card-aura::before {
  content: ''; position: absolute; top: 0; left: -100%; width: 50%; height: 100%;
  background: linear-gradient(90deg, transparent, rgba(255,68,68,0.1), transparent);
  transform: skewX(-25deg);
  transition: 0.5s;
}
.stat-card-aura:hover::before { left: 200%; }
.stat-card-aura:hover {
  transform: translateY(-5px);
  box-shadow: 0 10px 30px rgba(255,68,68,0.15), inset 0 0 15px rgba(255,68,68,0.05);
  border-color: rgba(255,68,68,0.5);
}
.stat-card-aura .stat-num { font-size: 2rem; font-weight: 900; color: #fff; text-shadow: 0 0 10px rgba(255,255,255,0.3); }

.aura-table {
  background: rgba(20, 10, 10, 0.6) !important;
  border: 1px solid rgba(255,68,68,0.15) !important;
  box-shadow: 0 10px 40px rgba(0,0,0,0.5);
}
.aura-table th { background: rgba(255,68,68,0.05) !important; color: #fff !important; }
.aura-table tr { border-bottom: 1px solid rgba(255,255,255,0.05) !important; }
.aura-table tr:hover { background: rgba(255,68,68,0.02) !important; }

.btn-danger-aura {
  background: linear-gradient(135deg, var(--clr-danger), #ff1111);
  color: #fff; border: none; box-shadow: 0 4px 15px rgba(255,68,68,0.3);
}
.btn-danger-aura:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 20px rgba(255,68,68,0.5), 0 0 15px rgba(255,68,68,0.4);
}
</style>
</head>
<body>
<div class="app-layout">

<aside class="sidebar admin-sidebar">
  <div class="sidebar-logo">
    <div class="logo-brand">MOMENTUM</div>
    <div class="logo-sub">Performance d'Élite</div>
  </div>
  <nav class="sidebar-nav">
    <span class="nav-section-label">Centre de Commandement</span>
    <a href="dashboard.php" class="nav-item active"><span class="nav-icon">🛡️</span> Tableau de bord</a>
    <a href="dashboard.php#demandes" class="nav-item">
      <span class="nav-icon">📨</span> Candidatures
      <?php if($pending>0):?><span class="nav-badge"><?= $pending ?></span><?php endif;?>
    </a>
    <a href="dashboard.php#users" class="nav-item"><span class="nav-icon">👥</span> Liste des Utilisateurs</a>
    <a href="../auth/logout.php" class="nav-item" style="margin-top:auto;color:var(--clr-danger)"><span class="nav-icon">🚪</span> Déconnexion</a>
  </nav>
  <div class="sidebar-footer">
    <div class="user-info" style="cursor:pointer" onclick="openProfileModal()" title="Modifier mon profil">
      <?php if($avatarUrl):?>
      <img src="<?= $avatarUrl ?>" alt="avatar" style="width:34px;height:34px;border-radius:50%;object-fit:cover;border:2px solid var(--clr-danger);">
      <?php else:?>
      <div class="user-avatar" style="background:var(--clr-danger);color:#fff;">ADM</div>
      <?php endif;?>
      <div>
        <div class="user-name"><?= htmlspecialchars($user['prenom'].' '.$user['nom']) ?></div>
        <div class="user-role" style="color:var(--clr-danger);">ADMINISTRATEUR SYSTÈME</div>
      </div>
    </div>
  </div>
</aside>

<main class="main-content">
  <div class="topbar admin-topbar">
    <div class="topbar-search">
      <span class="topbar-search-icon">🔍</span>
      <input type="text" placeholder="Rechercher dans le système...">
    </div>
    <div class="topbar-actions">
      <?php if($pending>0):?>
      <span class="badge badge-warning" style="margin-right:.5rem;">⚠️ <?= $pending ?> Candidatures en attente</span>
      <?php endif;?>
      <div class="topbar-icon-btn">🔔</div>
      <div class="topbar-icon-btn">⚡</div>
      <div class="topbar-user" onclick="openProfileModal()">
        <div>
          <div class="topbar-user-name">ADMIN</div>
          <div class="topbar-user-role" style="color:var(--clr-danger);">ACCÈS ROOT</div>
        </div>
        <div class="user-avatar" style="width:28px;height:28px;font-size:.6rem;background:var(--clr-danger);color:#fff;">ADM</div>
      </div>
    </div>
  </div>

  <div class="page-content animate-fade">
    <?php if($flash):?><div class="alert alert-<?= $flash['type'] ?> mb-3"><?= htmlspecialchars($flash['message']) ?></div><?php endif;?>

    <div class="dashboard-hero" style="border-color: rgba(255,68,68,0.3); box-shadow: 0 10px 40px rgba(255,68,68,0.1), inset 0 0 30px rgba(255,68,68,0.05); background: linear-gradient(135deg, rgba(30,10,10,0.8) 0%, rgba(10,0,0,0.9) 100%);">
      <div>
        <div class="hero-greeting">État du Système : <span>OPTIMAL</span></div>
        <p class="text-muted text-sm" style="max-width:400px;line-height:1.6; color: rgba(255,255,255,0.7);">
          Tous les serveurs sont opérationnels. Vous avez <?= $pending ?> candidatures coach en attente à examiner aujourd'hui.
        </p>
      </div>
      <div style="text-align:right;">
        <div class="glow-text" style="font-size:4.5rem;color:var(--clr-danger);font-weight:900;line-height:1; position: relative; animation: pulse 2s infinite;">🛡️</div>
      </div>
    </div>

    <!-- Stats -->
    <div class="grid-4 mb-4">
      <div class="stat-card-aura">
        <div class="stat-icon blue" style="background:rgba(0,153,255,0.1); color:#09f; box-shadow:0 0 15px rgba(0,153,255,0.2);">👥</div>
        <div><div class="stat-num"><?= $totalU ?></div><div class="stat-label">Utilisateurs</div></div>
      </div>
      <div class="stat-card-aura">
        <div class="stat-icon green" style="background:rgba(0,204,102,0.1); color:#0c6; box-shadow:0 0 15px rgba(0,204,102,0.2);">🏃</div>
        <div><div class="stat-num"><?= $totalAd ?></div><div class="stat-label">Athlètes Actifs</div></div>
      </div>
      <div class="stat-card-aura">
        <div class="stat-icon lime" style="background:rgba(204,255,0,0.1); color:var(--clr-accent); box-shadow:0 0 15px rgba(204,255,0,0.2);">🎯</div>
        <div><div class="stat-num"><?= $totalCo ?></div><div class="stat-label">Coachs d'Élite</div></div>
      </div>
      <div class="stat-card-aura" style="<?= $pending>0?'border-color:var(--clr-warning); box-shadow:0 0 20px rgba(255,170,0,0.2);':'' ?>">
        <div class="stat-icon" style="background:rgba(255,170,0,.1); color:var(--clr-warning); box-shadow:0 0 15px rgba(255,170,0,0.2);">📨</div>
        <div><div class="stat-num" style="<?= $pending>0?'color:var(--clr-warning); text-shadow:0 0 10px rgba(255,170,0,0.4);':'' ?>"><?= $pending ?></div><div class="stat-label">Candidatures</div></div>
      </div>
    </div>

    <!-- Demandes Coach -->
    <div class="card mb-4 aura-table" id="demandes">
      <div class="section-header">
        <div>
          <div class="section-tag" style="color:var(--clr-danger); text-shadow:0 0 10px rgba(255,68,68,0.5);">PIPELINE DE VÉRIFICATION</div>
          <h3 class="section-title">Candidatures Coach en Attente</h3>
        </div>
      </div>
      
      <?php if(empty($demandes)):?>
      <div style="text-align:center;padding:3rem;color:var(--clr-text-muted);background:var(--clr-surface-2);border-radius:var(--radius-md);">
        <div style="font-size:2.5rem;margin-bottom:.8rem;color:var(--clr-border-light);">✅</div>
        <p>Aucune candidature en attente d'examen. Le pipeline est vide.</p>
      </div>
      <?php else:?>
      <div class="grid-auto">
        <?php foreach($demandes as $d):?>
        <div class="demande-card" style="background:rgba(255,255,255,0.02); border:1px solid rgba(255,68,68,0.15); box-shadow:0 4px 15px rgba(0,0,0,0.3);">
          <div class="flex justify-between items-center mb-3">
            <div>
              <div style="font-weight:900;font-size:1.1rem;text-transform:uppercase;color:#fff;"><?= htmlspecialchars($d['prenom'].' '.$d['nom']) ?></div>
              <div class="text-muted text-sm"><?= htmlspecialchars($d['email']) ?></div>
            </div>
            <span class="badge badge-warning" style="box-shadow:0 0 10px rgba(255,170,0,0.3);">EN ATTENTE D'EXAMEN</span>
          </div>
          <div class="flex flex-col gap-2 mb-3" style="background:rgba(0,0,0,0.3);padding:1rem;border-radius:var(--radius-md); border:1px inset rgba(255,255,255,0.02);">
            <div class="flex justify-between text-sm"><span class="text-muted" style="text-transform:uppercase;letter-spacing:.05em;">Rôle</span><span class="badge badge-primary" style="box-shadow:0 0 10px rgba(204,255,0,0.2);"><?= strtoupper($d['typeRole']) ?></span></div>
            <div class="flex justify-between text-sm"><span class="text-muted" style="text-transform:uppercase;letter-spacing:.05em;">Spécialité</span><strong style="color:#fff;"><?= htmlspecialchars($d['specialite']) ?></strong></div>
            <div class="flex justify-between text-sm"><span class="text-muted" style="text-transform:uppercase;letter-spacing:.05em;">Expérience</span><strong style="color:#fff;"><?= $d['experience'] ?> ANS</strong></div>
            <div class="flex justify-between text-sm"><span class="text-muted" style="text-transform:uppercase;letter-spacing:.05em;">Soumis le</span><strong style="color:#fff;"><?= date('d M Y',strtotime($d['dateEnvoi'])) ?></strong></div>
          </div>
          <?php if($d['motivation']):?>
          <div style="background:rgba(255,68,68,0.05);border-radius:var(--radius-sm);padding:.8rem;margin-bottom:1rem;font-size:.85rem;color:rgba(255,255,255,0.8);border:1px solid rgba(255,68,68,0.1)"><strong style="color:var(--clr-danger)">Motivation :</strong> <?= htmlspecialchars($d['motivation']) ?></div>
          <?php endif;?>
          <?php if($d['cvPath']):?>
          <a href="<?= BASE_URL.'/assets/uploads/cvs/'.htmlspecialchars($d['cvPath']) ?>" target="_blank" class="btn btn-outline btn-sm btn-full mb-3" style="border-color:rgba(255,255,255,0.2); color:#fff;">📄 VOIR LE CV</a>
          <?php endif;?>
          <div class="flex gap-2">
            <button class="btn btn-primary btn-sm" style="flex:1; box-shadow:0 0 15px rgba(204,255,0,0.3);" onclick="openApprove(<?= $d['idDemande'] ?>,<?= $d['idUtilisateur'] ?>,'<?= htmlspecialchars($d['typeRole']) ?>','<?= htmlspecialchars($d['specialite']) ?>',<?= $d['experience'] ?>)">APPROUVER</button>
            <button class="btn btn-danger-aura btn-sm" style="flex:1" onclick="openRefuse(<?= $d['idDemande'] ?>)">REFUSER</button>
          </div>
        </div>
        <?php endforeach;?>
      </div>
      <?php endif;?>
    </div>

    <!-- Utilisateurs -->
    <div class="card aura-table" id="users">
      <div class="section-header">
        <div>
          <div class="section-tag" style="color:var(--clr-info); text-shadow:0 0 10px rgba(0,153,255,0.5);">ENREGISTREMENTS BASE DE DONNÉES</div>
          <h3 class="section-title">Dernières Inscriptions</h3>
        </div>
      </div>
      <div class="table-wrapper">
        <table class="data-table aura-table">
          <thead><tr><th>ID Utilisateur / Nom</th><th>Email</th><th>Niveau d'Accès</th><th>Statut</th><th>Inscription</th><th>Actions Système</th></tr></thead>
          <tbody>
          <?php foreach($lastUsers as $u):?>
          <?php if($u['typeUtilisateur']==='admin') continue;?>
          <tr>
            <td>
              <div style="font-weight:800;text-transform:uppercase;"><?= htmlspecialchars($u['prenom'].' '.$u['nom']) ?></div>
              <div style="font-size:.7rem;color:var(--clr-text-muted);font-family:monospace;">ID: <?= str_pad($u['idUtilisateur'],6,'0',STR_PAD_LEFT) ?></div>
            </td>
            <td><?= htmlspecialchars($u['email']) ?></td>
            <td><?php $rm=['adherent'=>'badge-muted','coach'=>'badge-primary','nutritionniste'=>'badge-info']; ?><span class="badge <?= $rm[$u['typeUtilisateur']]??'badge-muted' ?>"><?= strtoupper($u['typeUtilisateur']) ?></span></td>
            <td>
              <?php if($u['statut']==='actif'):?><span class="badge badge-success">ACTIF</span>
              <?php elseif($u['statut']==='suspendu'):?><span class="badge badge-danger">SUSPENDU</span>
              <?php else:?><span class="badge badge-warning">EN ATTENTE</span><?php endif;?>
            </td>
            <td><?= date('d M Y',strtotime($u['dateInscription'])) ?></td>
            <td>
              <?php if($u['statut']==='actif'):?>
              <form method="POST" style="display:inline"><input type="hidden" name="action" value="suspend_user"><input type="hidden" name="idUtilisateur" value="<?= $u['idUtilisateur'] ?>"><button type="submit" class="btn btn-danger-aura btn-sm" onclick="return confirm('Suspendre l\'accès utilisateur ?')">SUSPENDRE</button></form>
              <?php else:?>
              <form method="POST" style="display:inline"><input type="hidden" name="action" value="activate_user"><input type="hidden" name="idUtilisateur" value="<?= $u['idUtilisateur'] ?>"><button type="submit" class="btn btn-primary btn-sm" style="box-shadow:0 0 10px rgba(204,255,0,0.3);">ACTIVER</button></form>
              <?php endif;?>
            </td>
          </tr>
          <?php endforeach;?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</main>
</div>

<!-- ═══ MODAL PROFIL ADMIN ═══ -->
<div class="modal-overlay" id="modal-profile">
  <div class="modal-box modal-box-lg">
    <div class="flex justify-between items-center mb-4">
      <h3 style="font-size:1.2rem;font-weight:900;text-transform:uppercase;letter-spacing:.05em;">Profil d'Accès Admin</h3>
      <button onclick="closeProfileModal()" style="font-size:1.4rem;color:var(--clr-text-muted);background:none;border:none;cursor:pointer">✕</button>
    </div>

    <!-- Avatar -->
    <div style="display:flex;align-items:center;gap:1.5rem;padding:1.5rem;background:var(--clr-surface-2);border-radius:var(--radius-md);margin-bottom:1.5rem;border:1px solid var(--clr-border)">
      <div class="profile-avatar-wrap">
        <?php if($avatarUrl):?>
        <img src="<?= $avatarUrl ?>" alt="avatar" id="preview-img">
        <?php else:?>
        <div class="profile-avatar-big" id="preview-initials">ADM</div>
        <?php endif;?>
        <label class="avatar-edit-btn" for="avatar-input" title="Changer la photo">📷</label>
      </div>
      <div>
        <div style="font-weight:900;font-size:1.2rem;text-transform:uppercase;"><?= htmlspecialchars($user['prenom'].' '.$user['nom']) ?></div>
        <div class="text-sm" style="color:var(--clr-danger);font-weight:700;letter-spacing:.1em;margin-bottom:.5rem;">ADMINISTRATEUR SYSTÈME</div>
        <form method="POST" action="../../api/update_profile.php" enctype="multipart/form-data" id="avatar-form">
          <input type="hidden" name="action" value="upload_avatar">
          <input type="file" id="avatar-input" name="avatar" accept="image/*" style="display:none" onchange="document.getElementById('avatar-form').submit()">
          <span class="text-sm" style="color:var(--clr-text-muted)">JPG, PNG, WEBP · Max 3MB</span>
        </form>
      </div>
    </div>

    <!-- Tabs -->
    <div class="tab-nav">
      <button class="tab-btn active" onclick="switchTab('info',this)">Identifiants</button>
      <button class="tab-btn" onclick="switchTab('password',this)">Sécurité</button>
    </div>

    <!-- Tab: Infos -->
    <div class="tab-pane active" id="tab-info">
      <form method="POST" action="../../api/update_profile.php">
        <input type="hidden" name="action" value="update_info">
        <div class="flex flex-col gap-3">
          <div class="grid-2">
            <div class="form-group"><label class="form-label">Prénom</label><input class="form-input" name="prenom" value="<?= htmlspecialchars($user['prenom']) ?>" required></div>
            <div class="form-group"><label class="form-label">Nom</label><input class="form-input" name="nom" value="<?= htmlspecialchars($user['nom']) ?>" required></div>
          </div>
          <div class="form-group"><label class="form-label">Adresse Email</label><input class="form-input" type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required></div>
          <button type="submit" class="btn btn-primary btn-full mt-2">Mettre à Jour le Système</button>
        </div>
      </form>
    </div>

    <!-- Tab: Password -->
    <div class="tab-pane" id="tab-password">
      <form method="POST" action="../../api/update_profile.php">
        <input type="hidden" name="action" value="change_password">
        <div class="flex flex-col gap-3">
          <div class="form-group"><label class="form-label">Mot de passe Maître Actuel</label><input class="form-input" type="password" name="currentPassword" required></div>
          <div class="form-group"><label class="form-label">Nouveau Mot de passe</label><input class="form-input" type="password" name="newPassword" minlength="8" required></div>
          <div class="form-group"><label class="form-label">Confirmer le Nouveau Mot de passe</label><input class="form-input" type="password" name="confirmPassword" minlength="8" required></div>
          <button type="submit" class="btn btn-primary btn-full mt-2">Mettre à Jour la Sécurité</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Approuver -->
<div class="modal-overlay" id="modal-approve">
  <div class="modal-box">
    <h3 style="margin-bottom:1.5rem;font-weight:900;text-transform:uppercase;">Approuver la Candidature</h3>
    <form method="POST">
      <input type="hidden" name="action" value="approve_demande">
      <input type="hidden" name="idDemande" id="app-did">
      <input type="hidden" name="idUtilisateur" id="app-uid">
      <div class="flex flex-col gap-3">
        <div class="form-group"><label class="form-label">Niveau d'Accès</label>
          <select class="form-select" name="typeRole" id="app-role"><option value="coach">COACH</option><option value="nutritionniste">NUTRITIONNISTE</option></select>
        </div>
        <div class="form-group"><label class="form-label">Spécialité vérifiée</label><input class="form-input" name="specialite" id="app-spec" required></div>
        <div class="form-group"><label class="form-label">Années d'Expérience vérifiées</label><input class="form-input" type="number" name="experience" id="app-exp" min="0" required></div>
        <div class="flex gap-2 mt-3 pt-3" style="border-top:1px solid var(--clr-border);">
          <button type="button" class="btn btn-ghost btn-full" onclick="closeModals()">Annuler</button>
          <button type="submit" class="btn btn-primary btn-full">CONFIRMER L'APPROBATION</button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- Modal Refuser -->
<div class="modal-overlay" id="modal-refuse">
  <div class="modal-box">
    <h3 style="margin-bottom:1.5rem;font-weight:900;text-transform:uppercase;color:var(--clr-danger);">Refuser la Candidature</h3>
    <form method="POST">
      <input type="hidden" name="action" value="refuse_demande">
      <input type="hidden" name="idDemande" id="ref-did">
      <div class="flex flex-col gap-3">
        <div class="form-group"><label class="form-label">Raison du Refus</label><textarea class="form-input" name="commentaireAdmin" placeholder="Indiquez la raison du refus..." rows="4"></textarea></div>
        <div class="flex gap-2 mt-3 pt-3" style="border-top:1px solid var(--clr-border);">
          <button type="button" class="btn btn-ghost btn-full" onclick="closeModals()">Annuler</button>
          <button type="submit" class="btn btn-danger btn-full">CONFIRMER LE REFUS</button>
        </div>
      </div>
    </form>
  </div>
</div>

<script>
function openApprove(did,uid,role,spec,exp){
  document.getElementById('app-did').value=did;
  document.getElementById('app-uid').value=uid;
  document.getElementById('app-role').value=role;
  document.getElementById('app-spec').value=spec;
  document.getElementById('app-exp').value=exp;
  document.getElementById('modal-approve').classList.add('open');
}
function openRefuse(did){
  document.getElementById('ref-did').value=did;
  document.getElementById('modal-refuse').classList.add('open');
}
function closeModals(){
  document.querySelectorAll('.modal-overlay').forEach(m=>m.classList.remove('open'));
}
document.querySelectorAll('.modal-overlay').forEach(o=>{
  o.addEventListener('click',function(e){if(e.target===this)closeModals();});
});

function openProfileModal(){ document.getElementById('modal-profile').classList.add('open'); }
function closeProfileModal(){ document.getElementById('modal-profile').classList.remove('open'); }

function switchTab(id, btn){
  document.querySelectorAll('.tab-pane').forEach(p=>p.classList.remove('active'));
  document.querySelectorAll('.tab-btn').forEach(b=>b.classList.remove('active'));
  document.getElementById('tab-'+id).classList.add('active');
  if(btn) btn.classList.add('active');
}

if(window.location.hash==='#profile') openProfileModal();
</script>
</body>
</html>
