<?php
require_once '../../includes/auth.php';
requireRole('nutritionniste');
$user = getCurrentUser();
$db   = getDB();
$uid  = $_SESSION['user_id'];

// --- ACTIONS POST ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'create_program') {
        $titre = sanitize($_POST['titre']);
        $duree = (int)$_POST['duree'];
        $diff  = sanitize($_POST['difficulte']);
        $db->prepare("INSERT INTO programme (titre, duree, difficulte, idCoach) VALUES (?, ?, ?, ?)")->execute([$titre, $duree, $diff, $uid]);
        flashMessage('success', 'Plan alimentaire créé avec succès.');
        header("Location: nutritionniste.php#programmes"); exit;
    }
    if ($action === 'create_exercise') {
        $idProg = (int)$_POST['idProgramme'];
        $nom = sanitize($_POST['nom']);
        $desc = sanitize($_POST['description']);
        $duree = (int)$_POST['duree'];
        $reps = (int)$_POST['repetitions'];
        $videoUrl = sanitize($_POST['videoUrl']);
        
        $check = $db->prepare("SELECT idProgramme FROM programme WHERE idProgramme = ? AND idCoach = ?");
        $check->execute([$idProg, $uid]);
        if ($check->fetch()) {
            $db->prepare("INSERT INTO exercice (nom, description, duree, repetitions, videoUrl, idProgramme) VALUES (?, ?, ?, ?, ?, ?)")
               ->execute([$nom, $desc, $duree, $reps, $videoUrl, $idProg]);
            flashMessage('success', 'Repas ajouté avec succès.');
        }
        header("Location: nutritionniste.php?prog_id=$idProg#programmes"); exit;
    }
    if ($action === 'send_message') {
        $dest = (int)$_POST['idDestinataire'];
        $contenu = sanitize($_POST['contenu']);
        if($contenu && $dest) {
             $db->prepare("INSERT INTO message (contenu, idExpediteur, idDestinataire) VALUES (?,?,?)")->execute([$contenu, $uid, $dest]);
        }
        header("Location: nutritionniste.php?chat_id=$dest#messages"); exit;
    }
    if ($action === 'assign_program') {
        $idSportif = (int)$_POST['idSportif'];
        $idProgramme = (int)$_POST['idProgramme'];
        if ($idSportif && $idProgramme) {
            $db->prepare("INSERT INTO recommandation (idSportif, idProgramme, idCoach, dateRecommandation, score) VALUES (?, ?, ?, NOW(), 10)")->execute([$idSportif, $idProgramme, $uid]);
            flashMessage('success', 'Nouveau plan assigné à l\'athlète avec succès.');
        }
        header("Location: nutritionniste.php?chat_id=$idSportif#messages"); exit;
    }
}

// --- FETCH DATA ---
$coach = $db->prepare("SELECT * FROM coach WHERE idCoach = ?");
$coach->execute([$uid]); $coach = $coach->fetch();

$programmes = $db->prepare("SELECT p.*,(SELECT COUNT(*) FROM exercice WHERE idProgramme=p.idProgramme) as nb_ex FROM programme p WHERE p.idCoach = ? ORDER BY p.dateCreation DESC");
$programmes->execute([$uid]); $programmes = $programmes->fetchAll();

$msgs = $db->prepare("SELECT COUNT(*) FROM message WHERE idDestinataire=? AND lu=0");
$msgs->execute([$uid]); $unread = $msgs->fetchColumn();

// Fetch single program if requested
$selectedProg = null;
$exercices = [];
if (isset($_GET['prog_id'])) {
    $pid = (int)$_GET['prog_id'];
    $stmt = $db->prepare("SELECT * FROM programme WHERE idProgramme = ? AND idCoach = ?");
    $stmt->execute([$pid, $uid]);
    $selectedProg = $stmt->fetch();
    if ($selectedProg) {
        $stmtEx = $db->prepare("SELECT * FROM exercice WHERE idProgramme = ? ORDER BY idExercice ASC");
        $stmtEx->execute([$pid]);
        $exercices = $stmtEx->fetchAll();
    }
}

// Fetch conversations
$convStmt = $db->prepare("
    SELECT u.idUtilisateur, u.nom, u.prenom, u.photo, 
           MAX(m.dateEnvoi) as lastMsgDate,
           SUM(CASE WHEN m.idDestinataire = ? AND m.lu = 0 THEN 1 ELSE 0 END) as unread
    FROM message m
    JOIN utilisateur u ON (u.idUtilisateur = m.idExpediteur OR u.idUtilisateur = m.idDestinataire)
    WHERE (m.idExpediteur = ? OR m.idDestinataire = ?) AND u.idUtilisateur != ?
    GROUP BY u.idUtilisateur
    ORDER BY lastMsgDate DESC
");
$convStmt->execute([$uid, $uid, $uid, $uid]);
$conversations = $convStmt->fetchAll();

// Fetch chat messages if requested
$chatMessages = [];
$chatUser = null;
if (isset($_GET['chat_id'])) {
    $cid = (int)$_GET['chat_id'];
    $db->prepare("UPDATE message SET lu = 1 WHERE idDestinataire = ? AND idExpediteur = ?")->execute([$uid, $cid]);
    $mStmt = $db->prepare("SELECT * FROM message WHERE (idExpediteur=? AND idDestinataire=?) OR (idExpediteur=? AND idDestinataire=?) ORDER BY dateEnvoi ASC");
    $mStmt->execute([$uid, $cid, $cid, $uid]);
    $chatMessages = $mStmt->fetchAll();
    
    $uStmt = $db->prepare("SELECT idUtilisateur, nom, prenom, photo FROM utilisateur WHERE idUtilisateur=?");
    $uStmt->execute([$cid]);
    $chatUser = $uStmt->fetch();
}

// Fetch current program for the selected chat user
$athleteProg = null;
if ($chatUser) {
    $apStmt = $db->prepare("SELECT r.*, p.titre FROM recommandation r LEFT JOIN programme p ON r.idProgramme = p.idProgramme WHERE r.idSportif = ? ORDER BY r.dateRecommandation DESC LIMIT 1");
    $apStmt->execute([$chatUser['idUtilisateur']]);
    $athleteProg = $apStmt->fetch();
}

$flash = getFlash();
$avatarUrl = $user['photo'] ? BASE_URL.'/assets/uploads/avatars/'.htmlspecialchars($user['photo']) : null;

// Helper to embed youtube or regular video
function embedVideo($url) {
    if (!$url) return '';
    if (strpos($url, 'youtube.com') !== false || strpos($url, 'youtu.be') !== false) {
        // extract video id
        preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/\s]{11})%i', $url, $match);
        $vid = $match[1] ?? '';
        if ($vid) return '<iframe width="100%" height="200" src="https://www.youtube.com/embed/'.$vid.'" frameborder="0" allowfullscreen style="border-radius:var(--radius-md)"></iframe>';
    }
    if (strpos($url, '.mp4') !== false) {
        return '<video controls src="'.htmlspecialchars($url).'" style="width:100%;border-radius:var(--radius-md);height:200px;background:#000"></video>';
    }
    return '<a href="'.htmlspecialchars($url).'" target="_blank" class="btn btn-outline btn-sm">Voir la vidéo</a>';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>MOMENTUM – Portail Nutritionniste</title>
<link rel="stylesheet" href="../../assets/css/style.css">
<style>
.profile-avatar-wrap{position:relative;display:inline-block;}
.profile-avatar-wrap img,.profile-avatar-big{width:90px;height:90px;border-radius:50%;object-fit:cover;border:3px solid var(--clr-info);background:var(--clr-surface-3);display:flex;align-items:center;justify-content:center;font-size:2rem;font-weight:900;color:var(--clr-info);}
.avatar-edit-btn{position:absolute;bottom:0;right:0;background:var(--clr-info);color:#fff;border-radius:50%;width:26px;height:26px;display:flex;align-items:center;justify-content:center;font-size:.85rem;border:2px solid var(--clr-surface);cursor:pointer;transition:var(--transition);}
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
  background: linear-gradient(135deg, var(--clr-info) 0%, #ffffff 100%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  display: inline-block;
}
.view-section { display: none; }
.view-section.active { display: block; animation: fadeIn .3s ease; }
@keyframes fadeIn { from{opacity:0;transform:translateY(10px)} to{opacity:1;transform:translateY(0)} }
.glow-text { text-shadow: 0 0 15px rgba(0,153,255,0.4); }

/* Chat UI */
.chat-layout { display: grid; grid-template-columns: 300px 1fr; gap: 1rem; height: calc(100vh - 150px); }
.chat-sidebar { background: var(--clr-surface-2); border: 1px solid var(--clr-border); border-radius: var(--radius-lg); display: flex; flex-direction: column; overflow: hidden; }
.chat-sidebar-header { padding: 1.5rem; border-bottom: 1px solid var(--clr-border); font-weight: 900; font-size: 1.1rem; }
.chat-list { flex: 1; overflow-y: auto; }
.chat-contact { padding: 1rem; display: flex; align-items: center; gap: 1rem; border-bottom: 1px solid var(--clr-border-light); cursor: pointer; transition: background .2s; text-decoration: none; color: var(--clr-text); }
.chat-contact:hover { background: var(--clr-surface-3); }
.chat-contact.active { background: rgba(0, 204, 102, 0.1); border-left: 3px solid var(--clr-info); }
.chat-contact-avatar { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; background: var(--clr-info); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: bold; }
.chat-contact-info { flex: 1; overflow: hidden; }
.chat-contact-name { font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.chat-contact-date { font-size: .75rem; color: var(--clr-text-muted); }

.chat-main { background: var(--clr-surface); border: 1px solid var(--clr-border); border-radius: var(--radius-lg); display: flex; flex-direction: column; overflow: hidden; position: relative; }
.chat-header { padding: 1.5rem; border-bottom: 1px solid var(--clr-border); background: var(--clr-surface-2); display: flex; align-items: center; gap: 1rem; }
.chat-messages { flex: 1; overflow-y: auto; padding: 1.5rem; display: flex; flex-direction: column; gap: 1rem; }
.chat-bubble { max-width: 70%; padding: 1rem; border-radius: var(--radius-md); line-height: 1.5; position: relative; }
.chat-bubble.received { background: var(--clr-surface-2); align-self: flex-start; border-bottom-left-radius: 0; }
.chat-bubble.sent { background: var(--clr-info); color: #fff; align-self: flex-end; border-bottom-right-radius: 0; }
.chat-time { font-size: .7rem; opacity: .7; margin-top: .5rem; text-align: right; }
.chat-input-area { padding: 1rem; border-top: 1px solid var(--clr-border); background: var(--clr-surface-2); }
.chat-input-form { display: flex; gap: .5rem; }
.chat-input { flex: 1; background: var(--clr-bg); border: 1px solid var(--clr-border); border-radius: var(--radius-md); padding: .8rem 1rem; color: var(--clr-text); }
.chat-input:focus { outline: none; border-color: var(--clr-info); }

/* Exercice Cards */
.ex-card { background: var(--clr-surface-2); border: 1px solid var(--clr-border); border-radius: var(--radius-md); overflow: hidden; display: flex; flex-direction: column; }
.ex-header { padding: 1rem; border-bottom: 1px solid var(--clr-border); display: flex; justify-content: space-between; align-items: center; background: rgba(0,0,0,0.2); }
.ex-body { padding: 1rem; flex: 1; display: flex; flex-direction: column; gap: 1rem; }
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
    <span class="nav-section-label">Nutritionniste</span>
    <a href="#home" class="nav-item" data-view="home"><span class="nav-icon">🏠</span> Tableau de bord</a>
    <a href="#programmes" class="nav-item" data-view="programmes"><span class="nav-icon">🥗</span> Gérer Plans Alimentaires</a>
    <a href="#messages" class="nav-item" data-view="messages">
      <span class="nav-icon">💬</span> Messagerie
      <?php if($unread>0):?><span class="nav-badge"><?= $unread ?></span><?php endif;?>
    </a>
    <a href="../auth/logout.php" class="nav-item" style="margin-top:auto;color:var(--clr-danger)"><span class="nav-icon">🚪</span> Déconnexion</a>
  </nav>
  <div class="sidebar-footer">
    <div class="user-info" style="cursor:pointer" onclick="openProfileModal()" title="Modifier mon profil">
      <?php if($avatarUrl):?>
      <img src="<?= $avatarUrl ?>" alt="avatar" style="width:34px;height:34px;border-radius:50%;object-fit:cover;border:2px solid var(--clr-info);">
      <?php else:?>
      <div class="user-avatar" style="background:var(--clr-info);color:#fff;"><?= strtoupper(mb_substr($user['prenom'],0,1)) ?></div>
      <?php endif;?>
      <div>
        <div class="user-name"><?= htmlspecialchars($user['prenom'].' '.$user['nom']) ?></div>
        <div class="user-role" style="color:var(--clr-info);"><?= strtoupper($user['typeUtilisateur']) ?></div>
      </div>
    </div>
  </div>
</aside>

<main class="main-content">
  <div class="topbar">
    <div class="topbar-search">
      <span class="topbar-search-icon">🔍</span>
      <input type="text" placeholder="Rechercher...">
    </div>
    <div class="topbar-actions">
      <?php if($unread>0):?>
      <a href="#messages" class="badge badge-danger" style="margin-right:.5rem;text-decoration:none">💬 <?= $unread ?> Messages Non Lus</a>
      <?php endif;?>
      <div class="topbar-icon-btn">🔔</div>
      <div class="topbar-icon-btn">⚡</div>
      <div class="topbar-user" onclick="openProfileModal()">
        <div>
          <div class="topbar-user-name"><?= htmlspecialchars($user['prenom']) ?></div>
          <div class="topbar-user-role" style="color:var(--clr-info);"><?= strtoupper($user['typeUtilisateur']) ?></div>
        </div>
        <div class="user-avatar" style="width:28px;height:28px;font-size:.6rem;background:var(--clr-info);color:#fff;"><?= strtoupper(mb_substr($user['prenom'],0,1)) ?></div>
      </div>
    </div>
  </div>

  <div class="page-content animate-fade">
    <?php if($flash):?><div class="alert alert-<?= $flash['type'] ?> mb-3"><?= htmlspecialchars($flash['message']) ?></div><?php endif;?>

    <!-- VIEW: HOME -->
    <div id="view-home" class="view-section active">
        <div class="dashboard-hero">
          <div>
            <div class="hero-greeting">Nutritionniste <span><?= htmlspecialchars($user['prenom']) ?></span></div>
            <p class="text-muted text-sm" style="max-width:400px;line-height:1.6;">
              Votre équipe est prête. Concevez de nouveaux plans alimentaires et optimisez la nutrition de vos athlètes.
            </p>
          </div>
          <div style="text-align:right;">
            <div class="glow-text" style="font-size:4.5rem;color:var(--clr-info);font-weight:900;line-height:1; position: relative; animation: pulse 2s infinite;">🎯</div>
          </div>
        </div>

        <div class="grid-3 mb-4">
          <div class="stat-card">
            <div class="stat-icon green">🥗</div>
            <div>
              <div class="stat-value"><?= count($programmes) ?></div>
              <div class="stat-label">Plans Créés</div>
            </div>
          </div>
          <div class="stat-card">
            <div class="stat-icon blue">💬</div>
            <div>
              <div class="stat-value"><?= $unread ?></div>
              <div class="stat-label">Messages Non Lus</div>
            </div>
          </div>
          <div class="stat-card">
            <div class="stat-icon orange">⭐</div>
            <div>
              <div class="stat-value"><?= $coach?($coach['disponibilite']?'ACTIF':'OCCUPÉ'):'—' ?></div>
              <div class="stat-label">Statut Disponibilité</div>
            </div>
          </div>
        </div>

        <?php if($coach):?>
        <div class="card mb-4">
          <div class="section-header">
            <div>
              <div class="section-tag">PROFIL MENTOR</div>
              <h3 class="section-title">Qualifications</h3>
            </div>
            <button class="btn btn-outline btn-sm" onclick="openProfileModal()">MODIFIER LE PROFIL</button>
          </div>
          <div class="grid-2">
            <div>
              <div class="flex flex-col gap-3">
                <div class="flex justify-between" style="border-bottom:1px solid var(--clr-border);padding-bottom:.8rem">
                  <span class="text-muted text-sm" style="text-transform:uppercase;letter-spacing:.05em;">Spécialité</span><strong><?= htmlspecialchars($coach['specialite']) ?></strong>
                </div>
                <div class="flex justify-between" style="border-bottom:1px solid var(--clr-border);padding-bottom:.8rem">
                  <span class="text-muted text-sm" style="text-transform:uppercase;letter-spacing:.05em;">Expérience</span><strong><?= $coach['experience'] ?> Ans</strong>
                </div>
                <div class="flex justify-between">
                  <span class="text-muted text-sm" style="text-transform:uppercase;letter-spacing:.05em;">Disponibilité</span>
                  <span class="badge <?= $coach['disponibilite']?'badge-success':'badge-warning' ?>">
                    <?= $coach['disponibilite']?'🟢 OUVERT':'⏸ COMPLET' ?>
                  </span>
                </div>
              </div>
            </div>
            <div>
              <p class="text-muted text-sm" style="font-weight:700;margin-bottom:.6rem;text-transform:uppercase;letter-spacing:.05em;">Philosophie Nutritionnelle</p>
              <div style="background:var(--clr-surface-2);border-radius:var(--radius-md);padding:1rem;border:1px solid var(--clr-border);">
                <p style="font-size:.85rem;line-height:1.6;color:var(--clr-text);"><?= htmlspecialchars($coach['bio']??'Aucune philosophie fournie. Ajoutez votre approche nutritionnelle pour attirer des athlètes d\'élite.') ?></p>
              </div>
            </div>
          </div>
        </div>
        <?php endif;?>
    </div>

    <!-- VIEW: PROGRAMMES -->
    <div id="view-programmes" class="view-section">
      <?php if(!$selectedProg): ?>
        <div class="card">
          <div class="section-header">
            <div>
              <div class="section-tag">DIÉTÉTIQUE</div>
              <h3 class="section-title">Mes Plans Alimentaires</h3>
            </div>
            <button class="btn btn-primary btn-sm" onclick="document.getElementById('modal-prog').classList.add('open')">+ CRÉER UN NOUVEAU PLAN</button>
          </div>
          
          <?php if(empty($programmes)):?>
          <div style="text-align:center;padding:3rem;color:var(--clr-text-muted);background:var(--clr-surface-2);border-radius:var(--radius-md);">
            <div style="font-size:2.5rem;margin-bottom:1rem;color:var(--clr-border-light);">🏋️</div>
            <p>Vous n'avez pas encore créé de programme.</p>
            <button class="btn btn-primary btn-sm mt-3" onclick="document.getElementById('modal-prog').classList.add('open')">Commencer à Créer</button>
          </div>
          <?php else:?>
          <div class="table-wrapper">
            <table class="data-table">
              <thead><tr><th>Titre du Plan</th><th>Durée</th><th>Objectif</th><th>Repas</th><th>Action</th></tr></thead>
              <tbody>
              <?php foreach($programmes as $p):?>
              <tr>
                <td><strong style="text-transform:uppercase;letter-spacing:.03em;"><?= htmlspecialchars($p['titre']) ?></strong></td>
                <td><?= $p['duree'] ?> Jours</td>
                <td>
                  <?php
                  $dc=['facile'=>'badge-success','moyen'=>'badge-warning','difficile'=>'badge-danger'];
                  $db2=$dc[$p['difficulte']]??'badge-muted';
                  ?>
                  <span class="badge <?= $db2 ?>"><?= strtoupper($p['difficulte']) ?></span>
                </td>
                <td><?= $p['nb_ex'] ?> Repas</td>
                <td>
                  <a href="nutritionniste.php?prog_id=<?= $p['idProgramme'] ?>#programmes" class="btn btn-outline btn-sm">Gérer Repas →</a>
                </td>
              </tr>
              <?php endforeach;?>
              </tbody>
            </table>
          </div>
          <?php endif;?>
        </div>
      <?php else: ?>
        <div class="mb-4">
            <a href="nutritionniste.php#programmes" class="text-muted text-sm" style="text-decoration:none;">← Retour aux plans</a>
        </div>
        <div class="dashboard-hero" style="padding:1.5rem;margin-bottom:1.5rem">
            <div>
                <div class="section-tag">PLAN SÉLECTIONNÉ</div>
                <h2 style="font-size:1.8rem;font-weight:900;text-transform:uppercase;margin:.5rem 0"><?= htmlspecialchars($selectedProg['titre']) ?></h2>
                <div class="flex gap-2 mt-2">
                    <span class="badge badge-info"><?= $selectedProg['duree'] ?> Jours</span>
                    <span class="badge badge-<?= $selectedProg['difficulte']=='difficile'?'danger':($selectedProg['difficulte']=='moyen'?'warning':'success') ?>"><?= strtoupper($selectedProg['difficulte']) ?></span>
                </div>
            </div>
            <div>
                <button class="btn btn-primary" onclick="document.getElementById('modal-ex').classList.add('open')">+ AJOUTER UN REPAS</button>
            </div>
        </div>

        <?php if(empty($exercices)): ?>
            <div style="text-align:center;padding:3rem;color:var(--clr-text-muted);background:var(--clr-surface-2);border-radius:var(--radius-md);border:1px dashed var(--clr-border)">
                <div style="font-size:2rem;margin-bottom:1rem">🔲</div>
                <p>Ce programme est vide. Ajoutez des exercices avec des vidéos explicatives.</p>
            </div>
        <?php else: ?>
            <div class="grid-2 gap-4">
                <?php foreach($exercices as $i => $ex): ?>
                <div class="ex-card">
                    <div class="ex-header">
                        <strong style="text-transform:uppercase;letter-spacing:.05em">Repas <?= $i+1 ?> : <?= htmlspecialchars($ex['nom']) ?></strong>
                        <div class="flex gap-2">
                            <span class="badge badge-surface">⏱ <?= $ex['duree'] ?> min de prép</span>
                            <span class="badge badge-surface">🔥 <?= $ex['repetitions'] ?> kcal (ou portions)</span>
                        </div>
                    </div>
                    <div class="ex-body">
                        <p class="text-sm" style="line-height:1.6;color:var(--clr-text-muted)"><?= nl2br(htmlspecialchars($ex['description'])) ?></p>
                        <?php if($ex['videoUrl']): ?>
                            <div style="margin-top:auto">
                                <?= embedVideo($ex['videoUrl']) ?>
                            </div>
                        <?php else: ?>
                            <div style="margin-top:auto;padding:1rem;background:rgba(255,255,255,.02);text-align:center;border-radius:var(--radius-md);color:var(--clr-text-muted);font-size:.8rem">
                                Aucune vidéo assignée.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>

    <!-- VIEW: MESSAGES -->
    <div id="view-messages" class="view-section">
        <div class="chat-layout">
            <!-- Sidebar -->
            <div class="chat-sidebar">
                <div class="chat-sidebar-header">Mes Conversations</div>
                <div class="chat-list">
                    <?php if(empty($conversations)): ?>
                        <div style="padding:1.5rem;text-align:center;color:var(--clr-text-muted);font-size:.9rem">Aucune conversation active.</div>
                    <?php else: ?>
                        <?php foreach($conversations as $c): ?>
                            <a href="coach.php?chat_id=<?= $c['idUtilisateur'] ?>#messages" class="chat-contact <?= (isset($_GET['chat_id']) && $_GET['chat_id']==$c['idUtilisateur']) ? 'active' : '' ?>">
                                <?php if($c['photo']): ?>
                                    <img src="<?= BASE_URL.'/assets/uploads/avatars/'.$c['photo'] ?>" class="chat-contact-avatar">
                                <?php else: ?>
                                    <div class="chat-contact-avatar"><?= strtoupper(substr($c['prenom'],0,1)) ?></div>
                                <?php endif; ?>
                                <div class="chat-contact-info">
                                    <div class="flex justify-between items-center">
                                        <div class="chat-contact-name"><?= htmlspecialchars($c['prenom'].' '.$c['nom']) ?></div>
                                        <?php if($c['unread']>0): ?><span class="badge badge-danger" style="padding:.1rem .3rem;font-size:.65rem"><?= $c['unread'] ?></span><?php endif; ?>
                                    </div>
                                    <div class="chat-contact-date"><?= date('d M, H:i', strtotime($c['lastMsgDate'])) ?></div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Main Chat -->
            <div class="chat-main">
                <?php if(!$chatUser): ?>
                    <div style="display:flex;align-items:center;justify-content:center;height:100%;color:var(--clr-text-muted);flex-direction:column;gap:1rem">
                        <div style="font-size:3rem">💬</div>
                        <div>Sélectionnez une conversation pour commencer.</div>
                    </div>
                <?php else: ?>
                    <div class="chat-header" style="justify-content: space-between;">
                        <div style="display:flex; align-items:center; gap:1rem;">
                            <?php if($chatUser['photo']): ?>
                                <img src="<?= BASE_URL.'/assets/uploads/avatars/'.$chatUser['photo'] ?>" class="chat-contact-avatar">
                            <?php else: ?>
                                <div class="chat-contact-avatar"><?= strtoupper(substr($chatUser['prenom'],0,1)) ?></div>
                            <?php endif; ?>
                            <div>
                                <div style="font-weight:900;text-transform:uppercase"><?= htmlspecialchars($chatUser['prenom'].' '.$chatUser['nom']) ?></div>
                                <div style="font-size:.75rem;color:var(--clr-info)">Athlète</div>
                            </div>
                        </div>
                        <div style="text-align: right;">
                           <form method="POST" action="nutritionniste.php" style="display:flex; gap:0.5rem; align-items:center;">
                               <input type="hidden" name="action" value="assign_program">
                               <input type="hidden" name="idSportif" value="<?= $chatUser['idUtilisateur'] ?>">
                               <select name="idProgramme" class="form-select" style="padding:0.4rem; height:auto; width:auto; font-size:0.8rem; background: var(--clr-surface); border-color: var(--clr-border);" required>
                                   <option value="" disabled selected>Changer de plan...</option>
                                   <?php foreach($programmes as $p): ?>
                                       <option value="<?= $p['idProgramme'] ?>"><?= htmlspecialchars($p['titre']) ?></option>
                                   <?php endforeach; ?>
                               </select>
                               <button type="submit" class="btn btn-primary btn-sm" style="padding:0.4rem 0.8rem;">Assigner</button>
                           </form>
                           <?php if($athleteProg && $athleteProg['titre']): ?>
                           <div style="font-size:0.75rem; color:var(--clr-text-muted); margin-top:0.4rem;">
                             Plan Actuel : <strong style="color:var(--clr-info)"><?= htmlspecialchars($athleteProg['titre']) ?></strong>
                           </div>
                           <?php else: ?>
                           <div style="font-size:0.75rem; color:var(--clr-text-muted); margin-top:0.4rem;">
                             <span class="badge badge-warning" style="padding: 0.1rem 0.3rem; font-size:0.6rem;">Sans plan alimentaire</span>
                           </div>
                           <?php endif; ?>
                        </div>
                    </div>
                    <div class="chat-messages" id="chat-scroll">
                        <?php foreach($chatMessages as $m): 
                            $isSent = ($m['idExpediteur'] == $uid);
                        ?>
                            <div class="chat-bubble <?= $isSent ? 'sent' : 'received' ?>">
                                <?= nl2br(htmlspecialchars($m['contenu'])) ?>
                                <div class="chat-time"><?= date('H:i', strtotime($m['dateEnvoi'])) ?></div>
                            </div>
                        <?php endforeach; ?>
                        <?php if(empty($chatMessages)): ?>
                            <div style="text-align:center;color:var(--clr-text-muted);margin-top:2rem;font-size:.85rem">Aucun message précédent. Dites bonjour !</div>
                        <?php endif; ?>
                    </div>
                    <div class="chat-input-area">
                        <form method="POST" action="nutritionniste.php" class="chat-input-form">
                            <input type="hidden" name="action" value="send_message">
                            <input type="hidden" name="idDestinataire" value="<?= $chatUser['idUtilisateur'] ?>">
                            <input type="text" name="contenu" class="chat-input" placeholder="Écrivez votre message ici..." required autocomplete="off" autofocus>
                            <button type="submit" class="btn btn-primary" style="padding:0 1.5rem">Envoyer ↗</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
  </div>
</main>
</div>

<!-- ═══ MODAL CREER PROGRAMME ═══ -->
<div class="modal-overlay" id="modal-prog">
  <div class="modal-box">
    <div class="flex justify-between items-center mb-4">
      <h3 style="font-size:1.2rem;font-weight:900;text-transform:uppercase;letter-spacing:.05em;">Créer un Plan Alimentaire</h3>
      <button onclick="document.getElementById('modal-prog').classList.remove('open')" style="font-size:1.4rem;color:var(--clr-text-muted);background:none;border:none;cursor:pointer">✕</button>
    </div>
    <form method="POST" action="nutritionniste.php">
      <input type="hidden" name="action" value="create_program">
      <div class="flex flex-col gap-3">
        <div class="form-group"><label class="form-label">Titre du plan</label>
          <input class="form-input" name="titre" placeholder="Ex: Sèche Musculaire Intensive" required></div>
        <div class="grid-2">
            <div class="form-group"><label class="form-label">Durée (jours)</label>
              <input class="form-input" type="number" name="duree" min="1" max="365" value="30" required></div>
            <div class="form-group"><label class="form-label">Intensité</label>
              <select class="form-select" name="difficulte">
                  <option value="facile">Facile</option>
                  <option value="moyen" selected>Moyen</option>
                  <option value="difficile">Difficile</option>
              </select>
            </div>
        </div>
        <button type="submit" class="btn btn-primary btn-full mt-2">Générer le Plan</button>
      </div>
    </form>
  </div>
</div>

<!-- ═══ MODAL AJOUTER EXERCICE ═══ -->
<?php if($selectedProg): ?>
<div class="modal-overlay" id="modal-ex">
  <div class="modal-box modal-box-lg">
    <div class="flex justify-between items-center mb-4">
      <h3 style="font-size:1.2rem;font-weight:900;text-transform:uppercase;letter-spacing:.05em;">Ajouter un Repas</h3>
      <button onclick="document.getElementById('modal-ex').classList.remove('open')" style="font-size:1.4rem;color:var(--clr-text-muted);background:none;border:none;cursor:pointer">✕</button>
    </div>
    <form method="POST" action="nutritionniste.php">
      <input type="hidden" name="action" value="create_exercise">
      <input type="hidden" name="idProgramme" value="<?= $selectedProg['idProgramme'] ?>">
      <div class="flex flex-col gap-3">
        <div class="form-group"><label class="form-label">Nom du repas</label>
          <input class="form-input" name="nom" placeholder="Ex: Porridge Protéiné" required></div>
        
        <div class="form-group"><label class="form-label">Lien Vidéo (URL)</label>
          <input class="form-input" name="videoUrl" type="url" placeholder="Ex: https://youtube.com/watch?v=... ou .mp4">
          <small class="text-muted" style="margin-top:.3rem;display:block">Les liens YouTube seront automatiquement intégrés dans la carte.</small>
        </div>

        <div class="form-group"><label class="form-label">Recette / Ingrédients / Préparation</label>
          <textarea class="form-input" name="description" rows="3" placeholder="Ingrédients: 50g flocons d'avoine, 30g whey..." required></textarea></div>
        
        <div class="grid-2">
            <div class="form-group"><label class="form-label">Temps de préparation (min)</label>
              <input class="form-input" type="number" name="duree" min="1" max="120" value="5" required></div>
            <div class="form-group"><label class="form-label">Calories (Kcal) ou Portions</label>
              <input class="form-input" type="number" name="repetitions" min="1" value="350" required></div>
        </div>
        <button type="submit" class="btn btn-primary btn-full mt-2">+ Ajouter au Plan</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<!-- ═══ MODAL PROFIL COACH ═══ -->
<div class="modal-overlay" id="modal-profile">
  <div class="modal-box modal-box-lg">
    <div class="flex justify-between items-center mb-4">
      <h3 style="font-size:1.2rem;font-weight:900;text-transform:uppercase;letter-spacing:.05em;">Profil Coach</h3>
      <button onclick="closeProfileModal()" style="font-size:1.4rem;color:var(--clr-text-muted);background:none;border:none;cursor:pointer">✕</button>
    </div>

    <!-- Avatar -->
    <div style="display:flex;align-items:center;gap:1.5rem;padding:1.5rem;background:var(--clr-surface-2);border-radius:var(--radius-md);margin-bottom:1.5rem;border:1px solid var(--clr-border)">
      <div class="profile-avatar-wrap">
        <?php if($avatarUrl):?>
        <img src="<?= $avatarUrl ?>" alt="avatar" id="preview-img">
        <?php else:?>
        <div class="profile-avatar-big" id="preview-initials"><?= strtoupper(mb_substr($user['prenom'],0,1)) ?></div>
        <?php endif;?>
        <label class="avatar-edit-btn" for="avatar-input" title="Changer la photo">📷</label>
      </div>
      <div>
        <div style="font-weight:900;font-size:1.2rem;text-transform:uppercase;"><?= htmlspecialchars($user['prenom'].' '.$user['nom']) ?></div>
        <div class="text-sm" style="color:var(--clr-info);font-weight:700;letter-spacing:.1em;margin-bottom:.5rem;"><?= strtoupper($user['typeUtilisateur']) ?></div>
        <form method="POST" action="../../api/update_profile.php" enctype="multipart/form-data" id="avatar-form">
          <input type="hidden" name="action" value="upload_avatar">
          <input type="file" id="avatar-input" name="avatar" accept="image/*" style="display:none" onchange="document.getElementById('avatar-form').submit()">
          <span class="text-sm" style="color:var(--clr-text-muted)">JPG, PNG, WEBP · Max 3 Mo</span>
        </form>
      </div>
    </div>

    <!-- Tabs -->
    <div class="tab-nav">
      <button class="tab-btn active" onclick="switchTabProfile('info',this)">Compte</button>
      <button class="tab-btn" onclick="switchTabProfile('password',this)">Sécurité</button>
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
          <button type="submit" class="btn btn-primary btn-full mt-2">Enregistrer les Données</button>
        </div>
      </form>
    </div>

    <!-- Tab: Password -->
    <div class="tab-pane" id="tab-password">
      <form method="POST" action="../../api/update_profile.php">
        <input type="hidden" name="action" value="change_password">
        <div class="flex flex-col gap-3">
          <div class="form-group"><label class="form-label">Mot de passe Actuel</label><input class="form-input" type="password" name="currentPassword" required></div>
          <div class="form-group"><label class="form-label">Nouveau Mot de passe</label><input class="form-input" type="password" name="newPassword" minlength="8" required></div>
          <div class="form-group"><label class="form-label">Confirmer le Nouveau Mot de passe</label><input class="form-input" type="password" name="confirmPassword" minlength="8" required></div>
          <button type="submit" class="btn btn-primary btn-full mt-2">Mettre à Jour la Sécurité</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
// SPA Navigation logic
function updateView() {
    let hash = window.location.hash || '#home';
    document.querySelectorAll('.view-section').forEach(el => el.classList.remove('active'));
    document.querySelectorAll('.nav-item').forEach(el => el.classList.remove('active'));
    
    let target = document.querySelector(hash.replace('?','_')); // quick fix if query params in hash
    let viewId = hash.replace('#','').split('?')[0];
    
    let viewEl = document.getElementById('view-' + viewId);
    if(viewEl) viewEl.classList.add('active');
    else document.getElementById('view-home').classList.add('active');
    
    let navEl = document.querySelector(`.nav-item[data-view="${viewId}"]`);
    if(navEl) navEl.classList.add('active');

    // scroll chat to bottom if messages view
    if(viewId === 'messages') {
        const chatScroll = document.getElementById('chat-scroll');
        if(chatScroll) chatScroll.scrollTop = chatScroll.scrollHeight;
    }
}
window.addEventListener('hashchange', updateView);
window.addEventListener('DOMContentLoaded', updateView);

// Modals
function openProfileModal(){ document.getElementById('modal-profile').classList.add('open'); }
function closeProfileModal(){ document.getElementById('modal-profile').classList.remove('open'); }
document.querySelectorAll('.modal-overlay').forEach(o=>{
  o.addEventListener('click',function(e){if(e.target===this) { this.classList.remove('open'); }});
});

function switchTabProfile(id, btn){
  document.querySelectorAll('.tab-pane').forEach(p=>p.classList.remove('active'));
  document.querySelectorAll('.tab-btn').forEach(b=>b.classList.remove('active'));
  document.getElementById('tab-'+id).classList.add('active');
  if(btn) btn.classList.add('active');
}

<?php if($flash && strpos($flash['message'],'profil')!==false || $flash && strpos($flash['message'],'Mot de passe')!==false): ?>
window.addEventListener('load', function(){ openProfileModal(); });
<?php endif;?>
</script>
</body>
</html>
