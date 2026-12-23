<?php
/* Flux RSS des 20 derniers articles, pour les lecteurs de flux et les abonnements. */
declare(strict_types=1);
require __DIR__ . '/../app/public.php';

$posts = query('SELECT * FROM posts WHERE status = \'published\' ORDER BY published_at DESC, id DESC LIMIT 20')->fetchAll();
$x = fn(string $s): string => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

header('Content-Type: application/rss+xml; charset=utf-8');
header('X-Content-Type-Options: nosniff');
echo '<?xml version="1.0" encoding="UTF-8"?>', "\n";
?>
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
<channel>
  <title>Blog de Mariette Mandjan</title>
  <link><?= $x(absolute_url('blog/')) ?></link>
  <atom:link href="<?= $x(absolute_url('blog/rss.php')) ?>" rel="self" type="application/rss+xml"/>
  <description>Éducation environnementale, climat et Pertes et Préjudices</description>
  <language>fr</language>
<?php foreach ($posts as $post): $link = absolute_url('blog/' . rawurlencode($post['slug'])); ?>
  <item>
    <title><?= $x($post['title']) ?></title>
    <link><?= $x($link) ?></link>
    <guid isPermaLink="true"><?= $x($link) ?></guid>
    <pubDate><?= date(DATE_RSS, strtotime($post['published_at'])) ?></pubDate>
    <description><?= $x(post_summary($post, 300)) ?></description>
  </item>
<?php endforeach ?>
</channel>
</rss>
