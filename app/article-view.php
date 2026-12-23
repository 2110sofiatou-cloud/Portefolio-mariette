<?php
/* Affichage d'un article, commun à l'aperçu de l'administration et à la page publique.
   Attend $post et $base (chemin vers la racine du site). */
$date = $post['published_at'] ?: now();
?>
<article class="article">
  <header class="article-head wrap">
    <p class="mono label article-kicker">Blog</p>
    <h1><?= e_fr($post['title'] ?: 'Sans titre') ?></h1>
    <?php if ($post['excerpt']): ?><p class="article-lead"><?= e_fr($post['excerpt']) ?></p><?php endif ?>
    <div class="byline">
      <img src="<?= e($base) ?>assets/img/mariette-mandjan.jpg" alt="" width="1060" height="1484">
      <p><span class="byline-name">Mariette Mandjan</span>
        <span class="mono"><time datetime="<?= e(date('Y-m-d', strtotime($date))) ?>"><?= e(date_fr($date)) ?></time> · <?= e(reading_time($post)) ?></span></p>
    </div>
  </header>
  <?php if ($post['cover']): ?>
  <figure class="article-cover wrap"><img src="<?= e($base . $post['cover']) ?>" alt="<?= e($post['cover_alt']) ?>"></figure>
  <?php endif ?>
  <div class="post-body wrap"><?= body_html($post['body'], $base) ?></div>
</article>
