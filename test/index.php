<?php
define('BASE_URL','');
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>MOMENTUM – Elite Performance Platform</title>
<meta name="description" content="La plateforme fitness premium connectant adhérents, coachs et nutritionnistes.">
<link rel="stylesheet" href="assets/css/style.css">
<style>
body{overflow-x:hidden;}

/* ---- Nav ---- */
.pub-nav{
  position:fixed;top:0;left:0;right:0;z-index:100;
  padding:1.2rem 3rem;display:flex;justify-content:space-between;align-items:center;
  background:rgba(14,14,14,.92);backdrop-filter:blur(12px);
  border-bottom:1px solid rgba(255,255,255,.06);
}
.pub-nav .nav-brand{display:flex;align-items:center;}
.pub-nav .nav-brand .logo-brand{font-size:1.3rem;font-weight:900;color:var(--clr-accent);letter-spacing:.1em;}
.pub-nav .nav-links{display:flex;gap:2.5rem;}
.pub-nav .nav-links a{font-size:.75rem;font-weight:700;color:var(--clr-text-muted);text-transform:uppercase;letter-spacing:.08em;transition:var(--transition);}
.pub-nav .nav-links a:hover{color:var(--clr-text);}
.pub-nav .nav-links a.active{color:var(--clr-accent);}
.pub-nav .nav-right{display:flex;align-items:center;gap:1.5rem;}
.pub-nav .nav-right svg{color:var(--clr-text-muted);cursor:pointer;transition:var(--transition);}
.pub-nav .nav-right svg:hover{color:var(--clr-text);}

/* ---- Hero ---- */
.hero-section{
  min-height:100vh;position:relative;overflow:hidden;
  display:flex;align-items:center;
  background:#0a0a0a;
}
.hero-bg-img{
  position:absolute;inset:0;width:100%;height:100%;
  background:url('assets/images/hero_athletes.png') center top/cover no-repeat;
  opacity:0.45;
}
.hero-bg-img::after{
  content:'';position:absolute;inset:0;
  background:linear-gradient(90deg, var(--clr-bg) 0%, transparent 70%), linear-gradient(0deg, var(--clr-bg) 0%, transparent 30%);
}
.hero-content{
  position:relative;z-index:2;
  max-width:1200px;margin:0 auto;padding:0 3rem;
  padding-top:5rem; width:100%;
}
.hero-tag{
  font-size:.7rem;font-weight:800;text-transform:uppercase;letter-spacing:.15em;
  color:var(--clr-accent);margin-bottom:1.2rem;
  display:inline-block; background:rgba(200,255,0,.1); padding:.4rem .8rem; border-radius:4px;
}
.hero-h1{
  font-size:clamp(3.5rem,7vw,6.5rem);font-weight:900;
  line-height:.95;text-transform:uppercase;
  color:#fff;max-width:800px;margin-bottom:1.5rem; letter-spacing:-.02em;
}
.hero-h1 span {
  background: linear-gradient(135deg, var(--clr-accent) 0%, #ffffff 100%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  font-style: italic;
  display: inline-block;
  text-shadow: 0 0 20px rgba(204,255,0,0.3);
}
.hero-p{font-size:1rem;font-weight:500;color:rgba(255,255,255,.7);max-width:450px;line-height:1.7;margin-bottom:2.5rem;}
.hero-btns{display:flex;gap:1.5rem;flex-wrap:wrap;}

/* Stats bar */
.stats-bar{
  background:var(--clr-bg);
  padding:0 3rem; margin-top:-4rem; position:relative; z-index:10;
  display:flex;justify-content:center;gap:1.5rem; max-width:1200px; margin-left:auto; margin-right:auto;
}
.stat-item{
  background:var(--clr-surface);border:1px solid var(--clr-border); border-radius:var(--radius-lg);
  padding:2rem;text-align:center; flex:1; max-width:260px;
}
.stat-num{font-size:2.2rem;font-weight:900;color:var(--clr-accent);}
.stat-lbl{font-size:.75rem;font-weight:700;color:var(--clr-text-muted);text-transform:uppercase;letter-spacing:.08em;margin-top:.4rem;}

/* Programs */
.programs-section{padding:8rem 3rem 6rem;background:var(--clr-bg);}
.programs-inner{max-width:1100px;margin:0 auto;}
.prog-header{display:flex;justify-content:space-between;align-items:flex-end;margin-bottom:2.5rem;}
.prog-header h2{font-size:2rem;font-weight:900;text-transform:uppercase; margin-bottom:.5rem;}
.prog-header p{color:var(--clr-text-muted);font-size:.9rem;}
.prog-explore{font-size:.75rem;font-weight:800;color:var(--clr-accent);text-transform:uppercase;letter-spacing:.1em; display:flex; align-items:center; gap:.5rem;}

.programs-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:1.5rem;}
.prog-card{
  background: rgba(20, 20, 20, 0.6);
  backdrop-filter: blur(20px);
  -webkit-backdrop-filter: blur(20px);
  border: 1px solid var(--clr-border);
  border-radius: var(--radius-xl);
  padding: 2.5rem; transition: var(--transition); position: relative; min-height: 340px;
  display: flex; flex-direction: column; justify-content: flex-end; overflow: hidden;
  box-shadow: 0 10px 30px rgba(0,0,0,0.5);
}
.prog-card:hover{
  border-color: var(--clr-border-light);
  box-shadow: 0 15px 40px rgba(204,255,0,0.15);
  transform: translateY(-5px);
}
.prog-card-bg { position:absolute; inset:0; background-size:cover; background-position:center; opacity:0.4; transition:transform .5s ease; mix-blend-mode: overlay; }
.prog-card:hover .prog-card-bg { transform:scale(1.05); }
.prog-card-content { position:relative; z-index:2; }
.prog-tag{font-size:.65rem;font-weight:800;text-transform:uppercase;letter-spacing:.12em;color:var(--clr-accent);margin-bottom:.8rem;}
.prog-title{font-size:1.6rem;font-weight:900;text-transform:uppercase;margin-bottom:.6rem; line-height:1.1;}
.prog-desc{font-size:.85rem;color:rgba(255,255,255,.7);line-height:1.6; max-width:90%;}

/* Mentor */
.mentor-section{padding:6rem 3rem;background:var(--clr-bg-2);border-top:1px solid var(--clr-border);border-bottom:1px solid var(--clr-border);}
.mentor-inner{max-width:1100px;margin:0 auto;display:grid;grid-template-columns:1fr 1fr;gap:6rem;align-items:center;}
.mentor-visual{position:relative;}
.mentor-visual-img{
  background:var(--clr-surface); border:1px solid var(--clr-border); border-radius:var(--radius-xl);
  overflow:hidden; position:relative; height:450px; display:flex; align-items:flex-end; justify-content:center;
}
.mentor-visual-img img { width:100%; height:100%; object-fit:cover; opacity:0.9; }
.mentor-overlay-card{
  position:absolute; bottom:1.5rem; left:1.5rem; right:1.5rem;
  background:rgba(26,26,26,0.95); backdrop-filter:blur(10px);
  border:1px solid var(--clr-border); border-radius:var(--radius-lg);
  padding:1.2rem; display:flex; align-items:center; gap:1.2rem;
}
.mentor-avatar{width:48px;height:48px;border-radius:50%;background:var(--clr-accent);display:flex;align-items:center;justify-content:center;font-size:1.2rem;font-weight:900;color:#000;}
.mentor-name{font-weight:900;font-size:1.05rem;}
.mentor-spec{font-size:.75rem;color:var(--clr-text-muted);font-weight:600;margin-top:.2rem;}

.mentor-right .section-tag{margin-bottom:1rem;display:inline-block;}
.mentor-right h2{font-size:2.6rem;font-weight:900;text-transform:uppercase;line-height:1.05;margin-bottom:1.5rem;}
.mentor-right p{color:var(--clr-text-muted);font-size:1rem;line-height:1.7;margin-bottom:2.5rem;}
.mentor-features{list-style:none;display:flex;flex-direction:column;gap:1rem;margin-bottom:2.5rem;}
.mentor-features li{display:flex;align-items:center;gap:.8rem;font-size:.95rem;font-weight:500;color:var(--clr-text);}
.mentor-features li svg{color:var(--clr-accent);flex-shrink:0;}

/* Data Driven */
.data-section{padding:8rem 3rem;background:var(--clr-bg);}
.data-inner{max-width:1100px;margin:0 auto;text-align:center;}
.data-inner h2{font-size:2.8rem;font-weight:900;text-transform:uppercase;line-height:1.05;margin:1rem auto 1.5rem;max-width:600px;}
.data-inner p{color:var(--clr-text-muted);font-size:1rem;max-width:550px;margin:0 auto 4rem;}
.data-grid{display:grid;grid-template-columns:1fr 1.5fr;gap:1.5rem; text-align:left;}
.data-card{background:var(--clr-surface);border:1px solid var(--clr-border);border-radius:var(--radius-xl);padding:2.5rem;}
.data-card-label{font-size:1rem;font-weight:800;text-transform:uppercase;letter-spacing:.05em;color:var(--clr-text);margin-bottom:2rem;display:flex;justify-content:space-between;align-items:center;}
.data-card-label .trend{color:var(--clr-accent);font-size:.85rem;display:flex;align-items:center;gap:.3rem;}
.ring-container { position:relative; width:160px; height:160px; margin:0 auto 2rem; }
.ring-svg { transform:rotate(-90deg); width:100%; height:100%; }
.ring-bg { fill:none; stroke:var(--clr-surface-3); stroke-width:12; }
.ring-fill { fill:none; stroke:var(--clr-accent); stroke-width:12; stroke-dasharray: 400; stroke-dashoffset: 60; stroke-linecap:round; }
.ring-text { position:absolute; inset:0; display:flex; flex-direction:column; align-items:center; justify-content:center; }
.ring-val { font-size:2.5rem; font-weight:900; line-height:1; font-style:italic;}
.ring-lbl { font-size:.7rem; color:var(--clr-text-muted); text-transform:uppercase; letter-spacing:.1em; margin-top:.3rem;}
.data-sub{font-size:.85rem;color:var(--clr-text-muted);text-align:center; line-height:1.6;}

.bar-chart-wrap{margin-top:3rem;}
.bar-chart{display:flex;gap:.8rem;align-items:flex-end;height:180px;}
.bar-item{flex:1;background:var(--clr-surface-3);border-radius:4px 4px 0 0;transition:var(--transition); position:relative;}
.bar-item.active{background:var(--clr-accent);}
.bar-lbl{position:absolute;bottom:-25px;left:50%;transform:translateX(-50%);font-size:.65rem;font-weight:700;color:var(--clr-text-muted);text-transform:uppercase;}

/* CTA */
.cta-wrapper{padding:0 3rem 6rem; background:var(--clr-bg);}
.cta-section{
  background:var(--clr-accent); border-radius:var(--radius-xl); padding:5rem;
  max-width:1100px; margin:0 auto; display:grid; grid-template-columns:1fr 1fr; gap:3rem; align-items:center;
}
.cta-section h2{font-size:3.5rem;font-weight:900;text-transform:uppercase;line-height:1.0;color:#000;margin-bottom:1.5rem; letter-spacing:-.02em;}
.cta-section p{font-size:1rem;font-weight:500;color:rgba(0,0,0,.7);margin-bottom:2.5rem; line-height:1.6;}
.btn-dark{background:#000;color:var(--clr-accent);font-weight:900; padding:1.2rem 2.5rem; font-size:1rem;}
.btn-dark:hover{background:#111;transform:translateY(-2px);box-shadow:0 10px 20px rgba(0,0,0,.2);}

/* Footer */
.footer{
  background:var(--clr-bg-2);border-top:1px solid var(--clr-border);
  padding:5rem 3rem 3rem;display:grid;grid-template-columns:2fr 1fr 1fr;gap:4rem; max-width:1200px; margin:0 auto;
}
.footer .logo-brand{font-size:1.4rem;margin-bottom:1rem;}
.footer-desc{font-size:.9rem;color:var(--clr-text-muted);line-height:1.7;max-width:280px;}
.footer-social{display:flex;gap:1rem;margin-top:1.5rem;}
.footer-social a{width:36px;height:36px;border-radius:50%;background:var(--clr-surface);display:flex;align-items:center;justify-content:center;color:var(--clr-text);transition:var(--transition);}
.footer-social a:hover{background:var(--clr-accent);color:#000;}
.footer h5{font-size:.8rem;font-weight:800;text-transform:uppercase;letter-spacing:.1em;color:var(--clr-text);margin-bottom:1.5rem;}
.footer ul{list-style:none;display:flex;flex-direction:column;gap:.8rem;}
.footer ul li a{font-size:.85rem;font-weight:500;color:var(--clr-text-muted);transition:var(--transition);}
.footer ul li a:hover{color:var(--clr-accent);}
.footer-bottom{background:var(--clr-bg-2);border-top:1px solid var(--clr-border);padding:1.5rem 3rem;display:flex;justify-content:space-between;align-items:center; max-width:1200px; margin:0 auto;}
.footer-bottom p{font-size:.75rem;color:var(--clr-text-muted);font-weight:500;}
</style>
</head>
<body>

<!-- Nav -->
<nav class="pub-nav">
  <div class="nav-brand">
    <div class="logo-brand">MOMENTUM</div>
  </div>
  <div class="nav-links">
    <a href="index.php" class="active">Dashboard</a>
    <a href="#">Workouts</a>
    <a href="#">Nutrition</a>
  </div>
  <div class="nav-right">
    <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
    <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>
    <a href="pages/auth/login.php" style="display:flex;align-items:center;">
      <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
    </a>
  </div>
</nav>

<!-- Hero -->
<section class="hero-section">
  <div class="hero-bg-img"></div>
  <div class="hero-content animate-fade">
    <div class="hero-tag">Technologiquement Conçu</div>
    <h1 class="hero-h1">CONSTRUISEZ<br>VOTRE MOMENTUM<br><span>INARRÊTABLE</span></h1>
    <p class="hero-p">La performance d'élite ne se construit pas par hasard. Elle est conçue grâce à des données précises, un encadrement expert et une discipline sans faille.</p>
    <div class="hero-btns">
      <a href="pages/auth/register.php" class="btn btn-primary btn-lg">Commencez Votre Transformation</a>
      <a href="pages/auth/coach_request.php" class="btn btn-outline btn-lg">Voir Les Plans d'Élite</a>
    </div>
  </div>
</section>

<!-- Stats -->
<div class="stats-bar">
  <div class="stat-item"><div class="stat-num">50K+</div><div class="stat-lbl">Athlètes Actifs</div></div>
  <div class="stat-item"><div class="stat-num">98%</div><div class="stat-lbl">Taux de Réussite</div></div>
  <div class="stat-item"><div class="stat-num">150+</div><div class="stat-lbl">Coachs d'Élite</div></div>
  <div class="stat-item"><div class="stat-num">24/7</div><div class="stat-lbl">Support Client</div></div>
</div>

<!-- Programs -->
<section class="programs-section">
  <div class="programs-inner">
    <div class="prog-header">
      <div>
        <h2>Programmes Personnalisés</h2>
        <p>Adapté à votre physiologie et à vos objectifs.</p>
      </div>
      <a href="#" class="prog-explore">TOUT EXPLORER <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg></a>
    </div>
    <div class="programs-grid">
      <div class="prog-card">
        <div class="prog-card-bg" style="background-image:url('assets/images/strength_torso.png');"></div>
        <div class="prog-card-content">
          <div class="prog-tag">FORCE</div>
          <div class="prog-title">Force & Puissance d'Élite</div>
          <div class="prog-desc">Un programme intensif de 12 semaines conçu pour maximiser l'hypertrophie et la puissance explosive.</div>
        </div>
      </div>
      <div class="prog-card">
        <div class="prog-card-bg" style="background-image:url('assets/images/endurance_bg.png');"></div>
        <div class="prog-card-content">
          <div class="prog-tag">ENDURANCE</div>
          <div class="prog-title">Performance Hybride</div>
          <div class="prog-desc">Entraînement équilibré d'endurance et de force fonctionnelle.</div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Mentor -->
<section class="mentor-section">
  <div class="mentor-inner">
    <div class="mentor-visual">
      <div class="mentor-visual-img">
        <img src="assets/images/expert_mentor.png" alt="Coach">
      </div>
      <div class="mentor-overlay-card">
        <div class="mentor-avatar">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>
        </div>
        <div>
          <div class="mentor-name">Coach Marcus Thorne</div>
          <div class="mentor-spec">Digital Performance Specialist</div>
        </div>
      </div>
    </div>
    <div class="mentor-right">
      <div class="section-tag" style="color:var(--clr-accent);font-size:.7rem;font-weight:800;letter-spacing:.1em;margin-bottom:.8rem;text-transform:uppercase;">ACCOMPAGNEMENT MONDIAL</div>
      <h2>Mentorat d'Élite à Portée de Main</h2>
      <p>Nous ne fournissons pas que des entraînements, nous fournissons des plans de réussite. Connectez-vous avec des coachs qui ont formé des athlètes olympiques et des professionnels.</p>
      <ul class="mentor-features">
        <li>
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>
          Sessions de Coaching Vidéo Hebdomadaires 1 à 1
        </li>
        <li>
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>
          Analyse de Forme & Revue Biométrique
        </li>
        <li>
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>
          Accès 24/7 à Votre Coach Dédié
        </li>
      </ul>
      <a href="pages/auth/coach_request.php" class="btn btn-outline" style="background:var(--clr-surface);padding:1rem 2rem;">Rencontrez Votre Coach</a>
    </div>
  </div>
</section>

<!-- Data Driven -->
<section class="data-section">
  <div class="data-inner">
    <h2>Évolution Basée sur les Données</h2>
    <p>Visualisez vos progrès avec notre moteur d'analyse propriétaire. Chaque répétition, chaque calorie, chaque seconde suivie et optimisée.</p>
    
    <div class="data-grid">
      <div class="data-card">
        <div class="data-card-label">Score d'Intensité <span class="trend"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg></span></div>
        <div class="ring-container">
          <svg class="ring-svg" viewBox="0 0 160 160">
            <circle class="ring-bg" cx="80" cy="80" r="70"></circle>
            <circle class="ring-fill" cx="80" cy="80" r="70"></circle>
          </svg>
          <div class="ring-text">
            <div class="ring-val">85%</div>
            <div class="ring-lbl">TOTAL</div>
          </div>
        </div>
        <div class="data-sub">Votre score de performance maximal. Dans le top 12% ce mois-ci.</div>
      </div>
      
      <div class="data-card">
        <div class="data-card-label">Vélocité Métabolique 
          <div style="display:flex;gap:.5rem;">
            <span style="font-size:.65rem;font-weight:700;padding:.3rem .6rem;background:var(--clr-surface-3);border-radius:4px;">7 JOURS</span>
            <span style="font-size:.65rem;font-weight:700;padding:.3rem .6rem;background:rgba(200,255,0,.15);color:var(--clr-accent);border-radius:4px;">30 JOURS</span>
          </div>
        </div>
        <div class="bar-chart-wrap">
          <div class="bar-chart">
            <div class="bar-item" style="height:35%;"><div class="bar-lbl">LUN</div></div>
            <div class="bar-item" style="height:45%;"><div class="bar-lbl">MAR</div></div>
            <div class="bar-item" style="height:40%;"><div class="bar-lbl">MER</div></div>
            <div class="bar-item" style="height:65%;"><div class="bar-lbl">JEU</div></div>
            <div class="bar-item active" style="height:85%;"><div class="bar-lbl">VEN</div></div>
            <div class="bar-item" style="height:60%;"><div class="bar-lbl">SAM</div></div>
            <div class="bar-item" style="height:55%;"><div class="bar-lbl">DIM</div></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- CTA -->
<div class="cta-wrapper">
  <section class="cta-section">
    <div class="cta-left">
      <h2>LE VOYAGE<br>COMMENCE AUJOURD'HUI.</h2>
      <p>Rejoignez plus de 50 000 membres d'élite qui ont libéré leur potentiel. Pas d'excuses. Que des résultats.</p>
      <a href="pages/auth/register.php" class="btn btn-dark">Rejoindre MOMENTUM Maintenant</a>
    </div>
    <div class="cta-right">
      <!-- Empty space to match image layout -->
    </div>
  </section>
</div>

<!-- Footer -->
<div style="background:var(--clr-bg-2);">
  <div class="footer">
    <div>
      <div class="logo-brand">MOMENTUM</div>
      <p class="footer-desc">L'écosystème numérique de performance le plus avancé au monde. Conception d'athlètes depuis 2026.</p>
      <div class="footer-social">
        <a href="#"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><line x1="9" y1="9" x2="9.01" y2="9"/><line x1="15" y1="9" x2="15.01" y2="9"/></svg></a>
        <a href="#"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg></a>
        <a href="#"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg></a>
      </div>
    </div>
    <div>
      <h5>PLATEFORME</h5>
      <ul>
        <li><a href="#">Programmes</a></li>
        <li><a href="#">Coaching</a></li>
        <li><a href="#">Nutrition</a></li>
        <li><a href="#">Technologie</a></li>
      </ul>
    </div>
    <div>
      <h5>LÉGAL</h5>
      <ul>
        <li><a href="#">Politique de Confidentialité</a></li>
        <li><a href="#">Conditions d'Utilisation</a></li>
        <li><a href="#">Politique des Cookies</a></li>
      </ul>
    </div>
  </div>
  <div class="footer-bottom">
    <p>© 2026 MOMENTUM PERFORMANCE INC. TOUS DROITS RÉSERVÉS.</p>
  </div>
</div>

</body>
</html>
