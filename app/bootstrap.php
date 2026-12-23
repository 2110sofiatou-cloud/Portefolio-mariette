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

function config(string $key)
{
    static $config = null;
    if ($config === null) {
        $file = __DIR__ . '/config.php';
        if (!is_file($file)) {
            throw new RuntimeException('app/config.php est absent : copier config.example.php.');
        }
        $config = require $file;
    }
    return $config[$key] ?? null;
}

function connect(bool $withDatabase = true): PDO
{
    $dsn = 'mysql:host=' . config('db_host') . ';port=' . (int) (config('db_port') ?: 3306) . ';charset=utf8mb4'
         . ($withDatabase ? ';dbname=' . config('db_name') : '');
    return new PDO($dsn, config('db_user'), config('db_pass'), [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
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
