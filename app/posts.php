<?php
/* Articles : lecture, enregistrement, publication. */
declare(strict_types=1);

function find_post(int $id): ?array
{
    return query('SELECT * FROM posts WHERE id = ?', [$id])->fetch() ?: null;
}

function slugify(string $title): string
{
    $s = strtr(mb_strtolower($title), [
        'à' => 'a', 'á' => 'a', 'â' => 'a', 'ä' => 'a', 'ã' => 'a', 'ç' => 'c', 'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
        'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i', 'ñ' => 'n', 'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'ö' => 'o', 'õ' => 'o',
        'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ÿ' => 'y', 'œ' => 'oe', 'æ' => 'ae',
    ]);
    $s = trim(preg_replace('~[^a-z0-9]+~', '-', $s), '-');
    return trim(substr($s, 0, 90), '-') ?: 'article';
}

function unique_slug(string $title, int $id): string
{
    $base = slugify($title);
    for ($slug = $base, $n = 2; ; $slug = $base . '-' . $n++) {
        if (!query('SELECT 1 FROM posts WHERE slug = ? AND id <> ?', [$slug, $id])->fetchColumn()) {
            return $slug;
        }
    }
}

/* Champs du formulaire, nettoyés */
function post_from_form(): array
{
    return [
        'title'     => preg_replace('~\s+~u', ' ', input('title')),
        'excerpt'   => preg_replace('~\s+~u', ' ', input('excerpt')),
        'body'      => clean_html(input('body')),
        'cover'     => image_path(input('cover')),
        'cover_alt' => mb_substr(input('cover_alt'), 0, 200),
    ];
}

function validate_post(array $p, bool $publish): array
{
    $errors = [];
    if ($p['title'] === '') {
        $errors['title'] = 'Donnez un titre à votre article.';
    } elseif (mb_strlen($p['title']) > 160) {
        $errors['title'] = 'Le titre dépasse 160 caractères.';
    }
    if (mb_strlen($p['excerpt']) > 300) {
        $errors['excerpt'] = 'Le résumé dépasse 300 caractères.';
    }
    if ($publish && $p['body'] === '') {
        $errors['body'] = "Écrivez le texte de l'article avant de le publier.";
    }
    return $errors;
}

/* Enregistre et renvoie l'identifiant. L'adresse suit le titre jusqu'à la première
   publication, puis ne change plus : les liens déjà partagés restent valables. */
function save_post(array $p, ?array $old): int
{
    if ($old) {
        $slug = $old['published_at'] ? $old['slug'] : unique_slug($p['title'], (int) $old['id']);
        query(
            'UPDATE posts SET title = ?, slug = ?, excerpt = ?, body = ?, cover = ?, cover_alt = ?, updated_at = ? WHERE id = ?',
            [$p['title'], $slug, $p['excerpt'], $p['body'], $p['cover'], $p['cover_alt'], now(), $old['id']]
        );
        return (int) $old['id'];
    }
    $sql = 'INSERT INTO posts (title, slug, excerpt, body, cover, cover_alt, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)';
    $params = [$p['title'], unique_slug($p['title'], 0), $p['excerpt'], $p['body'], $p['cover'], $p['cover_alt'], now(), now()];
    if (db_driver() === 'pgsql') {
        return (int) query($sql . ' RETURNING id', $params)->fetchColumn();
    }
    query($sql, $params);
    return (int) db()->lastInsertId();
}

/* La date de première publication est conservée si l'article est retiré puis remis en ligne */
function set_status(int $id, string $status): void
{
    if ($status === 'published') {
        query("UPDATE posts SET status = 'published', published_at = COALESCE(published_at, ?) WHERE id = ?", [now(), $id]);
    } else {
        query("UPDATE posts SET status = 'draft' WHERE id = ?", [$id]);
    }
}

function delete_post(array $post): void
{
    query('DELETE FROM posts WHERE id = ?', [$post['id']]);
    delete_images_of($post);
}

/* Temps de lecture estimé : 200 mots par minute */
function reading_time(array $post): string
{
    $words = count(preg_split('/\s+/u', trim(strip_tags(str_replace('<', ' <', $post['body']))), -1, PREG_SPLIT_NO_EMPTY));
    return max(1, (int) round($words / 200)) . ' min de lecture';
}
