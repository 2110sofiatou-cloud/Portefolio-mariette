<?php
/* Liste des articles publiés : l'article à la une, puis une grille de cartes. */
declare(strict_types=1);
require __DIR__ . '/../app/public.php';

$page  = max(1, (int) ($_GET['page'] ?? 1));
try {
    $total = published_count();
    $pages = page_count($total);
    $page  = min($page, $pages);
    $posts = published_page($page);
} catch (PDOException $e) { // base pas encore installée : le blog s'affiche vide
    error_log('[blog] ' . $e->getMessage());
    [$total, $pages, $page, $posts] = [0, 1, 1, []];
}
$featured = $page === 1 && $posts ? array_shift($posts) : null;
$self  = site_root() . 'blog/';
$root  = site_root();

public_top([
    'title'       => 'Blog' . ($page > 1 ? ", page $page" : '') . ' | Mariette Mandjan',
    'og_title'    => 'Le blog de Mariette Mandjan',
    'description' => 'Articles de Mariette Mandjan sur l\'éducation environnementale, le climat et les négociations sur les Pertes et Préjudices.',
    'url'         => absolute_url('blog/' . ($page > 1 ? "?page=$page" : '')),
    'image'       => absolute_url('assets/img/mariette-terrain.jpg'),
    'in_blog'     => true,
]);
?>
    <header class="blog-hero">
      <div class="wrap blog-hero-grid">
        <div class="blog-hero-text">
          <p class="mono label">Le blog</p>
          <h1 id="blog-title">Notes de <em>terrain</em></h1>
          <p class="lead">Éducation environnementale, climat et retours des négociations : ce que j'apprends en classe et sur le terrain, et ce que je partage.</p>
        </div>
        <div class="author-chip">
          <?= author_portrait('author-chip-img') ?>
          <p><strong><?= e(AUTHOR_NAME) ?></strong><span><?= e(AUTHOR_ROLE) ?></span></p>
        </div>
      </div>
      <svg class="contour" viewBox="0 0 1440 80" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 52 C 160 30, 300 70, 480 48 S 800 20, 980 44 S 1300 70, 1440 38"/>
        <path d="M0 64 C 180 46, 320 80, 500 60 S 820 34, 1000 56 S 1300 80, 1440 52" opacity=".5"/>
      </svg>
    </header>

    <section class="wrap blog-list" aria-labelledby="blog-title">
<?php if (!$featured && !$posts): ?>
      <div class="blog-empty">
        <p class="mono label">Bientôt</p>
        <h2>Les premiers articles arrivent</h2>
        <p>Revenez dans quelques jours, ou suivez-moi sur LinkedIn pour être prévenu de leur parution.</p>
      </div>
<?php else: ?>
<?php if ($featured): ?>
      <?= featured_post($featured) ?>

<?php endif ?>
<?php if ($posts): ?>
      <div class="list-head">
        <h2 class="mono"><?= $page === 1 ? 'Articles récents' : 'Articles plus anciens' ?></h2>
        <p class="mono"><?= $total ?> article<?= $total > 1 ? 's' : '' ?> publié<?= $total > 1 ? 's' : '' ?></p>
      </div>
      <ul class="post-grid">
<?php foreach ($posts as $post): ?>
        <?= post_card($post, 'h3') ?>

<?php endforeach ?>
      </ul>
<?php endif ?>
<?php if ($pages > 1): ?>
      <nav class="pager" aria-label="Pages d'articles">
        <?php if ($page > 1): ?><a class="tlink" href="<?= e($self . ($page > 2 ? '?page=' . ($page - 1) : '')) ?>"><span aria-hidden="true">←</span> Articles plus récents</a><?php else: ?><span></span><?php endif ?>
        <p class="mono">Page <?= $page ?> sur <?= $pages ?></p>
        <?php if ($page < $pages): ?><a class="tlink" href="<?= e($self . '?page=' . ($page + 1)) ?>">Articles plus anciens <span aria-hidden="true">→</span></a><?php else: ?><span></span><?php endif ?>
      </nav>
<?php endif ?>
<?php endif ?>
    </section>

<?php follow_band(); ?>
<?php
public_bottom();
