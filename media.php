<?php
/* Sert une image d'article depuis la base : /uploads/blog/<nom> est redirigé ici
   (uploads/.htaccess avec Apache, Caddyfile sur Vercel). */
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';

$name = is_string($_GET['f'] ?? null) ? $_GET['f'] : '';
$image = null;
if (preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $name)) {
    try {
        $image = query('SELECT mime, data FROM images WHERE name = ?', [$name])->fetch() ?: null;
    } catch (PDOException $e) {
        error_log('[blog] ' . $e->getMessage());
    }
}
header('X-Content-Type-Options: nosniff');
if (!$image) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Image introuvable.');
}
$etag = '"' . $name . '"';
header('ETag: ' . $etag);
header('Cache-Control: public, max-age=31536000, immutable'); // le nom change à chaque image : rien à rafraîchir
if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
    http_response_code(304);
    exit;
}
header('Content-Type: ' . $image['mime']);
echo base64_decode($image['data']);
