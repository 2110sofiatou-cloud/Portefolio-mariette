<?php
/* Liste des articles, et actions publier / retirer / supprimer. */
declare(strict_types=1);
require __DIR__ . '/../app/admin.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $post = find_post((int) input('id'));
    if (!$post) {
        flash("Cet article n'existe plus.");
        redirect('index.php');
    }
    switch (input('action')) {
        case 'publish':
            if (validate_post($post, true)) {
                flash("Il manque encore le texte de l'article : ajoutez-le avant de publier.");
                redirect('edit.php?id=' . $post['id']);
            }
            set_status((int) $post['id'], 'published');
            flash('« ' . $post['title'] . ' » est publié.');
            break;
        case 'unpublish':
            set_status((int) $post['id'], 'draft');
            flash('« ' . $post['title'] . ' » est repassé en brouillon.');
            break;
        case 'delete':
            delete_post($post);
            flash('« ' . $post['title'] . ' » est supprimé.');
            break;
    }
    redirect('index.php');
}

$all = query("SELECT id, title, slug, cover, status, published_at, updated_at FROM posts ORDER BY status = 'draft' DESC, COALESCE(published_at, updated_at) DESC, id DESC")->fetchAll();
$live = array_values(array_filter($all, fn($p) => $p['status'] === 'published'));
$drafts = array_values(array_filter($all, fn($p) => $p['status'] === 'draft'));
$filter = in_array($_GET['filtre'] ?? '', ['publies', 'brouillons'], true) ? $_GET['filtre'] : '';
$posts = $filter === 'publies' ? $live : ($filter === 'brouillons' ? $drafts : $all);
$last = $live ? max(array_column($live, 'published_at')) : null;
$tabs = ['' => ['Tous', count($all)], 'publies' => ['Publiés', count($live)], 'brouillons' => ['Brouillons', count($drafts)]];

page_top('Articles', true);
?>
    <div class="head">
      <div>
        <p class="eyebrow">Bonjour <?= e(current_user()['username']) ?></p>
        <h1>Vos articles</h1>
      </div>
      <a class="btn" href="edit.php"><?= icon('plus') ?>Écrire un article</a>
    </div>

    <ul class="stats">
      <li><span class="stat-num"><?= count($live) ?></span><span class="stat-label">Publié<?= count($live) > 1 ? 's' : '' ?></span></li>
      <li><span class="stat-num"><?= count($drafts) ?></span><span class="stat-label">Brouillon<?= count($drafts) > 1 ? 's' : '' ?></span></li>
      <li><span class="stat-num stat-date"><?= $last ? e(date_fr($last)) : '—' ?></span><span class="stat-label">Dernière publication</span></li>
    </ul>

    <?php if (!$all): ?>
    <div class="empty">
      <h2>Votre premier article vous attend</h2>
      <p>Écrivez-le à votre rythme : il reste en brouillon, invisible des visiteurs, tant que vous ne l'avez pas publié.</p>
      <a class="btn" href="edit.php"><?= icon('plus') ?>Écrire un article</a>
    </div>
    <?php else: ?>
    <nav class="tabs" aria-label="Filtrer les articles">
      <?php foreach ($tabs as $key => [$label, $n]): ?>
      <a href="index.php<?= $key ? '?filtre=' . $key : '' ?>"<?= $filter === $key ? ' aria-current="page"' : '' ?>><?= $label ?> <span><?= $n ?></span></a>
      <?php endforeach ?>
    </nav>
    <?php if (!$posts): ?>
    <p class="empty-line"><?= $filter === 'publies' ? 'Aucun article publié pour le moment.' : 'Aucun brouillon en cours.' ?></p>
    <?php else: ?>
    <ul class="posts">
      <?php foreach ($posts as $p): $isLive = $p['status'] === 'published'; ?>
      <li>
        <?php if ($p['cover']): ?><img src="../<?= e($p['cover']) ?>" alt="" loading="lazy"><?php else: ?><span class="nocover" aria-hidden="true"></span><?php endif ?>
        <div>
          <h2><a href="edit.php?id=<?= (int) $p['id'] ?>"><?= e_fr($p['title']) ?></a></h2>
          <p><span class="status<?= $isLive ? ' is-live' : '' ?>"><?= $isLive ? 'Publié' : 'Brouillon' ?></span>
            <?= $isLive ? 'le ' . date_fr($p['published_at']) : 'modifié le ' . date_fr($p['updated_at']) ?></p>
        </div>
        <form method="post">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
          <a class="link" href="edit.php?id=<?= (int) $p['id'] ?>">Modifier</a>
          <?php if ($isLive): ?><a class="link" href="../blog/<?= e(rawurlencode($p['slug'])) ?>" target="_blank" rel="noopener">Voir</a><?php endif ?>
          <button class="link" name="action" value="<?= $isLive ? 'unpublish' : 'publish' ?>"><?= $isLive ? 'Repasser en brouillon' : 'Publier' ?></button>
          <button class="link danger" name="action" value="delete" data-confirm="Supprimer définitivement « <?= e($p['title']) ?> » et ses images ?">Supprimer</button>
        </form>
      </li>
      <?php endforeach ?>
    </ul>
    <?php endif ?>
    <?php endif ?>
<?php page_bottom();
