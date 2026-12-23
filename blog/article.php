<?php
/* Un article publié, à l'adresse blog/<slug>. */
declare(strict_types=1);
require __DIR__ . '/../app/public.php';

$slug = is_string($_GET['slug'] ?? null) ? $_GET['slug'] : '';
$post = preg_match('/^[a-z0-9-]{1,120}$/', $slug) ? find_published($slug) : null;

if (!$post) {
    public_top(['title' => 'Article introuvable | Mariette Mandjan', 'status' => 404, 'in_blog' => true]);
    ?>
    <section class="wrap blog-missing">
      <p class="mono label">Erreur 404</p>
      <h1>Cet article n'est pas <em>disponible</em></h1>
      <p class="lead">Il a peut-être été retiré, ou l'adresse contient une faute de frappe.</p>
      <p><a class="btn btn-solid" href="<?= e(site_root()) ?>blog/">Voir tous les articles <span class="arr" aria-hidden="true">→</span></a></p>
    </section>
    <?php
    public_bottom();
    exit;
}

$url    = absolute_url('blog/' . rawurlencode($post['slug']));
$base   = site_root();
$share  = rawurlencode($url);
$others = query('SELECT * FROM posts WHERE status = \'published\' AND id <> ? ORDER BY published_at DESC, id DESC LIMIT 3', [$post['id']])->fetchAll();

public_top([
    'title'       => $post['title'] . ' | Mariette Mandjan',
    'og_title'    => $post['title'],
    'description' => post_summary($post, 200),
    'url'         => $url,
    'image'       => $post['cover'] ? absolute_url($post['cover']) : absolute_url('assets/img/mariette-terrain.jpg'),
    'type'        => 'article',
    'published'   => $post['published_at'],
    'in_blog'     => true,
    'progress'    => true,
]);
$icon = fn(string $d): string => '<svg viewBox="0 0 24 24" aria-hidden="true">' . $d . '</svg>';
?>
    <div class="wrap article-back"><a class="tlink" href="<?= e($base) ?>blog/"><span aria-hidden="true">←</span> Tous les articles</a></div>
<?php require __DIR__ . '/../app/article-view.php'; ?>

    <div class="wrap article-end">
      <aside class="share" aria-labelledby="share-title">
        <p class="mono label" id="share-title">Partager cet article</p>
        <ul>
          <li><a href="https://www.linkedin.com/sharing/share-offsite/?url=<?= e($share) ?>" target="_blank" rel="noopener noreferrer"><?= $icon('<rect x="3.5" y="3.5" width="17" height="17" rx="2"/><path d="M8 10.5v6M8 7.5v.01M11.5 16.5v-6M11.5 13c0-1.6 1-2.6 2.4-2.6s2.1.9 2.1 2.6v3.5"/>') ?><span>LinkedIn</span></a></li>
          <li><a href="https://wa.me/?text=<?= e(rawurlencode($post['title'] . ' ' . $url)) ?>" target="_blank" rel="noopener noreferrer"><?= $icon('<path d="M4 20l1.3-3.9A8 8 0 1 1 8 18.8z"/><path d="M9.2 8.6c.2-.4.5-.4.8-.4h.4c.2 0 .4.1.5.4l.6 1.4c0 .2 0 .4-.1.5l-.5.6c.6 1.1 1.4 1.9 2.5 2.5l.6-.5c.2-.1.4-.2.6-.1l1.4.6c.2.1.4.3.4.5v.4c0 .3-.1.6-.4.8-.6.4-1.4.6-2.3.3-2.1-.7-3.9-2.4-4.6-4.6-.3-.9-.1-1.7.3-2.3z"/>') ?><span>WhatsApp</span></a></li>
          <li><a href="https://www.facebook.com/sharer/sharer.php?u=<?= e($share) ?>" target="_blank" rel="noopener noreferrer"><?= $icon('<path d="M14 8.5h2.5V5H14c-2 0-3.5 1.6-3.5 3.6V11H8v3.5h2.5V21H14v-6.5h2.5L17 11h-3V9.2c0-.4.3-.7.7-.7z"/>') ?><span>Facebook</span></a></li>
          <li><a href="mailto:?subject=<?= e(rawurlencode($post['title'])) ?>&amp;body=<?= e($share) ?>"><?= $icon('<rect x="3" y="5" width="18" height="14" rx="1.5"/><path d="M3.5 6l8.5 7 8.5-7"/>') ?><span>E-mail</span></a></li>
          <li><button type="button" class="copy-link" data-url="<?= e($url) ?>" hidden><?= $icon('<rect x="8" y="8" width="12" height="12" rx="1.5"/><path d="M16 8V5.5A1.5 1.5 0 0 0 14.5 4h-9A1.5 1.5 0 0 0 4 5.5v9A1.5 1.5 0 0 0 5.5 16H8"/>') ?><span>Copier le lien</span></button></li>
        </ul>
        <p class="copy-status" role="status"></p>
      </aside>

      <aside class="author-box" aria-label="À propos de l'autrice">
        <?= author_portrait('author-box-img') ?>
        <div>
          <p class="mono label">À propos de l'autrice</p>
          <p class="author-box-name"><?= e(AUTHOR_NAME) ?></p>
          <p><?= e(AUTHOR_ROLE) ?>. Elle suit les négociations sur les Pertes et Préjudices et partage ici ses retours de terrain.</p>
          <p><a class="tlink" href="<?= e($base) ?>#profil">Découvrir son parcours <span aria-hidden="true">→</span></a></p>
        </div>
      </aside>
    </div>
<?php if ($others): ?>
    <section class="more-posts" aria-labelledby="more-title">
      <div class="wrap">
        <div class="list-head">
          <h2 id="more-title">À lire <em>aussi</em></h2>
          <a class="tlink" href="<?= e($base) ?>blog/">Tous les articles <span aria-hidden="true">→</span></a>
        </div>
        <ul class="post-grid">
<?php foreach ($others as $other): ?>
          <?= post_card($other) ?>

<?php endforeach ?>
        </ul>
      </div>
    </section>
<?php endif ?>
<?php follow_band(); ?>
<?php
public_bottom();
