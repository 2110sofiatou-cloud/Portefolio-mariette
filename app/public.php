<?php
/* Pages publiques du blog : lecture des articles publiés, adresses, en-tête et pied de page. */
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

const FIRST_PAGE_POSTS = 10; // page 1 : l'article à la une + 9 cartes
const POSTS_PER_PAGE = 9;    // pages suivantes : 9 cartes

const AUTHOR_NAME = 'Kadoukpè Mariette Mandjan';
const AUTHOR_ROLE = 'Enseignante des SVT engagée pour la jeunesse et les actions climatiques';

/* Chemin web de la racine du site, avec « / » final (ex. /Mariette-Mandjan/ en local, / en ligne) */
function site_root(): string
{
    static $root = null;
    if ($root === null) {
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/');
        $file   = str_replace('\\', '/', (string) realpath($_SERVER['SCRIPT_FILENAME'] ?? ''));
        $rel    = substr($file, strlen(str_replace('\\', '/', dirname(__DIR__)))); // ex. /blog/article.php
        $root   = rtrim(substr($script, 0, max(0, strlen($script) - strlen($rel))), '/') . '/';
    }
    return $root;
}

/* Adresse complète, pour les aperçus de partage (LinkedIn, WhatsApp, Facebook) */
function absolute_url(string $path = ''): string
{
    $site = rtrim((string) config('site_url'), '/');
    if ($site === '') {
        $https = ($_SERVER['HTTPS'] ?? '') !== '' && $_SERVER['HTTPS'] !== 'off';
        $host  = preg_replace('/[^A-Za-z0-9.:\-\[\]]/', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
        $site  = ($https ? 'https' : 'http') . '://' . $host . rtrim(site_root(), '/');
    }
    return $site . '/' . ltrim($path, '/');
}

function post_url(array $post): string
{
    return site_root() . 'blog/' . rawurlencode($post['slug']);
}

/* Les 3 derniers articles de l'accueil. En cas de panne de la base, l'accueil s'affiche sans eux. */
function latest_posts(int $limit): array
{
    try {
        return query('SELECT * FROM posts WHERE status = \'published\' ORDER BY published_at DESC, id DESC LIMIT ' . $limit)->fetchAll();
    } catch (Throwable $e) {
        error_log('[blog] ' . $e->getMessage());
        return [];
    }
}

function page_count(int $total): int
{
    return 1 + (int) ceil(max(0, $total - FIRST_PAGE_POSTS) / POSTS_PER_PAGE);
}

function published_page(int $page): array
{
    $limit  = $page === 1 ? FIRST_PAGE_POSTS : POSTS_PER_PAGE;
    $offset = $page === 1 ? 0 : FIRST_PAGE_POSTS + ($page - 2) * POSTS_PER_PAGE;
    return query('SELECT * FROM posts WHERE status = \'published\' ORDER BY published_at DESC, id DESC LIMIT '
        . $limit . ' OFFSET ' . $offset)->fetchAll();
}

function published_count(): int
{
    return (int) query('SELECT COUNT(*) FROM posts WHERE status = \'published\'')->fetchColumn();
}

function find_published(string $slug): ?array
{
    $post = query('SELECT * FROM posts WHERE slug = ? AND status = \'published\'', [$slug])->fetch();
    return $post ?: null;
}

/* Résumé : celui saisi par Mariette, sinon le début du texte */
function post_summary(array $post, int $max = 180): string
{
    if ($post['excerpt'] !== '') {
        return $post['excerpt'];
    }
    $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace('<', ' <', $post['body'])), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    if (mb_strlen($text) <= $max) {
        return $text;
    }
    $cut = mb_substr($text, 0, $max);
    $space = mb_strrpos($cut, ' ');
    return rtrim(mb_substr($cut, 0, $space ?: $max), ' ,;:.') . '…';
}

/* Image d'une carte : la couverture, sinon un fond vert à courbes de niveau (motif du site) */
function card_media(array $post, string $url, string $class = 'pc-media'): string
{
    $inner = $post['cover']
        ? '<img src="' . e(site_root() . $post['cover']) . '" alt="" loading="lazy">'
        : '<span class="pc-blank"><svg viewBox="0 0 300 200" preserveAspectRatio="none"><path d="M0 70 C 60 40, 110 100, 170 72 S 260 40, 300 64"/><path d="M0 100 C 64 72, 116 132, 176 104 S 264 72, 300 96"/><path d="M0 130 C 68 104, 122 164, 182 136 S 268 104, 300 128"/><path d="M0 160 C 72 136, 128 196, 188 168 S 272 136, 300 160"/></svg></span>';
    return '<a class="' . $class . '" href="' . $url . '" tabindex="-1" aria-hidden="true">' . $inner . '</a>';
}

function post_meta(array $post): string
{
    return '<p class="mono pc-meta"><time datetime="' . e(date('Y-m-d', strtotime($post['published_at']))) . '">'
        . e(date_fr($post['published_at'])) . '</time><span aria-hidden="true">·</span>' . e(reading_time($post)) . '</p>';
}

/* Carte d'article : liste du blog, accueil, « À lire aussi » */
function post_card(array $post, string $heading = 'h3', bool $reveal = false): string
{
    $url = e(post_url($post));
    return '<li class="post-card' . ($reveal ? ' reveal' : '') . '">'
        . card_media($post, $url)
        . post_meta($post)
        . '<' . $heading . ' class="pc-title"><a href="' . $url . '">' . e_fr($post['title']) . '</a></' . $heading . '>'
        . '<p class="pc-summary">' . e_fr(post_summary($post)) . '</p>'
        . '</li>';
}

/* Article à la une, en tête de la page Blog */
function featured_post(array $post): string
{
    $url = e(post_url($post));
    return '<article class="featured">'
        . card_media($post, $url, 'pc-media featured-media')
        . '<div class="featured-body">'
        . '<p class="mono featured-tag">À la une</p>'
        . '<h2 class="featured-title"><a href="' . $url . '">' . e_fr($post['title']) . '</a></h2>'
        . '<p class="featured-summary">' . e_fr(post_summary($post, 260)) . '</p>'
        . post_meta($post)
        . '<p><a class="btn btn-solid" href="' . $url . '" tabindex="-1">Lire l\'article <span class="arr" aria-hidden="true">→</span></a></p>'
        . '</div></article>';
}

function author_portrait(string $class = ''): string
{
    return '<img class="' . $class . '" src="' . e(site_root()) . 'assets/img/mariette-mandjan.jpg" alt="" width="1060" height="1484" loading="lazy">';
}

function public_asset(string $path): string
{
    $file = dirname(__DIR__) . '/' . $path;
    return site_root() . $path . (is_file($file) ? '?v=' . filemtime($file) : '');
}

/* $meta : title, description, url (absolue), image (absolue, facultative), type, published (date), status (code HTTP) */
function public_top(array $meta): void
{
    http_response_code($meta['status'] ?? 200);
    header('Content-Type: text/html; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    $root = site_root();
    $title = $meta['title'];
    $desc = $meta['description'] ?? '';
    ?><!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?></title>
<?php if ($desc !== ''): ?>
  <meta name="description" content="<?= e($desc) ?>">
<?php endif ?>
<?php if (($meta['status'] ?? 200) !== 200): ?>
  <meta name="robots" content="noindex">
<?php elseif (!empty($meta['url'])): ?>
  <link rel="canonical" href="<?= e($meta['url']) ?>">
  <meta property="og:type" content="<?= e($meta['type'] ?? 'website') ?>">
  <meta property="og:site_name" content="Mariette Mandjan">
  <meta property="og:locale" content="fr_FR">
  <meta property="og:title" content="<?= e($meta['og_title'] ?? $title) ?>">
  <meta property="og:url" content="<?= e($meta['url']) ?>">
<?php if ($desc !== ''): ?>
  <meta property="og:description" content="<?= e($desc) ?>">
<?php endif ?>
<?php if (!empty($meta['image'])): ?>
  <meta property="og:image" content="<?= e($meta['image']) ?>">
  <meta name="twitter:card" content="summary_large_image">
<?php endif ?>
<?php if (!empty($meta['published'])): ?>
  <meta property="article:published_time" content="<?= e(date('c', strtotime($meta['published']))) ?>">
<?php endif ?>
<?php endif ?>
  <meta name="theme-color" content="#7A8B7B">
  <link rel="alternate" type="application/rss+xml" title="Blog de Mariette Mandjan" href="<?= e($root) ?>blog/rss.php">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Newsreader:ital,opsz,wght@0,6..72,400;1,6..72,400&family=Source+Sans+3:wght@400;600;700&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(public_asset('assets/css/styles.css')) ?>">
  <link rel="stylesheet" href="<?= e(public_asset('assets/css/blog.css')) ?>">
  <script src="<?= e(public_asset('assets/js/blog.js')) ?>" defer></script>
</head>
<body class="blog-page">
  <a class="skip" href="#main">Aller au contenu</a>
<?php if (!empty($meta['progress'])): ?>
  <div class="read-progress" aria-hidden="true"><span></span></div>
<?php endif ?>
  <header class="site-header">
    <div class="wrap header-inner">
      <a class="brand" href="<?= e($root) ?>">Mariette Mandjan</a>
      <nav class="blog-nav" aria-label="Navigation principale">
        <ul>
          <li><a href="<?= e($root) ?>">Portfolio</a></li>
          <li><a href="<?= e($root) ?>blog/"<?= !empty($meta['in_blog']) ? ' aria-current="page"' : '' ?>>Blog</a></li>
          <li><a href="<?= e($root) ?>#contact">Contact</a></li>
        </ul>
      </nav>
    </div>
  </header>
  <main id="main" tabindex="-1">
<?php
}

/* Bandeau vert « Suivre le blog », en bas de la liste et des articles */
function follow_band(): void
{
    $root = site_root();
    ?>
    <section class="follow dark" aria-labelledby="follow-title">
      <div class="wrap follow-grid">
        <div>
          <p class="mono label">Rester en lien</p>
          <h2 id="follow-title">Suivre le <em>blog</em></h2>
          <p class="follow-text">Un nouvel article après chaque temps fort : négociations, ateliers en classe, projets associatifs.</p>
        </div>
        <ul class="follow-links">
          <li><a class="btn btn-outline-light" href="https://www.linkedin.com/in/kadoukp%C3%A8-mariette-mandjan" target="_blank" rel="noopener noreferrer">Me suivre sur LinkedIn <span class="arr" aria-hidden="true">→</span></a></li>
          <li><a class="btn btn-outline-light" href="<?= e($root) ?>#contact">Me contacter <span class="arr" aria-hidden="true">→</span></a></li>
          <li><a class="tlink tlink-light" href="<?= e($root) ?>blog/rss.php">S'abonner au flux RSS</a></li>
        </ul>
      </div>
    </section>
<?php
}

function public_bottom(): void
{
    $root = site_root();
    ?>
  </main>
  <footer class="blog-footer">
    <svg class="contour" viewBox="0 0 1440 80" preserveAspectRatio="none" aria-hidden="true">
      <path d="M0 44 C 220 20, 380 66, 600 44 S 940 18, 1120 46 S 1360 64, 1440 36"/>
    </svg>
    <div class="wrap bf-inner">
      <a class="brand" href="<?= e($root) ?>">Mariette Mandjan</a>
      <ul class="bf-links">
        <li><a href="mailto:mariettemandjan40@gmail.com">mariettemandjan40@gmail.com</a></li>
        <li><a href="https://www.linkedin.com/in/kadoukp%C3%A8-mariette-mandjan" target="_blank" rel="noopener noreferrer">LinkedIn</a></li>
        <li><a href="<?= e($root) ?>blog/rss.php">Flux RSS</a></li>
      </ul>
      <p class="bf-legal">© <?= date('Y') ?> Mariette Mandjan</p>
    </div>
  </footer>
</body>
</html>
<?php
}
