<?php
/* Administration : session, connexion, protection des formulaires, gabarit des pages. */
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/sessions.php';

const LOGIN_MAX_FAILURES = 5;
const LOGIN_WINDOW_MINUTES = 15;
const PASSWORD_MIN = 10;
const RECOVERY_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789'; // sans 0/O, 1/I/L : rien à confondre en recopiant

header('X-Robots-Tag: noindex, nofollow');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'self'; style-src 'self' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; img-src 'self' data:; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");

ini_set('session.use_strict_mode', '1');
ini_set('session.gc_maxlifetime', '28800');
session_name('mm_admin');
if (db_driver() === 'pgsql') { // en ligne, plusieurs serveurs se relaient : les sessions vont dans la base
    session_set_save_handler(new DbSessions(), true);
}
session_set_cookie_params([
    'path'     => rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') . '/',
    'secure'   => is_https(),
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_valid(): bool
{
    return hash_equals(csrf_token(), input('csrf'));
}

/* À appeler en tête de tout traitement de formulaire */
function require_csrf(): void
{
    if (!csrf_valid()) {
        http_response_code(403);
        page_top('Session expirée');
        echo '<h1>Session expirée</h1><p>Par sécurité, votre demande n\'a pas été traitée. Revenez en arrière et recommencez.</p>'
           . '<p><a class="link" href="index.php">Retour aux articles</a></p>';
        page_bottom();
        exit;
    }
}

function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (isset($_SESSION['uid'], $_SESSION['pw'])) {
            $row = query('SELECT * FROM users WHERE id = ?', [$_SESSION['uid']])->fetch();
            // Un changement de mot de passe déconnecte les autres appareils
            if ($row && hash_equals($_SESSION['pw'], hash('sha256', $row['password_hash']))) {
                $user = $row;
            }
        }
    }
    return $user;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        redirect('login.php');
    }
    ensure_schema();
    return $user;
}

function log_in(array $user): void
{
    session_regenerate_id(true);
    unset($_SESSION['csrf']);
    $_SESSION['uid'] = (int) $user['id'];
    $_SESSION['pw'] = hash('sha256', $user['password_hash']);
}

function login_blocked(): bool
{
    $since = date('Y-m-d H:i:s', time() - LOGIN_WINDOW_MINUTES * 60);
    query('DELETE FROM login_attempts WHERE attempted_at < ?', [$since]);
    return query('SELECT COUNT(*) FROM login_attempts WHERE ip = ?', [client_ip()])->fetchColumn() >= LOGIN_MAX_FAILURES;
}

const SCHEMA_VERSION = 2;

function user_exists(): bool
{
    try {
        return (bool) query('SELECT 1 FROM users LIMIT 1')->fetchColumn();
    } catch (PDOException $e) {
        if (is_missing_table($e)) {
            return false;
        }
        throw $e;
    }
}

/* Crée les tables manquantes (fichier schema propre à MySQL ou à Postgres) et complète les anciennes */
function install_schema(PDO $pdo): void
{
    $file = __DIR__ . (db_driver() === 'pgsql' ? '/schema.pgsql.sql' : '/schema.sql');
    foreach (array_filter(array_map('trim', explode(';', file_get_contents($file)))) as $sql) {
        $pdo->exec($sql);
    }
    try {
        $pdo->query('SELECT recovery_hash FROM users LIMIT 1');
    } catch (PDOException $e) { // base créée avant l'arrivée du code de secours
        $pdo->exec("ALTER TABLE users ADD recovery_hash VARCHAR(255) NOT NULL DEFAULT ''");
    }
}

/* Une fois par session : met la base à niveau après une mise à jour du site */
function ensure_schema(): void
{
    if (($_SESSION['schema'] ?? 0) < SCHEMA_VERSION) {
        install_schema(db());
        $_SESSION['schema'] = SCHEMA_VERSION;
    }
}

function username_error(string $username): string
{
    return preg_match('~^[\w.@+-]{3,60}$~u', $username) ? '' : "L'identifiant doit compter 3 à 60 caractères, sans espace.";
}

/* Crée un code de secours (16 caractères), n'en garde que l'empreinte et le met de côté pour code.php */
function new_recovery_code(int $userId): void
{
    ensure_schema();
    $code = '';
    for ($i = 0; $i < 16; $i++) {
        $code .= RECOVERY_ALPHABET[random_int(0, strlen(RECOVERY_ALPHABET) - 1)];
    }
    query('UPDATE users SET recovery_hash = ? WHERE id = ?', [password_hash($code, PASSWORD_DEFAULT), $userId]);
    $_SESSION['recovery_code'] = implode('-', str_split($code, 4));
}

/* Le code tel que saisi : minuscules, espaces et tirets acceptés */
function normalize_code(string $code): string
{
    return preg_replace('/[^A-Z0-9]/', '', strtoupper($code));
}

function record_failure(): void
{
    query('INSERT INTO login_attempts (ip, attempted_at) VALUES (?, ?)', [client_ip(), now()]);
}

function password_error(string $password, string $confirm): string
{
    if (mb_strlen($password) < PASSWORD_MIN) {
        return 'Choisissez un mot de passe de ' . PASSWORD_MIN . ' caractères au minimum.';
    }
    if (strlen($password) > 72) {
        return 'Ce mot de passe est trop long.';
    }
    return $password === $confirm ? '' : 'Les deux mots de passe ne sont pas identiques.';
}

/* Mot de passe tel que saisi : les espaces comptent */
function raw_password(string $key): string
{
    return is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
}

function flash(?string $message = null): string
{
    if ($message !== null) {
        $_SESSION['flash'] = $message;
        return '';
    }
    $m = $_SESSION['flash'] ?? '';
    unset($_SESSION['flash']);
    return $m;
}

function asset(string $path): string
{
    return e($path . '?v=' . @filemtime(__DIR__ . '/../admin/' . $path));
}

/* Petites icônes au trait, dans le style des icônes du portfolio */
function icon(string $name): string
{
    $paths = [
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'doc'  => '<path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4M9 12h6M9 16h6"/>',
        'user' => '<circle cx="12" cy="8" r="3.5"/><path d="M5 20c0-3.9 3.1-6.5 7-6.5s7 2.6 7 6.5"/>',
        'out'  => '<path d="M14 4h6v6M20 4l-9 9"/><path d="M18 14v6H4V6h6"/>',
        'exit' => '<path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10"/>',
    ];
    return '<svg class="ico" viewBox="0 0 24 24" aria-hidden="true">' . ($paths[$name] ?? '') . '</svg>';
}

function page_top(string $title, bool $withNav = false, string $class = ''): void
{
    $page = basename($_SERVER['SCRIPT_NAME']);
    $current = fn(array $pages): string => in_array($page, $pages, true) ? ' aria-current="page"' : '';
    $auth = !$withNav; // connexion, création du compte, code de secours : mise en page avec panneau vert
    ?><!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#7A8B7B">
  <title><?= e($title) ?> · Mariette Mandjan</title>
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Newsreader:ital,opsz,wght@0,6..72,400;0,6..72,500;1,6..72,400&family=Source+Sans+3:ital,wght@0,400;0,500;0,600;1,400&family=IBM+Plex+Mono:wght@500&display=swap">
  <link rel="stylesheet" href="<?= asset('assets/admin.css') ?>">
  <script src="<?= asset('assets/admin.js') ?>" defer></script>
</head>
<body class="<?= e(trim(($auth ? 'auth ' : 'app ') . $class)) ?>">
<?php if ($auth): ?>
  <aside class="auth-side">
    <a class="auth-brand" href="../">Mariette <em>Mandjan</em></a>
    <p class="mono">Espace d'écriture du blog</p>
    <svg class="auth-contour" viewBox="0 0 400 300" preserveAspectRatio="none" aria-hidden="true">
      <path d="M0 120 C 60 90, 110 150, 180 122 S 300 80, 400 112"/>
      <path d="M0 150 C 64 122, 116 182, 186 154 S 304 114, 400 144"/>
      <path d="M0 180 C 68 154, 122 214, 192 186 S 308 148, 400 176"/>
      <path d="M0 210 C 72 186, 128 246, 198 218 S 312 182, 400 208"/>
    </svg>
    <p class="auth-text">Écrire, illustrer et publier vos articles sur le portfolio.</p>
    <a class="auth-back" href="../"><span aria-hidden="true">←</span> Retour au site</a>
  </aside>
<?php else: $me = current_user(); ?>
  <header class="side">
    <a class="side-brand" href="index.php"><span>Mariette <em>Mandjan</em></span><span class="mono">Espace d'écriture</span></a>
    <a class="btn side-write" href="edit.php"><?= icon('plus') ?>Écrire un article</a>
    <nav class="side-nav" aria-label="Administration">
      <a href="index.php"<?= $current(['index.php', 'edit.php']) ?>><?= icon('doc') ?>Articles</a>
      <a href="account.php"<?= $current(['account.php', 'code.php']) ?>><?= icon('user') ?>Mon compte</a>
      <a href="../blog/" target="_blank" rel="noopener"><?= icon('out') ?>Voir le blog</a>
    </nav>
    <div class="side-foot">
      <p class="side-user"><span class="side-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($me['username'] ?? 'M', 0, 1))) ?></span><?= e($me['username'] ?? '') ?></p>
      <form method="post" action="logout.php"><?= csrf_field() ?><button class="side-logout"><?= icon('exit') ?>Se déconnecter</button></form>
    </div>
  </header>
<?php endif ?>
  <main>
<?php if ($m = flash()): ?>
    <p class="notice" role="status"><?= e($m) ?></p>
<?php endif;
}

function page_bottom(): void
{
    echo "\n  </main>\n</body>\n</html>\n";
}
