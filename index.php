<?php
/* Accueil du portfolio. Seule la section « Derniers articles » vient de la base ;
   si la base ne répond pas, la page s'affiche sans elle. */
$latest = [];
try {
    require __DIR__ . '/app/public.php';
    $latest = latest_posts(3);
} catch (Throwable $e) {
    error_log('[blog] ' . $e->getMessage());
}
?><!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mariette Mandjan, éducation environnementale et climat</title>
  <meta name="description" content="Portfolio de Kadoukpè Mariette Mandjan, enseignante des SVT engagée dans l'éducation environnementale au Bénin. À la COP31, elle suivra les négociations sur les Pertes et Préjudices.">
  <meta name="theme-color" content="#7A8B7B">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Newsreader:ital,opsz,wght@0,6..72,400;1,6..72,400&family=Source+Sans+3:wght@400;600;700&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/styles.css">
<?php if ($latest): ?>
  <link rel="stylesheet" href="assets/css/blog.css">
  <link rel="alternate" type="application/rss+xml" title="Blog de Mariette Mandjan" href="blog/rss.php">
<?php endif ?>
  <script>document.documentElement.classList.add("is-loading");</script>
</head>
<body>
  <!-- Écran de chargement : affiché à chaque ouverture ou actualisation de la page -->
  <div class="loader" aria-hidden="true">
    <p class="loader-name">Mariette <em>Mandjan</em></p>
    <span class="loader-bar"><span></span></span>
  </div>
  <script>
    (function () {
      var root = document.documentElement, start = Date.now(), done = false;
      function hide() {
        if (done) return; done = true;
        var wait = Math.max(0, 2200 - (Date.now() - start)); // reste visible au moins 2,2 s
        setTimeout(function () {
          root.classList.add("is-loaded");
          setTimeout(function () { root.classList.remove("is-loading", "is-loaded"); }, 900);
        }, wait);
      }
      window.addEventListener("load", hide);
      setTimeout(hide, 6000); // sécurité : connexion lente ou ressource bloquée
    })();
  </script>
  <a class="skip" href="#main" data-i18n="skip"></a>
  <div class="progress" aria-hidden="true"><span></span></div>

  <!-- ================= NAVIGATION ================= -->
  <header class="site-header" id="top">
    <div class="wrap header-inner">
      <a class="brand" href="#hero" aria-label="Mariette Mandjan">
        <span class="brand-full">Mariette Mandjan</span><span class="brand-short">M. Mandjan</span>
      </a>
      <nav class="nav" aria-label="Navigation principale" data-i18n-aria="nav.main">
        <ul>
          <li><a href="#profil" data-i18n="nav.profile"></a></li>
          <li><a href="#projets" data-i18n="nav.projects"></a></li>
          <li><a href="#expertise" data-i18n="nav.expertise"></a></li>
<?php if ($latest): ?>
          <li><a href="blog/" data-i18n="nav.blog"></a></li>
<?php endif ?>
          <li><a href="#contact" data-i18n="nav.contact"></a></li>
        </ul>
      </nav>
      <div class="header-tools">
        <div class="lang" role="group" data-i18n-aria="nav.lang">
          <button type="button" data-lang="fr" lang="fr">FR</button><span aria-hidden="true">|</span><button type="button" data-lang="en" lang="en">EN</button>
        </div>
        <button class="menu-btn" type="button" aria-expanded="false" aria-controls="mobile-menu">
          <span class="menu-lines" aria-hidden="true"></span><span class="sr" data-i18n="nav.menu"></span>
        </button>
      </div>
    </div>
  </header>

  <div class="mobile-menu" id="mobile-menu" hidden>
    <nav aria-label="Menu mobile" data-i18n-aria="nav.mobile">
      <ol>
        <li><a href="#profil"><span data-i18n="nav.profile"></span></a></li>
        <li><a href="#projets"><span data-i18n="nav.projects"></span></a></li>
        <li><a href="#expertise"><span data-i18n="nav.expertise"></span></a></li>
<?php if ($latest): ?>
        <li><a href="blog/"><span data-i18n="nav.blog"></span></a></li>
<?php endif ?>
        <li><a href="#collaborer"><span data-i18n="nav.collab"></span></a></li>
        <li><a href="#contact"><span data-i18n="nav.contact"></span></a></li>
      </ol>
    </nav>
    <p class="mm-foot mono" data-i18n="hero.eyebrow"></p>
  </div>

  <main id="main" tabindex="-1">

    <!-- ================= 01 HERO ================= -->
    <section class="hero" id="hero" aria-labelledby="hero-name">
      <div class="wrap hero-grid">
        <div class="hero-text">
          <p class="eyebrow mono h-in" style="--d:0" data-i18n="hero.eyebrow"></p>
          <h1 class="hero-name" id="hero-name">
            <span class="line"><span class="h-in" style="--d:1">Mariette</span></span>
            <span class="line"><span class="h-in" style="--d:2">Mandjan</span></span>
          </h1>
          <span class="rule rule-gold h-rule" style="--d:3" aria-hidden="true"></span>
          <p class="hero-intro h-in" style="--d:4" data-i18n="hero.intro"></p>
          <div class="hero-actions h-in" style="--d:5">
            <a class="btn btn-solid" href="#profil"><span data-i18n="hero.cta.projects"></span><span class="arr" aria-hidden="true">→</span></a>
            <a class="tlink" href="#projets" data-i18n="hero.cta.contact"></a>
          </div>
        </div>

        <figure class="hero-portrait">
          <div class="ph-portrait h-mask">
            <img src="assets/img/mariette-terrain.jpg" width="1200" height="1800" alt="Kadoukpè Mariette Mandjan sur le terrain, à côté d'un niveau topographique monté sur trépied" data-i18n-alt="hero.portrait" fetchpriority="high">
          </div>
        </figure>

        <aside class="hero-axes h-in" style="--d:6">
          <p class="mono label" data-i18n="hero.axes.label"></p>
          <ol>
            <li><span class="mono">i.</span><span data-i18n="hero.axes.1"></span></li>
            <li><span class="mono">ii.</span><span data-i18n="hero.axes.2"></span></li>
            <li><span class="mono">iii.</span><span data-i18n="hero.axes.3"></span></li>
          </ol>
        </aside>
      </div>

      <div class="wrap hero-foot">
        <p class="mono" data-i18n="hero.location"></p>
        <a class="mono scroll-cue" href="#profil"><span data-i18n="hero.scroll"></span> <span aria-hidden="true">↓</span></a>
      </div>
      <svg class="contour" viewBox="0 0 1440 80" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 52 C 160 30, 300 70, 480 48 S 800 20, 980 44 S 1300 70, 1440 38"/>
        <path d="M0 64 C 180 46, 320 80, 500 60 S 820 34, 1000 56 S 1300 80, 1440 52" opacity=".5"/>
      </svg>
    </section>

    <!-- ================= 02 PROFIL ================= -->
    <section class="sec profile journey" id="profil" aria-labelledby="profil-title">
      <!-- Icônes de la chronologie -->
      <svg class="jr-sprite" aria-hidden="true" focusable="false">
        <symbol id="jr-cap" viewBox="0 0 24 24"><path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11v5c3 2 9 2 12 0v-5M22 9v6"/></symbol>
        <symbol id="jr-leaf" viewBox="0 0 24 24"><path d="M5 19C5 10 11 5 20 4c0 9-5 15-15 15z"/><path d="M5 19l8-8"/></symbol>
        <symbol id="jr-people" viewBox="0 0 24 24"><circle cx="9" cy="8" r="3"/><path d="M3 20c0-3.5 2.7-6 6-6s6 2.5 6 6"/><circle cx="17" cy="9" r="2.4"/><path d="M16 14.2c2.8.2 5 2.4 5 5.8"/></symbol>
        <symbol id="jr-book" viewBox="0 0 24 24"><path d="M4 5c3-1 6-1 8 1 2-2 5-2 8-1v14c-3-1-6-1-8 1-2-2-5-2-8-1z"/><path d="M12 6v14"/></symbol>
        <symbol id="jr-bulb" viewBox="0 0 24 24"><path d="M9 18h6M10 21h4"/><path d="M12 3a6 6 0 0 0-3.5 10.9c.6.5 1 1.2 1 2.1h5c0-.9.4-1.6 1-2.1A6 6 0 0 0 12 3z"/></symbol>
        <symbol id="jr-chat" viewBox="0 0 24 24"><path d="M4 5h16v10H9l-5 4z"/><path d="M8 9h8M8 12h5"/></symbol>
        <symbol id="jr-globe" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/></symbol>
        <defs><g id="ct-rings"><path vector-effect="non-scaling-stroke" d="M100 30 C150 28 178 70 170 110 C162 150 120 175 82 165 C44 155 26 118 36 82 C46 48 64 31 100 30Z"/></g></defs>
      </svg>
      <div class="wrap jr-grid">
        <!-- Colonne 1 : présentation (fond vert) -->
        <div class="jr-intro dark">
          <div class="jr-sticky">
            <h2 id="profil-title" class="reveal" tabindex="-1" data-i18n-html="profile.title"></h2>
            <p class="jr-bio reveal"><strong data-i18n="profile.p1.t"></strong> <span data-i18n="profile.p1.p"></span> <span data-i18n="profile.p2.p"></span> <span data-i18n="profile.p3.l1"></span> <span data-i18n="profile.p3.l2"></span> <span data-i18n="profile.p3.l3"></span> <span data-i18n="profile.p3.l4"></span> <span data-i18n="profile.p4.p"></span></p>
          </div>
        </div>
        <!-- Colonne 2 : écran qui suit l'étape active (duplique la liste, masqué aux lecteurs d'écran) -->
        <div class="jr-device" aria-hidden="true">
          <div class="jr-phone">
            <span class="jr-notch"></span>
            <div class="jr-screen">
              <svg class="jr-contour" viewBox="0 0 200 120" preserveAspectRatio="none"><path d="M0 70 C 40 50, 70 90, 110 70 S 170 40, 200 62"/><path d="M0 86 C 44 66, 76 104, 116 86 S 172 58, 200 78"/><path d="M0 102 C 48 84, 80 118, 122 102 S 176 76, 200 94"/></svg>
              <div class="jr-content">
                <span class="jr-screen-icon"><svg><use href="#jr-globe"/></svg></span>
                <p class="jr-count mono"><span class="jr-idx">01</span> / <span class="jr-total">09</span></p>
                <p class="jr-year"></p>
                <p class="jr-title"></p>
                <p class="jr-text"></p>
              </div>
              <div class="jr-bar"><span></span></div>
            </div>
          </div>
        </div>
        <svg class="jr-link" aria-hidden="true"><path pathLength="1" d=""/><circle r="4" cx="0" cy="0"/></svg>
        <!-- Colonne 3 : chronologie -->
        <div class="jr-list">
          <p class="mono label reveal" data-i18n="profile.tl.label"></p>
          <ol class="timeline">
            <li class="jr-item reveal"><span class="jr-dot"><svg aria-hidden="true"><use href="#jr-globe"/></svg></span><div class="jr-body"><span class="tl-year mono" data-i18n="tl.9.y"></span><h3 data-i18n="tl.9.t"></h3><p data-i18n="tl.9.s"></p></div></li>
            <li class="jr-item reveal"><span class="jr-dot"><svg aria-hidden="true"><use href="#jr-people"/></svg></span><div class="jr-body"><span class="tl-year mono" data-i18n="tl.7.y"></span><h3 data-i18n="tl.7.t"></h3><p data-i18n="tl.7.s"></p></div></li>
            <li class="jr-item reveal"><span class="jr-dot"><svg aria-hidden="true"><use href="#jr-bulb"/></svg></span><div class="jr-body"><span class="tl-year mono" data-i18n="tl.6.y"></span><h3 data-i18n="tl.6.t"></h3><p data-i18n="tl.6.s"></p></div></li>
            <li class="jr-item reveal"><span class="jr-dot"><svg aria-hidden="true"><use href="#jr-cap"/></svg></span><div class="jr-body"><span class="tl-year mono" data-i18n="tl.5.y"></span><h3 data-i18n="tl.5.t"></h3><p data-i18n="tl.5.s"></p></div></li>
            <li class="jr-item reveal"><span class="jr-dot"><svg aria-hidden="true"><use href="#jr-book"/></svg></span><div class="jr-body"><span class="tl-year mono" data-i18n="tl.4.y"></span><h3 data-i18n="tl.4.t"></h3><p data-i18n="tl.4.s"></p></div></li>
            <li class="jr-item reveal"><span class="jr-dot"><svg aria-hidden="true"><use href="#jr-people"/></svg></span><div class="jr-body"><span class="tl-year mono" data-i18n="tl.3.y"></span><h3 data-i18n="tl.3.t"></h3><p data-i18n="tl.3.s"></p></div></li>
            <li class="jr-item reveal"><span class="jr-dot"><svg aria-hidden="true"><use href="#jr-leaf"/></svg></span><div class="jr-body"><span class="tl-year mono" data-i18n="tl.2.y"></span><h3 data-i18n="tl.2.t"></h3><p data-i18n="tl.2.s"></p></div></li>
            <li class="jr-item reveal"><span class="jr-dot"><svg aria-hidden="true"><use href="#jr-cap"/></svg></span><div class="jr-body"><span class="tl-year mono" data-i18n="tl.1.y"></span><h3 data-i18n="tl.1.t"></h3><p data-i18n="tl.1.s"></p></div></li>
          </ol>
        </div>
      </div>
    </section>

    <div class="wrap">
      <!-- Logiciels, langues et compétences humaines -->
      <div class="skills ft-skills">
        <div class="reveal">
          <h3 class="mono label" data-i18n="sk.tools.label"></h3>
          <ul class="skill-list skill-list-tools">
            <li>QGIS</li><li>AutoCAD</li><li>AquaCrop</li><li>HBV</li><li data-i18n="sk.office"></li>
          </ul>
        </div>
        <div class="reveal">
          <h3 class="mono label" data-i18n="sk.lang.label"></h3>
          <ul class="skill-list skill-list-lang">
            <li><span data-i18n="sk.fr"></span><span class="muted" data-i18n="sk.fr.l"></span></li>
            <li><span data-i18n="sk.id"></span><span class="muted" data-i18n="sk.id.l"></span></li>
            <li><span data-i18n="sk.fon"></span><span class="muted" data-i18n="sk.fon.l"></span></li>
            <li><span data-i18n="sk.en"></span><span class="muted" data-i18n="sk.en.l"></span></li>
          </ul>
        </div>
        <div class="reveal">
          <h3 class="mono label" data-i18n="sk.soft.label"></h3>
          <ul class="skill-list skill-list-soft">
            <li data-i18n="sk.soft"></li><li data-i18n="sk.soft.peda"></li>
          </ul>
        </div>
      </div>
    </div>

     <!-- ================= 04 PROJETS ================= -->
    <section class="sec projects dark" id="projets" aria-labelledby="proj-title">
      <div class="wrap">
        <header class="sec-head reveal">
          <h2 id="proj-title" tabindex="-1" data-i18n-html="proj.title"></h2>
        </header>
        <div class="proj-list">
          <!-- generated by app.js from PROJECTS list -->
        </div>
      </div>
      <svg class="contour contour-dark" viewBox="0 0 1440 80" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 40 C 200 64, 360 20, 560 42 S 900 70, 1080 40 S 1340 18, 1440 44"/>
      </svg>
    </section>

    <!-- ================= 03 EXPERTISE ================= -->
    <section class="sec expertise" id="expertise" aria-labelledby="exp-title">
      <div class="wrap">
        <header class="sec-head sec-head-split reveal">
          <div>
            <h2 id="exp-title" tabindex="-1" data-i18n-html="exp.title"></h2>
          </div>
        </header>
        <ul class="index">
          <!-- generated by app.js from EXPERTISE list -->
        </ul>
      </div>
    </section>

   

<?php if ($latest): ?>
    <!-- ================= BLOG : 3 derniers articles publiés (écrits en français) ================= -->
    <section class="sec home-blog" id="blog" aria-labelledby="blog-title">
      <div class="wrap">
        <header class="sec-head sec-head-split reveal">
          <div>
            <h2 id="blog-title" tabindex="-1" data-i18n-html="blog.title"></h2>
            <p class="home-blog-note" data-i18n="blog.note"></p>
          </div>
          <a class="tlink" href="blog/"><span data-i18n="blog.all"></span> <span aria-hidden="true">→</span></a>
        </header>
        <ul class="post-grid">
<?php foreach ($latest as $post): ?>
          <?= post_card($post, 'h3', true) ?>

<?php endforeach ?>
        </ul>
      </div>
    </section>
<?php endif ?>

    <!-- ================= 07 COLLABORER ================= -->
    <section class="sec collab" id="collaborer" aria-labelledby="col-title">
      <div class="wrap collab-grid">
        <div class="collab-body">
          <header class="sec-head reveal">
            <h2 id="col-title" class="display-2" tabindex="-1" data-i18n-html="col.title"></h2>
          </header>
          <p class="lead reveal" data-i18n="col.lead"></p>
          <ul class="dash-list">
            <li class="reveal" data-i18n="col.1"></li>
            <li class="reveal" data-i18n="col.2"></li>
            <li class="reveal" data-i18n="col.3"></li>
          </ul>
        </div>

        <!-- Formulaire de contact : ouvre la messagerie du visiteur avec un e-mail pré-rempli (aucun serveur) -->
        <form class="cf reveal" id="contact-form" action="mailto:mariettemandjan40@gmail.com" method="post" enctype="text/plain" novalidate aria-labelledby="cf-title">
          <h3 id="cf-title" class="mono label" data-i18n="cf.title"></h3>
          <div class="cf-row">
            <div class="cf-field">
              <label for="cf-name" data-i18n="cf.name"></label>
              <input id="cf-name" name="name" type="text" autocomplete="name" required maxlength="100" aria-describedby="cf-name-err">
              <p class="cf-error" id="cf-name-err" hidden></p>
            </div>
            <div class="cf-field">
              <label for="cf-org" data-i18n="cf.org"></label>
              <input id="cf-org" name="organisation" type="text" autocomplete="organization" maxlength="150">
            </div>
          </div>
          <div class="cf-field">
            <label for="cf-subject" data-i18n="cf.subject"></label>
            <select id="cf-subject" name="subject" required aria-describedby="cf-subject-err">
              <option value="" data-i18n="cf.subject.choose"></option>
              <option value="pedagogie" data-i18n="cf.s.peda"></option>
              <option value="eau" data-i18n="cf.s.eau"></option>
              <option value="pertes" data-i18n="cf.s.pertes"></option>
              <option value="plan" data-i18n="cf.s.plan"></option>
              <option value="associatif" data-i18n="cf.s.asso"></option>
              <option value="autre" data-i18n="cf.s.autre"></option>
            </select>
            <p class="cf-error" id="cf-subject-err" hidden></p>
          </div>
          <div class="cf-field">
            <label for="cf-message" data-i18n="cf.message"></label>
            <textarea id="cf-message" name="message" rows="5" required maxlength="1500" aria-describedby="cf-message-err"></textarea>
            <p class="cf-error" id="cf-message-err" hidden></p>
          </div>
          <div class="cf-actions">
            <button type="submit" class="btn btn-solid"><span data-i18n="cf.send"></span><span class="arr" aria-hidden="true">→</span></button>
            <p class="cf-note" data-i18n="cf.note"></p>
          </div>
          <p class="cf-status" id="cf-status" role="status" aria-live="polite"></p>
        </form>
      </div>
    </section>

  </main>

  <!-- ================= 08 CONTACT = PIED DE PAGE UNIQUE (carte de visite) ================= -->
  <footer class="site-footer" id="contact" aria-labelledby="ct-title">
    <svg class="contour sig-contour" viewBox="0 0 1440 80" preserveAspectRatio="none" aria-hidden="true">
      <path d="M0 44 C 220 20, 380 66, 600 44 S 940 18, 1120 46 S 1360 64, 1440 36"/>
      <path d="M0 58 C 240 36, 400 78, 620 58 S 960 34, 1140 60 S 1360 76, 1440 50" opacity=".5"/>
    </svg>
    <div class="wrap sig-grid">
      <!-- Portrait cerclé (décoratif ici : déjà décrit dans l'accueil) -->
      <div class="sig-photo reveal" aria-hidden="true">
        <svg class="sig-arc" viewBox="0 0 200 200"><circle cx="100" cy="100" r="90" pathLength="100"/></svg>
        <img src="assets/img/mariette-mandjan.jpg" width="1060" height="1484" alt="" loading="lazy">
      </div>
      <span class="sig-sep" aria-hidden="true"></span>
      <!-- Identité et coordonnées (issues du CV) -->
      <div class="sig-main reveal">
        <h2 id="ct-title" tabindex="-1">Kadoukpè Mariette Mandjan</h2>
        <p class="sig-role" data-i18n="hero.eyebrow"></p>
        <span class="rule rule-gold" aria-hidden="true"></span>
        <ul class="sig-list">
          <li><span class="sig-ico" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M6.6 3.5l2.8 3.3-1.8 2.4a12 12 0 0 0 7.2 7.2l2.4-1.8 3.3 2.8-1.6 3.1C11.5 20.5 3.5 12.5 3.5 5.1z"/></svg></span><span><span class="sr" data-i18n="ct.phone"></span><a href="tel:+2290191661060">+229 01 91 66 10 60</a><br><a href="tel:+2290156749404">+229 01 56 74 94 04</a></span></li>
          <li><span class="sig-ico" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="1.5"/><path d="M3.5 6l8.5 7 8.5-7"/></svg></span><span><a href="mailto:mariettemandjan40@gmail.com">mariettemandjan40@gmail.com</a><button type="button" class="ct-copy is-placeholder" id="copy-email" disabled aria-disabled="true"><span data-i18n="ct.copy"></span></button></span></li>
          <li><span class="sig-ico" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 21s-6.5-6.2-6.5-11a6.5 6.5 0 0 1 13 0c0 4.8-6.5 11-6.5 11z"/><circle cx="12" cy="10" r="2.3"/></svg></span><span data-i18n="ct.place"></span></li>
        </ul>
        <p class="sr" role="status" id="copy-status"></p>
      </div>
      <span class="sig-sep" aria-hidden="true"></span>
      <!-- Monogramme, liens à venir, langue, haut de page -->
      <div class="sig-side reveal">
        <p class="sig-logo" aria-hidden="true">Mariette Mandjan</p>
        <ul class="sig-soon">
          <li><a class="sig-in" href="https://www.linkedin.com/in/kadoukp%C3%A8-mariette-mandjan" target="_blank" rel="noopener noreferrer" data-i18n-aria="ct.linkedin"><span class="sig-ico" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3.5" y="3.5" width="17" height="17" rx="2"/><path d="M8 10.5v6M8 7.5v.01M11.5 16.5v-6M11.5 13c0-1.6 1-2.6 2.4-2.6s2.1.9 2.1 2.6v3.5"/></svg></span></a></li>
        </ul>
        <p class="sig-soon-note mono" data-i18n="ct.soon"></p>
        <div class="sig-meta">
          <div class="lang" role="group" data-i18n-aria="nav.lang">
            <button type="button" data-lang="fr" lang="fr">FR</button><span aria-hidden="true">|</span><button type="button" data-lang="en" lang="en">EN</button>
          </div>
          <a class="tlink" href="#hero"><span aria-hidden="true">↑</span> <span data-i18n="ft.top"></span></a>
        </div>
        <p class="sig-legal"><span data-i18n="ft.rights"></span><br><span class="is-placeholder" data-i18n="ft.legal"></span></p>
      </div>
    </div>
    
  </footer>

  <!-- ================= PANNEAU PROJET ================= -->
  <dialog class="panel" id="project-panel" aria-labelledby="panel-title">
    <div class="panel-inner">
      <div class="panel-bar">
        <span class="mono panel-count"></span>
        <button type="button" class="panel-close" data-close><span data-i18n="panel.close"></span> <span aria-hidden="true">✕</span></button>
      </div>
      <div class="panel-body">
        <h2 id="panel-title" tabindex="-1"></h2>
        <p class="panel-summary"></p>
        <div class="ph ph-wide panel-photo"><img class="panel-img" alt="" hidden><span class="ph-label mono" data-i18n="proj.photo"></span></div>
        <dl class="panel-meta">
          <div><dt class="mono" data-i18n="proj.role"></dt><dd data-pk="role"></dd></div>
          <div><dt class="mono" data-i18n="proj.period"></dt><dd data-pk="period"></dd></div>
          <div><dt class="mono" data-i18n="proj.place"></dt><dd data-pk="place"></dd></div>
        </dl>
        <section><h3 class="mono label" data-i18n="panel.context"></h3><p data-pk="ctx"></p></section>
        <section><h3 class="mono label" data-i18n="panel.role"></h3><p data-pk="mrole"></p></section>
        <section><h3 class="mono label" data-i18n="panel.contrib"></h3><ul class="panel-list" data-pk="contrib"></ul></section>
        <div class="panel-extras"></div>
        <section><h3 class="mono label" data-i18n="panel.docs"></h3><p class="placeholder-text panel-docs-tbd" data-i18n="panel.docs.tbd"></p><div class="panel-gallery"></div></section>
      </div>
    </div>
  </dialog>


  <script src="assets/js/content.js"></script>
  <script src="assets/js/app.js"></script>
</body>
</html>
