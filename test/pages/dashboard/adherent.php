<?php
require_once '../../includes/auth.php';
requireRole('adherent');
$user = getCurrentUser();
$db   = getDB();
$uid  = $_SESSION['user_id'];

// --- ACTIONS POST ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'send_message') {
        $dest = (int)$_POST['idDestinataire'];
        $contenu = sanitize($_POST['contenu']);
        if($contenu && $dest) {
             $db->prepare("INSERT INTO message (contenu, idExpediteur, idDestinataire) VALUES (?,?,?)")->execute([$contenu, $uid, $dest]);
        }
        header("Location: adherent.php?chat_id=$dest#messages"); exit;
    }
}

// --- FETCH DATA ---
$sportif = $db->prepare("SELECT * FROM sportif WHERE idSportif = ?");
$sportif->execute([$uid]); $sportif = $sportif->fetch();

$suivis = $db->prepare("SELECT * FROM suivi WHERE idSportif = ? ORDER BY dateSuivi DESC LIMIT 10");
$suivis->execute([$uid]); $suivis = $suivis->fetchAll();

$reco = $db->prepare("SELECT r.*, p.titre, p.difficulte, p.duree, p.idProgramme, p.idCoach FROM recommandation r LEFT JOIN programme p ON r.idProgramme=p.idProgramme WHERE r.idSportif=? ORDER BY r.dateRecommandation DESC LIMIT 1");
$reco->execute([$uid]); $reco = $reco->fetch();

$demande = $db->prepare("SELECT * FROM demande_coach WHERE idUtilisateur = ? ORDER BY dateEnvoi DESC LIMIT 1");
$demande->execute([$uid]); $demande = $demande->fetch();

$msgs = $db->prepare("SELECT COUNT(*) FROM message WHERE idDestinataire = ? AND lu = 0");
$msgs->execute([$uid]); $unread = $msgs->fetchColumn();

// Progress Calculation
$flash = getFlash();
$imc = null;
if ($sportif && $sportif['taille'] > 0) $imc = $sportif['poids'] / pow($sportif['taille']/100, 2);
$progress = 0;
if (count($suivis) > 1) {
    $first = end($suivis); $last = reset($suivis);
    $progress = round($last['poidsActuel'] - $first['poidsActuel'], 1); // Negative is weight loss
}
$avatarUrl = $user['photo'] ? BASE_URL.'/assets/uploads/avatars/'.htmlspecialchars($user['photo']) : null;

// Chart Data Preparation
$chartData = array_reverse($suivis);
$chartLabels = array_map(function($s) { return date('d/m', strtotime($s['dateSuivi'])); }, $chartData);
$chartWeights = array_map(function($s) { return $s['poidsActuel']; }, $chartData);
$chartLabelsJson = json_encode(array_values($chartLabels));
$chartWeightsJson = json_encode(array_values($chartWeights));

// Motivational messages
$motivationQuotes = [
    "Le succès n'est pas final, l'échec n'est pas fatal : c'est le courage de continuer qui compte.",
    "La discipline est le pont entre les objectifs et les réalisations.",
    "La douleur que vous ressentez aujourd'hui sera la force que vous ressentirez demain.",
    "N'abandonnez jamais. Les grandes choses prennent du temps."
];
$randomQuote = $motivationQuotes[array_rand($motivationQuotes)];

// Program Exercises
$exercices = [];
$myCoach = null;
if ($reco && $reco['idProgramme']) {
    $stmtEx = $db->prepare("SELECT * FROM exercice WHERE idProgramme = ? ORDER BY idExercice ASC");
    $stmtEx->execute([$reco['idProgramme']]);
    $exercices = $stmtEx->fetchAll();

    // Fetch my coach
    $cStmt = $db->prepare("SELECT u.idUtilisateur, u.nom, u.prenom, u.photo, c.specialite FROM coach c JOIN utilisateur u ON c.idCoach = u.idUtilisateur WHERE c.idCoach = ?");
    $cStmt->execute([$reco['idCoach']]);
    $myCoach = $cStmt->fetch();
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

// Make sure myCoach is in the conversations list even if no messages yet
if ($myCoach) {
    $found = false;
    foreach($conversations as $c) {
        if ($c['idUtilisateur'] == $myCoach['idUtilisateur']) $found = true;
    }
    if (!$found) {
        $conversations[] = [
            'idUtilisateur' => $myCoach['idUtilisateur'],
            'nom' => $myCoach['nom'],
            'prenom' => $myCoach['prenom'],
            'photo' => $myCoach['photo'],
            'lastMsgDate' => date('Y-m-d H:i:s'),
            'unread' => 0
        ];
    }
}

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
    return '<a href="'.htmlspecialchars($url).'" target="_blank" class="btn btn-outline btn-sm" style="width:100%;text-align:center">Voir la vidéo</a>';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>MOMENTUM – Mon Espace</title>
<link rel="stylesheet" href="../../assets/css/style.css">
<style>
.profile-avatar-wrap{position:relative;display:inline-block;}
.profile-avatar-wrap img,.profile-avatar-big{width:90px;height:90px;border-radius:50%;object-fit:cover;border:3px solid var(--clr-accent);background:var(--clr-surface-3);display:flex;align-items:center;justify-content:center;font-size:2rem;font-weight:900;color:var(--clr-accent);}
.avatar-edit-btn{position:absolute;bottom:0;right:0;background:var(--clr-accent);color:#000;border-radius:50%;width:26px;height:26px;display:flex;align-items:center;justify-content:center;font-size:.85rem;border:2px solid var(--clr-surface);cursor:pointer;transition:var(--transition);}
.avatar-edit-btn:hover{background:var(--clr-primary-light);}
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
  background: linear-gradient(135deg, var(--clr-accent) 0%, #ffffff 100%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  display: inline-block;
}

/* SPA Views */
.view-section { display: none; }
.view-section.active { display: block; animation: fadeIn .3s ease; }
@keyframes fadeIn { from{opacity:0;transform:translateY(10px)} to{opacity:1;transform:translateY(0)} }

/* Chat UI */
.chat-layout { display: grid; grid-template-columns: 300px 1fr; gap: 1rem; height: calc(100vh - 150px); }
.chat-sidebar { background: var(--clr-surface-2); border: 1px solid var(--clr-border); border-radius: var(--radius-lg); display: flex; flex-direction: column; overflow: hidden; }
.chat-sidebar-header { padding: 1.5rem; border-bottom: 1px solid var(--clr-border); font-weight: 900; font-size: 1.1rem; }
.chat-list { flex: 1; overflow-y: auto; }
.chat-contact { padding: 1rem; display: flex; align-items: center; gap: 1rem; border-bottom: 1px solid var(--clr-border-light); cursor: pointer; transition: background .2s; text-decoration: none; color: var(--clr-text); }
.chat-contact:hover { background: var(--clr-surface-3); }
.chat-contact.active { background: rgba(200, 255, 0, 0.1); border-left: 3px solid var(--clr-accent); }
.chat-contact-avatar { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; background: var(--clr-accent); color: #000; display: flex; align-items: center; justify-content: center; font-weight: bold; }
.chat-contact-info { flex: 1; overflow: hidden; }
.chat-contact-name { font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.chat-contact-date { font-size: .75rem; color: var(--clr-text-muted); }

.chat-main { background: var(--clr-surface); border: 1px solid var(--clr-border); border-radius: var(--radius-lg); display: flex; flex-direction: column; overflow: hidden; position: relative; }
.chat-header { padding: 1.5rem; border-bottom: 1px solid var(--clr-border); background: var(--clr-surface-2); display: flex; align-items: center; gap: 1rem; }
.chat-messages { flex: 1; overflow-y: auto; padding: 1.5rem; display: flex; flex-direction: column; gap: 1rem; }
.chat-bubble { max-width: 70%; padding: 1rem; border-radius: var(--radius-md); line-height: 1.5; position: relative; }
.chat-bubble.received { background: var(--clr-surface-2); align-self: flex-start; border-bottom-left-radius: 0; }
.chat-bubble.sent { background: var(--clr-accent); color: #000; align-self: flex-end; border-bottom-right-radius: 0; }
.chat-time { font-size: .7rem; opacity: .7; margin-top: .5rem; text-align: right; }
.chat-input-area { padding: 1rem; border-top: 1px solid var(--clr-border); background: var(--clr-surface-2); }
.chat-input-form { display: flex; gap: .5rem; }
.chat-input { flex: 1; background: var(--clr-bg); border: 1px solid var(--clr-border); border-radius: var(--radius-md); padding: .8rem 1rem; color: var(--clr-text); }
.chat-input:focus { outline: none; border-color: var(--clr-accent); }

/* Exercice Cards */
.ex-card { background: var(--clr-surface-2); border: 1px solid var(--clr-border); border-radius: var(--radius-md); overflow: hidden; display: flex; flex-direction: column; }
.ex-header { padding: 1rem; border-bottom: 1px solid var(--clr-border); display: flex; justify-content: space-between; align-items: center; background: rgba(0,0,0,0.2); }
.ex-body { padding: 1rem; flex: 1; display: flex; flex-direction: column; gap: 1rem; }

/* Timeline for Suivi */
.timeline { position: relative; padding-left: 2rem; margin-top: 1.5rem; }
.timeline::before { content: ''; position: absolute; left: 7px; top: 0; bottom: 0; width: 2px; background: var(--clr-border); }
.timeline-item { position: relative; margin-bottom: 1.5rem; background: var(--clr-surface-2); border: 1px solid var(--clr-border); border-radius: var(--radius-md); padding: 1.2rem; transition: transform .2s ease, box-shadow .2s ease; }
.timeline-item:hover { transform: translateX(5px); box-shadow: 0 4px 12px rgba(0,0,0,.2); border-color: var(--clr-accent); }
.timeline-item::before { content: ''; position: absolute; left: -2rem; top: 1.5rem; width: 16px; height: 16px; border-radius: 50%; background: var(--clr-surface); border: 3px solid var(--clr-accent); z-index: 1; }
.timeline-header { display: flex; justify-content: space-between; margin-bottom: .8rem; align-items: center; }
.timeline-date { font-size: .8rem; color: var(--clr-text-muted); font-weight: 700; text-transform: uppercase; letter-spacing: .05em; }
.glow-text { text-shadow: 0 0 15px rgba(204,255,0,0.4); }
</style>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
    <a href="#home" class="nav-item" data-view="home"><span class="nav-icon">📊</span> Tableau de bord</a>
    <a href="#programme" class="nav-item" data-view="programme"><span class="nav-icon">📋</span> Mon Programme</a>
    <a href="#messages" class="nav-item" data-view="messages">
      <span class="nav-icon">💬</span> Messagerie
      <?php if($unread>0):?><span class="nav-badge"><?= $unread ?></span><?php endif;?>
    </a>
    <span class="nav-section-label">Évolution</span>
    <a href="../auth/coach_request.php" class="nav-item"><span class="nav-icon">🎯</span> Devenir Coach</a>
    <a href="../auth/logout.php" class="nav-item" style="margin-top:auto;color:var(--clr-danger)"><span class="nav-icon">🚪</span> Déconnexion</a>
  </nav>
  <div class="sidebar-footer">
    <div class="user-info" style="cursor:pointer" onclick="openProfileModal()" title="Modifier mon profil">
      <?php if($avatarUrl):?>
      <img src="<?= $avatarUrl ?>" alt="avatar" style="width:34px;height:34px;border-radius:50%;object-fit:cover;border:2px solid var(--clr-accent);">
      <?php else:?>
      <div class="user-avatar" style="background:var(--clr-accent);color:#000;"><?= strtoupper(mb_substr($user['prenom'],0,1)) ?></div>
      <?php endif;?>
      <div>
        <div class="user-name"><?= htmlspecialchars($user['prenom'].' '.$user['nom']) ?></div>
        <div class="user-role" style="color:var(--clr-accent);">ATHLÈTE</div>
      </div>
    </div>
  </div>
</aside>

<main class="main-content">
  <div class="topbar">
    <div class="topbar-search">
      <span class="topbar-search-icon">🔍</span>
      <input type="text" placeholder="Rechercher des données...">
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
          <div class="topbar-user-role" style="color:var(--clr-accent);">ATHLÈTE</div>
        </div>
        <div class="user-avatar" style="width:28px;height:28px;font-size:.7rem;background:var(--clr-accent);color:#000;"><?= strtoupper(mb_substr($user['prenom'],0,1)) ?></div>
      </div>
    </div>
  </div>

  <div class="page-content animate-fade">
    <?php if($flash):?>
    <div class="alert alert-<?= $flash['type'] ?> mb-3"><?= htmlspecialchars($flash['message']) ?></div>
    <?php endif;?>

    <!-- VIEW: HOME -->
    <div id="view-home" class="view-section active">
        <?php if($demande && $demande['statut']==='en_attente'):?>
        <div class="alert alert-warning mb-3">⏳ Demande de rôle coach en attente d'examen.</div>
        <?php elseif($demande && $demande['statut']==='refuse'):?>
        <div class="alert alert-danger mb-3">❌ Demande de rôle coach refusée. <?= $demande['commentaireAdmin']?'Raison : '.htmlspecialchars($demande['commentaireAdmin']):'' ?></div>
        <?php endif;?>

        <div class="dashboard-hero">
          <div>
            <div class="hero-greeting">Bonjour, <span><?= htmlspecialchars($user['prenom']) ?></span>.</div>
            <p class="text-muted text-sm" style="max-width:400px;line-height:1.6;margin-bottom:1.5rem;">
              "<?= $randomQuote ?>"<br>
              <span style="color:var(--clr-text); font-weight: 600; margin-top: 0.5rem; display: block;">Continuez sur votre lancée, enregistrez votre progression d'aujourd'hui !</span>
            </p>
            <div class="flex gap-2">
              <button class="btn btn-primary" onclick="document.getElementById('suivi-form').classList.remove('hidden'); document.getElementById('suivi-form').scrollIntoView({behavior: 'smooth'})">Faire le bilan quotidien</button>
              <button class="btn btn-outline" onclick="location.hash='programme'">Voir le programme complet</button>
            </div>
          </div>
          <div style="text-align:right;">
            <div class="glow-text" style="font-size:4.5rem;color:var(--clr-accent);font-weight:900;line-height:1; position: relative; animation: pulse 2s infinite;">
               🔥
               <?php if(count($suivis) > 0): ?>
               <div style="position: absolute; bottom: -15px; right: -10px; font-size: 1.1rem; background: var(--clr-accent); color: #000; padding: 0.3rem 0.8rem; border-radius: var(--radius-lg); font-weight: 900; box-shadow: 0 4px 15px rgba(204,255,0,0.4); transform: rotate(-5deg);">
                 <?= count($suivis) ?> SESSIONS
               </div>
               <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Stat Cards -->
        <div class="grid-4 mb-4">
          <div class="stat-card">
            <div class="stat-icon green">⚖️</div>
            <div>
              <div class="stat-value"><?= $sportif?$sportif['poids']:'--' ?> <small style="font-size:1rem;color:var(--clr-text-muted)">kg</small></div>
              <div class="stat-label">Poids Actuel</div>
            </div>
          </div>
          <div class="stat-card">
            <div class="stat-icon blue">📏</div>
            <div>
              <div class="stat-value"><?= $imc?number_format($imc,1):'--' ?></div>
              <div class="stat-label">Score IMC</div>
            </div>
          </div>
          <div class="stat-card">
            <div class="stat-icon lime">🎯</div>
            <div>
              <div class="stat-value"><?= count($suivis) ?></div>
              <div class="stat-label">Total Sessions</div>
            </div>
          </div>
          <div class="stat-card">
            <div class="stat-icon purple">📈</div>
            <div>
              <div class="stat-value"><?= $progress ?> <small style="font-size:1rem;color:var(--clr-text-muted)">kg</small></div>
              <div class="stat-label">Variation Nette</div>
            </div>
          </div>
        </div>

        <div class="grid-2 gap-4">
          <!-- Profil Physique -->
          <div class="card">
            <div class="section-header">
              <div>
                <div class="section-tag">MÉTRIQUES</div>
                <h3 class="section-title">Profil Physique</h3>
              </div>
              <button class="btn btn-outline btn-sm" onclick="openProfileModal('physique')">METTRE À JOUR</button>
            </div>
            
            <?php if($sportif):?>
            <div class="flex flex-col gap-3">
              <div class="flex justify-between" style="border-bottom:1px solid var(--clr-border);padding-bottom:.8rem"><span class="text-muted text-sm" style="text-transform:uppercase;letter-spacing:.05em">Taille</span><strong><?= $sportif['taille'] ?> cm</strong></div>
              <div class="flex justify-between" style="border-bottom:1px solid var(--clr-border);padding-bottom:.8rem"><span class="text-muted text-sm" style="text-transform:uppercase;letter-spacing:.05em">Poids</span><strong><?= $sportif['poids'] ?> kg</strong></div>
              <div class="flex justify-between" style="border-bottom:1px solid var(--clr-border);padding-bottom:.8rem"><span class="text-muted text-sm" style="text-transform:uppercase;letter-spacing:.05em">Âge</span><strong><?= $sportif['age'] ?> ans</strong></div>
              <div class="flex justify-between" style="border-bottom:1px solid var(--clr-border);padding-bottom:.8rem"><span class="text-muted text-sm" style="text-transform:uppercase;letter-spacing:.05em">Niveau</span><span class="badge badge-primary"><?= ucfirst($sportif['niveauActivite']) ?></span></div>
              <div class="flex justify-between"><span class="text-muted text-sm" style="text-transform:uppercase;letter-spacing:.05em">Objectif Principal</span><strong><?= htmlspecialchars($sportif['objectif']??'Non défini') ?></strong></div>
            </div>
            <?php if($imc): $pct=max(5,min(95,($imc-10)/30*100)); if($imc<18.5)$c='#0099ff';elseif($imc<25)$c='#00cc66';elseif($imc<30)$c='#ffaa00';else $c='#ff4444';?>
            <div class="mt-4" style="background:var(--clr-surface-2);padding:1rem;border-radius:var(--radius-md);">
              <div class="flex justify-between mb-2">
                <span class="text-sm font-bold" style="color:var(--clr-text-muted);text-transform:uppercase;letter-spacing:.05em">INDICE IMC</span>
                <span style="font-weight:900;font-size:1.2rem;color:<?= $c ?>"><?= number_format($imc,1) ?></span>
              </div>
              <div style="position:relative;height:6px"><div class="imc-bar" style="position:absolute;inset:0"></div><div class="imc-cursor" style="left:calc(<?= $pct ?>% - 8px)"></div></div>
            </div>
            <?php endif;?>
            <?php else:?>
            <div style="text-align:center;padding:2rem;color:var(--clr-text-muted);background:var(--clr-surface-2);border-radius:var(--radius-md);">
              <div style="font-size:2rem;margin-bottom:.5rem">📊</div>
              <p class="mb-3 text-sm">Profil physique incomplet. Prédictions IA désactivées.</p>
              <button class="btn btn-primary btn-sm" onclick="openProfileModal('physique')">Compléter le profil</button>
            </div>
            <?php endif;?>
          </div>

          <div class="flex flex-col gap-4">
            <!-- Programme Recommandé -->
            <div class="card">
              <div class="section-header">
                <div>
                  <div class="section-tag">MOTEUR IA</div>
                  <h3 class="section-title">Protocole Recommandé</h3>
                </div>
              </div>
              <?php if($reco && $reco['titre']):?>
              <div style="background:rgba(200,255,0,.05);border-radius:var(--radius-md);padding:1.5rem;border:1px solid rgba(200,255,0,.15)">
                <div style="font-size:1.2rem;font-weight:900;margin-bottom:.6rem;text-transform:uppercase;"><?= htmlspecialchars($reco['titre']) ?></div>
                <div class="flex gap-2 mb-3">
                  <span class="badge badge-primary"><?= htmlspecialchars($reco['difficulte']) ?></span>
                  <span class="badge badge-success">Correspondance : <?= $reco['score'] ?>/10</span>
                </div>
                <button class="btn btn-outline btn-full btn-sm" onclick="location.hash='programme'">Ouvrir le Programme →</button>
              </div>
              <?php else:?>
              <div style="text-align:center;padding:2rem;color:var(--clr-text-muted);background:var(--clr-surface-2);border-radius:var(--radius-md);">
                <div style="font-size:2rem;margin-bottom:.8rem">🤖</div>
                <p class="text-sm">Calcul de la trajectoire optimale... Mettez à jour votre profil physique pour déclencher le moteur IA.</p>
              </div>
              <?php endif;?>
            </div>

            <!-- Coach CTA -->
            <div class="card" style="background:linear-gradient(135deg, rgba(200,255,0,.08) 0%, rgba(200,255,0,.02) 100%);border:1px solid rgba(200,255,0,.2)">
              <h3 style="font-size:1rem;margin-bottom:.5rem;text-transform:uppercase;font-weight:800;letter-spacing:.05em;">Êtes-vous un Coach ?</h3>
              <p class="text-muted text-sm mb-3">Soumettez vos qualifications pour rejoindre notre réseau de coachs d'élite.</p>
              <?php if(!$demande || $demande['statut']==='refuse'):?>
              <a href="../auth/coach_request.php" class="btn btn-primary btn-sm">Postuler Maintenant</a>
              <?php else:?><span class="badge badge-warning">Candidature en cours d'examen</span><?php endif;?>
            </div>
          </div>
        </div>

        <!-- Suivi -->
        <div class="card mt-4" id="suivi">
          <div class="section-header">
            <div>
              <div class="section-tag">DONNÉES DE PERFORMANCE</div>
              <h3 class="section-title">Évolution et Journal</h3>
            </div>
            <button class="btn btn-primary btn-sm" onclick="document.getElementById('suivi-form').classList.toggle('hidden')">+ ENREGISTRER UNE SESSION</button>
          </div>
          
          <div id="suivi-form" class="hidden mb-4" style="background:var(--clr-surface-2);border-radius:var(--radius-md);padding:1.5rem;border:1px solid var(--clr-border); box-shadow: 0 4px 15px rgba(0,0,0,0.3); transform: scale(0.98); animation: scaleIn 0.3s forwards;">
            <style>@keyframes scaleIn { to { transform: scale(1); } }</style>
            <h4 style="margin-bottom:1rem;font-size:.9rem;text-transform:uppercase;color:var(--clr-text); display: flex; align-items: center; gap: 0.5rem;">
              <span style="color:var(--clr-accent)">✨</span> Nouvelle Victoire
            </h4>
            <form method="POST" action="../../api/add_suivi.php">
              <div class="grid-3 gap-3">
                <div class="form-group"><label class="form-label">Poids Corporel (kg)</label><input class="form-input" type="number" step="0.1" name="poidsActuel" placeholder="70.5" required></div>
                <div class="form-group"><label class="form-label">Métrique de Performance</label><input class="form-input" type="text" name="performance" placeholder="Ex: 5km en 25min, Squat 100kg..."></div>
                <div class="form-group"><label class="form-label">Objectif Atteint ?</label>
                  <select class="form-select" name="objectifAtteint">
                    <option value="1">🏆 Oui, objectif écrasé !</option>
                    <option value="0">💪 Pas encore, mais je m'en approche</option>
                  </select>
                </div>
              </div>
              <div class="flex gap-2 mt-3 pt-3" style="border-top:1px solid var(--clr-border);">
                <button type="submit" class="btn btn-primary btn-sm">Enregistrer et Continuer 🔥</button>
                <button type="button" class="btn btn-ghost btn-sm" onclick="document.getElementById('suivi-form').classList.add('hidden')">Annuler</button>
              </div>
            </form>
          </div>

          <?php if(count($suivis) > 1): ?>
          <div style="margin-bottom: 2rem; padding: 1.5rem; background: var(--clr-surface-2); border-radius: var(--radius-md); border: 1px solid var(--clr-border);">
             <h4 style="font-size:.8rem; text-transform:uppercase; color:var(--clr-text-muted); margin-bottom: 1rem; letter-spacing: .05em;">Graphique d'Évolution (Poids)</h4>
             <canvas id="weightChart" style="max-height: 250px;"></canvas>
          </div>
          <?php endif; ?>
          
          <?php if(empty($suivis)):?>
          <div style="text-align:center;padding:3rem;color:var(--clr-text-muted);background:var(--clr-surface-2);border-radius:var(--radius-md);">
            <div style="font-size:2.5rem;margin-bottom:1rem;color:var(--clr-border-light);">🚀</div>
            <p style="font-size: 1.1rem; color: #fff; margin-bottom: 0.5rem;">C'est le moment de briller !</p>
            <p>Enregistrez votre première session pour commencer à tracer votre évolution.</p>
            <button class="btn btn-primary mt-3" onclick="document.getElementById('suivi-form').classList.remove('hidden')">Commencer maintenant</button>
          </div>
          <?php else:?>
          <div class="timeline">
            <?php foreach($suivis as $s):?>
            <div class="timeline-item">
               <div class="timeline-header">
                 <div class="timeline-date"><?= date('d M Y - H:i',strtotime($s['dateSuivi'])) ?></div>
                 <div>
                   <?= $s['objectifAtteint']?'<span class="badge badge-primary" style="background:rgba(200,255,0,0.1);color:var(--clr-accent);border:1px solid var(--clr-accent)">🏆 Victoire</span>':'<span class="badge badge-surface">💪 Effort Construit</span>' ?>
                 </div>
               </div>
               <div class="flex items-center gap-4">
                 <div>
                   <div style="font-size: .75rem; color: var(--clr-text-muted); text-transform: uppercase;">Poids</div>
                   <div style="font-size: 1.2rem; font-weight: 900; color: #fff;"><?= $s['poidsActuel'] ?> <small style="font-size: .8rem; color: var(--clr-text-muted)">kg</small></div>
                 </div>
                 <?php if(!empty($s['performance'])): ?>
                 <div style="width: 1px; height: 30px; background: var(--clr-border);"></div>
                 <div>
                   <div style="font-size: .75rem; color: var(--clr-text-muted); text-transform: uppercase;">Performance du jour</div>
                   <div style="font-size: 1rem; font-weight: 600; color: var(--clr-info);"><?= htmlspecialchars($s['performance']) ?></div>
                 </div>
                 <?php endif; ?>
               </div>
            </div>
            <?php endforeach;?>
          </div>
          <?php endif;?>
        </div>
    </div>

    <!-- VIEW: PROGRAMME -->
    <div id="view-programme" class="view-section">
      <?php if(!$reco || !$reco['idProgramme']): ?>
        <div style="text-align:center;padding:4rem 2rem;color:var(--clr-text-muted);background:var(--clr-surface-2);border-radius:var(--radius-md);border:1px dashed var(--clr-border);">
            <div style="font-size:3rem;margin-bottom:1rem">🔲</div>
            <h3 style="color:#fff;margin-bottom:.5rem;">Aucun programme assigné</h3>
            <p style="max-width:400px;margin:0 auto">Veuillez compléter votre profil physique pour que notre IA vous assigne le programme optimal, ou contactez un coach.</p>
        </div>
      <?php else: ?>
        <div class="dashboard-hero" style="padding:1.5rem;margin-bottom:1.5rem;border-color:var(--clr-accent);">
            <div>
                <div class="section-tag" style="color:var(--clr-accent)">PROGRAMME ACTIF</div>
                <h2 style="font-size:1.8rem;font-weight:900;text-transform:uppercase;margin:.5rem 0"><?= htmlspecialchars($reco['titre']) ?></h2>
                <div class="flex gap-2 mt-2">
                    <span class="badge badge-info"><?= $reco['duree'] ?> Jours</span>
                    <span class="badge badge-<?= $reco['difficulte']=='difficile'?'danger':($reco['difficulte']=='moyen'?'warning':'success') ?>"><?= strtoupper($reco['difficulte']) ?></span>
                </div>
            </div>
            <?php if($myCoach): ?>
            <div style="background:rgba(255,255,255,.05);padding:1rem;border-radius:var(--radius-md);display:flex;align-items:center;gap:1rem;">
                <div class="user-avatar" style="width:40px;height:40px;font-size:1rem;background:var(--clr-info);color:#fff;">
                    <?= $myCoach['photo'] ? '<img src="'.BASE_URL.'/assets/uploads/avatars/'.$myCoach['photo'].'" style="width:100%;height:100%;border-radius:50%;object-fit:cover">' : strtoupper(substr($myCoach['prenom'],0,1)) ?>
                </div>
                <div>
                    <div style="font-size:.7rem;text-transform:uppercase;letter-spacing:.05em;color:var(--clr-text-muted)">Conçu par</div>
                    <div style="font-weight:700"><?= htmlspecialchars($myCoach['prenom'].' '.$myCoach['nom']) ?></div>
                </div>
                <a href="adherent.php?chat_id=<?= $myCoach['idUtilisateur'] ?>#messages" class="btn btn-outline btn-sm" style="margin-left:1rem">Contacter</a>
            </div>
            <?php endif; ?>
        </div>

        <?php if(empty($exercices)): ?>
            <div style="text-align:center;padding:3rem;color:var(--clr-text-muted);background:var(--clr-surface-2);border-radius:var(--radius-md);border:1px dashed var(--clr-border)">
                <div style="font-size:2rem;margin-bottom:1rem">🔲</div>
                <p>Ce programme ne contient aucun exercice pour le moment.</p>
            </div>
        <?php else: ?>
            <div class="grid-2 gap-4">
                <?php foreach($exercices as $i => $ex): ?>
                <div class="ex-card">
                    <div class="ex-header">
                        <strong style="text-transform:uppercase;letter-spacing:.05em;color:var(--clr-accent)">Ex. <?= $i+1 ?> : <?= htmlspecialchars($ex['nom']) ?></strong>
                        <div class="flex gap-2">
                            <span class="badge badge-surface">⏱ <?= $ex['duree'] ?> min</span>
                            <span class="badge badge-surface">🔁 <?= $ex['repetitions'] ?> Reps</span>
                        </div>
                    </div>
                    <div class="ex-body">
                        <?php if($ex['videoUrl']): ?>
                            <div style="margin-bottom:1rem">
                                <?= embedVideo($ex['videoUrl']) ?>
                            </div>
                        <?php endif; ?>
                        <div style="flex:1">
                            <p class="text-sm" style="line-height:1.6;color:var(--clr-text)"><?= nl2br(htmlspecialchars($ex['description'])) ?></p>
                        </div>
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
                        <div style="padding:1.5rem;text-align:center;color:var(--clr-text-muted);font-size:.9rem">Aucune conversation active. Complétez votre profil pour obtenir un programme et contacter un coach.</div>
                    <?php else: ?>
                        <?php foreach($conversations as $c): ?>
                            <a href="adherent.php?chat_id=<?= $c['idUtilisateur'] ?>#messages" class="chat-contact <?= (isset($_GET['chat_id']) && $_GET['chat_id']==$c['idUtilisateur']) ? 'active' : '' ?>">
                                <?php if($c['photo']): ?>
                                    <img src="<?= BASE_URL.'/assets/uploads/avatars/'.$c['photo'] ?>" class="chat-contact-avatar" style="background:var(--clr-info);color:#fff">
                                <?php else: ?>
                                    <div class="chat-contact-avatar" style="background:var(--clr-info);color:#fff"><?= strtoupper(substr($c['prenom'],0,1)) ?></div>
                                <?php endif; ?>
                                <div class="chat-contact-info">
                                    <div class="flex justify-between items-center">
                                        <div class="chat-contact-name"><?= htmlspecialchars($c['prenom'].' '.$c['nom']) ?></div>
                                        <?php if($c['unread']>0): ?><span class="badge badge-danger" style="padding:.1rem .3rem;font-size:.65rem"><?= $c['unread'] ?></span><?php endif; ?>
                                    </div>
                                    <div class="chat-contact-date"><?= $c['lastMsgDate'] ? date('d M, H:i', strtotime($c['lastMsgDate'])) : 'Nouveau' ?></div>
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
                    <div class="chat-header">
                        <?php if($chatUser['photo']): ?>
                            <img src="<?= BASE_URL.'/assets/uploads/avatars/'.$chatUser['photo'] ?>" class="chat-contact-avatar" style="background:var(--clr-info);color:#fff">
                        <?php else: ?>
                            <div class="chat-contact-avatar" style="background:var(--clr-info);color:#fff"><?= strtoupper(substr($chatUser['prenom'],0,1)) ?></div>
                        <?php endif; ?>
                        <div>
                            <div style="font-weight:900;text-transform:uppercase"><?= htmlspecialchars($chatUser['prenom'].' '.$chatUser['nom']) ?></div>
                            <div style="font-size:.75rem;color:var(--clr-info)">Coach Associé</div>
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
                            <div style="text-align:center;color:var(--clr-text-muted);margin-top:2rem;font-size:.85rem">Aucun message précédent. Dites bonjour à votre coach !</div>
                        <?php endif; ?>
                    </div>
                    <div class="chat-input-area">
                        <form method="POST" action="adherent.php" class="chat-input-form">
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

<!-- ═══ MODAL PROFIL ═══ -->
<div class="modal-overlay" id="modal-profile">
  <div class="modal-box modal-box-lg">
    <div class="flex justify-between items-center mb-4">
      <h3 style="font-size:1.2rem;font-weight:900;text-transform:uppercase;letter-spacing:.05em;">Profil Athlète</h3>
      <button onclick="closeProfileModal()" style="font-size:1.4rem;color:var(--clr-text-muted);background:none;border:none;cursor:pointer;transition:color .2s;">✕</button>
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
        <div class="text-accent text-sm" style="font-weight:700;letter-spacing:.1em;margin-bottom:.5rem;">ATHLÈTE</div>
        <form method="POST" action="../../api/update_profile.php" enctype="multipart/form-data" id="avatar-form">
          <input type="hidden" name="action" value="upload_avatar">
          <input type="file" id="avatar-input" name="avatar" accept="image/*" style="display:none" onchange="submitAvatarForm()">
          <span class="text-sm" style="color:var(--clr-text-muted)">JPG, PNG, WEBP · Max 3 Mo</span>
        </form>
      </div>
    </div>

    <!-- Tabs -->
    <div class="tab-nav">
      <button class="tab-btn active" onclick="switchTabProfile('info',this)">Compte</button>
      <button class="tab-btn" onclick="switchTabProfile('physique',this)">Métriques</button>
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

    <!-- Tab: Physique -->
    <div class="tab-pane" id="tab-physique">
      <form method="POST" action="../../api/update_profile.php">
        <input type="hidden" name="action" value="update_sportif">
        <div class="flex flex-col gap-3">
          <div class="grid-3">
            <div class="form-group"><label class="form-label">Âge</label><input class="form-input" type="number" name="age" min="10" max="100" value="<?= $sportif['age']??'' ?>" required></div>
            <div class="form-group"><label class="form-label">Poids (kg)</label><input class="form-input" type="number" step="0.1" name="poids" value="<?= $sportif['poids']??'' ?>" required></div>
            <div class="form-group"><label class="form-label">Taille (cm)</label><input class="form-input" type="number" step="0.1" name="taille" value="<?= $sportif['taille']??'' ?>" required></div>
          </div>
          <div class="grid-2">
            <div class="form-group"><label class="form-label">Sexe Biologique</label>
              <select class="form-select" name="sexe">
                <option value="homme" <?= ($sportif['sexe']??'')==='homme'?'selected':'' ?>>Homme</option>
                <option value="femme" <?= ($sportif['sexe']??'')==='femme'?'selected':'' ?>>Femme</option>
              </select>
            </div>
            <div class="form-group"><label class="form-label">Niveau d'Activité</label>
              <select class="form-select" name="niveauActivite">
                <option value="débutant" <?= ($sportif['niveauActivite']??'')==='débutant'?'selected':'' ?>>Débutant</option>
                <option value="intermédiaire" <?= ($sportif['niveauActivite']??'')==='intermédiaire'?'selected':'' ?>>Intermédiaire</option>
                <option value="avancé" <?= ($sportif['niveauActivite']??'')==='avancé'?'selected':'' ?>>Avancé</option>
              </select>
            </div>
          </div>
          <div class="form-group"><label class="form-label">Objectif Principal</label><input class="form-input" name="objectif" placeholder="Ex. Perdre 5kg, Courir un marathon..." value="<?= htmlspecialchars($sportif['objectif']??'') ?>"></div>
          <button type="submit" class="btn btn-primary btn-full mt-2">Mettre à Jour les Métriques</button>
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
    
    let target = document.querySelector(hash.replace('?','_')); 
    let viewId = hash.replace('#','').split('?')[0];
    
    let viewEl = document.getElementById('view-' + viewId);
    if(viewEl) viewEl.classList.add('active');
    else document.getElementById('view-home').classList.add('active');
    
    let navEl = document.querySelector(`.nav-item[data-view="${viewId}"]`);
    if(navEl) navEl.classList.add('active');

    if(viewId === 'messages') {
        const chatScroll = document.getElementById('chat-scroll');
        if(chatScroll) chatScroll.scrollTop = chatScroll.scrollHeight;
    }
}
window.addEventListener('hashchange', updateView);
window.addEventListener('DOMContentLoaded', updateView);

function openProfileModal(tab) {
  document.getElementById('modal-profile').classList.add('open');
  if (tab) switchTabProfile(tab, document.querySelector('.tab-btn[onclick*="'+tab+'"]'));
}
function closeProfileModal() { document.getElementById('modal-profile').classList.remove('open'); }
document.getElementById('modal-profile').addEventListener('click', function(e){ if(e.target===this) closeProfileModal(); });

function switchTabProfile(id, btn) {
  document.querySelectorAll('.tab-pane').forEach(p=>p.classList.remove('active'));
  document.querySelectorAll('.tab-btn').forEach(b=>b.classList.remove('active'));
  document.getElementById('tab-'+id).classList.add('active');
  if (btn) btn.classList.add('active');
}
function submitAvatarForm() { document.getElementById('avatar-form').submit(); }

<?php if($flash && strpos($flash['message'],'profil')!==false || $flash && strpos($flash['message'],'Mot de passe')!==false): ?>
window.addEventListener('load', function(){ openProfileModal(); });
<?php endif;?>
if (window.location.hash === '#profile') openProfileModal();

// Chart Initialization
<?php if(count($suivis) > 1): ?>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('weightChart');
    if(ctx) {
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?= $chartLabelsJson ?>,
                datasets: [{
                    label: 'Poids (kg)',
                    data: <?= $chartWeightsJson ?>,
                    borderColor: '#c8ff00',
                    backgroundColor: 'rgba(200, 255, 0, 0.1)',
                    borderWidth: 3,
                    pointBackgroundColor: '#c8ff00',
                    pointBorderColor: '#000',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 7,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: 'rgba(0,0,0,0.8)',
                        titleColor: '#c8ff00',
                        bodyColor: '#fff',
                        borderColor: '#333',
                        borderWidth: 1,
                        padding: 10,
                        displayColors: false,
                    }
                },
                scales: {
                    x: { 
                        grid: { color: 'rgba(255,255,255,0.05)', borderColor: 'transparent' },
                        ticks: { color: 'rgba(255,255,255,0.5)' }
                    },
                    y: { 
                        grid: { color: 'rgba(255,255,255,0.05)', borderColor: 'transparent' },
                        ticks: { color: 'rgba(255,255,255,0.5)' }
                    }
                },
                interaction: {
                    intersect: false,
                    mode: 'index',
                },
            }
        });
    }
});
<?php endif; ?>
</script>
</body>
</html>
