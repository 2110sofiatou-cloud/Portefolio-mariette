<?php
/* Images des articles : chaque fichier est redessiné par le serveur, ce qui
   élimine tout contenu caché et les données GPS des photos de téléphone.
   Elles sont rangées dans la base (table images) : en ligne, le serveur ne garde aucun fichier.
   Leur adresse reste « uploads/blog/<nom> » ; media.php les sert. */
declare(strict_types=1);

const IMAGE_DIR = __DIR__ . '/../uploads/blog'; // anciennes images enregistrées en fichiers
const IMAGE_MAX_BYTES = 15 * 1024 * 1024;
const IMAGE_MAX_PIXELS = 40000000;
const IMAGE_MAX_SIDE = 1600;

/* « ../uploads/blog/x.jpg » → « uploads/blog/x.jpg » ; vide si ce n'est pas une image du blog */
function image_path(string $src): string
{
    return preg_match('~^(?:\.\./)?(uploads/blog/[a-f0-9]{32}\.(?:jpg|png|webp))$~', trim($src), $m) ? $m[1] : '';
}

/* Enregistre l'image envoyée et renvoie son chemin ; lève une DomainException lisible sinon */
function store_image(array $file): string
{
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE || ($file['size'] ?? 0) > IMAGE_MAX_BYTES) {
        throw new DomainException('Cette image est trop lourde (15 Mo au maximum).');
    }
    if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        throw new DomainException("L'image n'a pas été reçue. Réessayez.");
    }
    $tmp = $file['tmp_name'];
    $info = @getimagesize($tmp);
    $types = [
        IMAGETYPE_JPEG => ['jpg', 'imagecreatefromjpeg'],
        IMAGETYPE_PNG  => ['png', 'imagecreatefrompng'],
        IMAGETYPE_WEBP => ['webp', 'imagecreatefromwebp'],
    ];
    if (!$info || !isset($types[$info[2]]) || !function_exists($types[$info[2]][1])) {
        throw new DomainException('Format non pris en charge. Utilisez une image JPG, PNG ou WebP.');
    }
    [$width, $height, $type] = $info;
    if ($width * $height > IMAGE_MAX_PIXELS) {
        throw new DomainException('Cette image est trop grande (40 mégapixels au maximum).');
    }
    @ini_set('memory_limit', '512M');
    [$ext, $create] = $types[$type];
    $img = @$create($tmp);
    if (!$img) {
        throw new DomainException('Cette image est illisible ou abîmée.');
    }

    $ratio = min(1, IMAGE_MAX_SIDE / max($width, $height));
    $w = max(1, (int) round($width * $ratio));
    $h = max(1, (int) round($height * $ratio));
    $copy = imagecreatetruecolor($w, $h);
    if ($ext !== 'jpg') {
        imagealphablending($copy, false);
        imagesavealpha($copy, true);
    }
    imagecopyresampled($copy, $img, 0, 0, 0, 0, $w, $h, $width, $height);
    unset($img);

    if ($ext === 'jpg' && function_exists('exif_read_data')) { // photo de téléphone prise de côté
        $orientation = (int) ((@exif_read_data($tmp) ?: [])['Orientation'] ?? 1);
        $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;
        if ($angle) {
            $copy = imagerotate($copy, $angle, 0);
        }
    }

    ob_start();
    $ok = $ext === 'jpg' ? imagejpeg($copy, null, 84) : ($ext === 'png' ? imagepng($copy, null, 7) : imagewebp($copy, null, 84));
    $bytes = (string) ob_get_clean();
    if (!$ok || $bytes === '') {
        throw new DomainException("Le serveur n'a pas pu enregistrer l'image.");
    }
    $name = bin2hex(random_bytes(16)) . '.' . $ext;
    $mime = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][$ext];
    query('INSERT INTO images (name, mime, data, created_at) VALUES (?, ?, ?, ?)', [$name, $mime, base64_encode($bytes), now()]);
    return 'uploads/blog/' . $name;
}

/* Supprime les images d'un article supprimé, sauf celles qu'un autre article utilise */
function delete_images_of(array $post): void
{
    preg_match_all('~uploads/blog/[a-f0-9]{32}\.(?:jpg|png|webp)~', $post['body'] . ' ' . $post['cover'], $m);
    foreach (array_unique($m[0]) as $path) {
        $used = query('SELECT COUNT(*) FROM posts WHERE cover = ? OR body LIKE ?', [$path, '%' . $path . '%'])->fetchColumn();
        if (!$used) {
            query('DELETE FROM images WHERE name = ?', [basename($path)]);
            @unlink(__DIR__ . '/../' . $path);
        }
    }
}
