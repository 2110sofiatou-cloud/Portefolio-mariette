<?php
/* Aperçu du texte en cours d'écriture, sans rien enregistrer. */
declare(strict_types=1);
require __DIR__ . '/../app/admin.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}
require_csrf();
$post = post_from_form() + ['published_at' => null];
$base = '../';
?><!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Aperçu : <?= e($post['title']) ?></title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Newsreader:ital,opsz,wght@0,6..72,400;1,6..72,400&family=Source+Sans+3:wght@400;600;700&family=IBM+Plex+Mono:wght@400;500&display=swap">
  <link rel="stylesheet" href="../assets/css/styles.css">
  <link rel="stylesheet" href="../assets/css/blog.css">
</head>
<body>
  <p class="preview-note">Aperçu. Rien n'est enregistré ni publié : fermez cet onglet pour revenir à l'éditeur.</p>
  <main><?php require __DIR__ . '/../app/article-view.php'; ?></main>
</body>
</html>
