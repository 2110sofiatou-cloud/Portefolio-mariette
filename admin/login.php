<?php
declare(strict_types=1);
require __DIR__ . '/../app/admin.php';

if (current_user()) {
    redirect('index.php');
}
if (!user_exists()) {
    redirect('setup.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if (login_blocked()) {
        $error = 'Trop de tentatives. Réessayez dans ' . LOGIN_WINDOW_MINUTES . ' minutes.';
    } else {
        $password = raw_password('password');
        $user = query('SELECT * FROM users WHERE username = ?', [input('username')])->fetch();
        if ($user) {
            $ok = password_verify($password, $user['password_hash']);
        } else {
            password_hash('x', PASSWORD_DEFAULT); // même durée de réponse si l'identifiant n'existe pas
            $ok = false;
        }
        if ($ok) {
            query('DELETE FROM login_attempts WHERE ip = ?', [$_SERVER['REMOTE_ADDR']]);
            if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                $user['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
                query('UPDATE users SET password_hash = ? WHERE id = ?', [$user['password_hash'], $user['id']]);
            }
            log_in($user);
            redirect('index.php');
        }
        query('INSERT INTO login_attempts (ip, attempted_at) VALUES (?, ?)', [$_SERVER['REMOTE_ADDR'], now()]);
        $error = 'Identifiant ou mot de passe incorrect.';
    }
}

page_top('Connexion', false, 'narrow');
?>
    <h1>Connexion</h1>
    <p class="intro">Connectez-vous pour écrire et publier vos articles.</p>
    <?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif ?>
    <form method="post" class="stack">
      <?= csrf_field() ?>
      <label>Identifiant <input name="username" required autocomplete="username" value="<?= e(input('username')) ?>"></label>
      <label>Mot de passe <input type="password" name="password" required autocomplete="current-password"></label>
      <button class="btn">Se connecter</button>
    </form>
    <p><a class="link" href="recover.php">Identifiant ou mot de passe oublié ?</a></p>
<?php page_bottom();
