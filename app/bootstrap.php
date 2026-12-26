<?php
/* Socle commun : configuration, base de données, fonctions utilitaires. */
declare(strict_types=1);

date_default_timezone_set('Africa/Porto-Novo');
mb_internal_encoding('UTF-8');
ini_set('display_errors', '0');

set_exception_handler(function (Throwable $e): void {
    error_log('[blog] ' . $e);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    $msg = $e instanceof PDOException
        ? "La base de données ne répond pas ou n'est pas encore installée."
        : 'Une erreur est survenue.';
    echo '<!doctype html><html lang="fr"><meta charset="utf-8"><title>Erreur</title><p>' . $msg . ' Réessayez dans un instant.</p></html>';
});

require __DIR__ . '/html.php';
require __DIR__ . '/images.php';
require __DIR__ . '/posts.php';

/* Réglages : app/config.php en local (XAMPP), variables d'environnement en ligne (Vercel).
   Variables reconnues : DATABASE_URL (Postgres, fournie par Neon), SITE_URL, RECOVERY_KEY. */
function config(string $key)
{
    static $config = null;
    if ($config === null) {
        $file = __DIR__ . '/config.php';
        $config = is_file($file) ? require $file : [];
        $env = [
            'database_url' => database_url_from_env(),
            'site_url'     => env('SITE_URL'),
            'setup_key'    => env('RECOVERY_KEY'),
        ];
        $config = array_merge($config, array_filter($env, fn($v) => $v !== ''));
    }
    return $config[$key] ?? null;
}

/* Adresse Postgres : noms standard de Neon, puis les mêmes avec un préfixe choisi
   à la connexion de la base dans Vercel (ex. STORAGE_DATABASE_URL). Connexion directe d'abord. */
function database_url_from_env(): string
{
    $names = ['DATABASE_URL_UNPOOLED', 'DATABASE_URL', 'POSTGRES_URL_NON_POOLING', 'POSTGRES_URL'];
    foreach ($names as $name) {
        if (env($name) !== '') {
            return env($name);
        }
    }
    $all = getenv();
    foreach ($names as $name) {
        foreach ($all as $key => $value) {
            if (str_ends_with((string) $key, '_' . $name) && str_starts_with(trim((string) $value), 'postgres')) {
                return trim((string) $value);
            }
        }
    }
    return '';
}

function env(string $name): string
{
    $v = getenv($name);
    return is_string($v) ? trim($v) : '';
}

/* « pgsql » en ligne (Postgres), « mysql » en local (XAMPP) */
function db_driver(): string
{
    return config('database_url') ? 'pgsql' : 'mysql';
}

function connect(bool $withDatabase = true): PDO
{
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    if (db_driver() === 'pgsql') {
        $url = parse_url((string) config('database_url'));
        if (!$url || empty($url['host'])) {
            throw new RuntimeException('DATABASE_URL est mal formée.');
        }
        parse_str($url['query'] ?? '', $q);
        $dsn = 'pgsql:host=' . $url['host'] . ';port=' . ($url['port'] ?? 5432)
             . ';dbname=' . ltrim($url['path'] ?? '/postgres', '/')
             . ';sslmode=' . preg_replace('/[^a-z-]/', '', $q['sslmode'] ?? 'require');
        if (!empty($q['options'])) { // Neon : « endpoint=… » quand le client ne gère pas le SNI
            $dsn .= ";options='" . str_replace("'", '', $q['options']) . "'";
        }
        $pdo = new PDO($dsn, urldecode($url['user'] ?? ''), urldecode($url['pass'] ?? ''), $options);
        $pdo->exec("SET TIME ZONE 'Africa/Porto-Novo'");
        return $pdo;
    }
    if (config('db_host') === null) {
        throw new RuntimeException('Base de données non configurée : renseigner app/config.php ou DATABASE_URL.');
    }
    $dsn = 'mysql:host=' . config('db_host') . ';port=' . (int) (config('db_port') ?: 3306) . ';charset=utf8mb4'
         . ($withDatabase ? ';dbname=' . config('db_name') : '');
    return new PDO($dsn, config('db_user'), config('db_pass'), $options);
}

/* Erreur « table absente » (base pas encore installée), pour MySQL comme pour Postgres */
function is_missing_table(PDOException $e): bool
{
    return in_array((string) ($e->errorInfo[1] ?? $e->getCode()), ['1049', '1146'], true)
        || in_array((string) $e->getCode(), ['42S02', '42P01', '3D000'], true);
}

/* Adresse du visiteur ; derrière Vercel, la vraie adresse est dans un en-tête posé par Vercel */
function client_ip(): string
{
    if (env('VERCEL') !== '') {
        foreach (['HTTP_X_VERCEL_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_X_FORWARDED_FOR'] as $h) {
            if (!empty($_SERVER[$h])) {
                return substr(trim(explode(',', $_SERVER[$h])[0]), 0, 45);
            }
        }
    }
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

function is_https(): bool
{
    if (env('VERCEL') !== '') {
        return true; // Vercel ne sert le site qu'en HTTPS
    }
    return ($_SERVER['HTTPS'] ?? '') !== '' && $_SERVER['HTTPS'] !== 'off';
}

function db(): PDO
{
    static $pdo = null;
    return $pdo ??= connect();
}

function query(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/* Comme e(), avec les espaces insécables du français : avant « : ; ! ? » » et après « « » */
function e_fr(?string $s): string
{
    return preg_replace(['/ ([:;!?»])/u', '/« /u'], ["\u{00A0}$1", "«\u{00A0}"], e($s));
}

/* Champ texte d'un formulaire ; un tableau envoyé à la place compte comme vide */
function input(string $key): string
{
    $v = $_POST[$key] ?? '';
    return is_string($v) ? trim(mb_scrub($v)) : '';
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function date_fr(?string $date): string
{
    if (!$date) {
        return '';
    }
    $months = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    $t = strtotime($date);
    $day = (int) date('j', $t);
    return ($day === 1 ? '1er' : $day) . ' ' . $months[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
}

function redirect(string $to): void
{
    header('Location: ' . $to, true, 303);
    exit;
}
