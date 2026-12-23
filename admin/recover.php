<?php
/* Identifiants perdus : le code de secours (ou la clé d'installation) permet d'en choisir de nouveaux. */
declare(strict_types=1);
require __DIR__ . '/../app/admin.php';

if (current_user()) {
    redirect('account.php');
}
if (!user_exists()) {
    redirect('setup.php');
}
upgrade_users();

$error = '';
$username = input('username');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if (login_blocked()) {
        $error = 'Trop de tentatives. Réessayez dans ' . LOGIN_WINDOW_MINUTES . ' minutes.';
    } else {
        $user = query('SELECT * FROM users ORDER BY id LIMIT 1')->fetch(); // un seul compte
        $code = normalize_code(input('code'));
        $key  = (string) config('setup_key');
        $byCode = $code !== '' && $user['recovery_hash'] !== '' && password_verify($code, $user['recovery_hash']);
        $byKey  = $key !== '' && hash_equals($key, input('code'));
        $password = raw_password('password');
        if (!$byCode && !$byKey) {
            record_failure();
            usleep(500000);
            $error = "Ce code n'est pas valide. Vérifiez-le ; si vous l'avez perdu, contactez la personne qui a installé le site.";
        } elseif (!($error = username_error($username)) && !($error = password_error($password, raw_password('confirm')))) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            query('UPDATE users SET username = ?, password_hash = ? WHERE id = ?', [$username, $hash, $user['id']]);
            query('DELETE FROM login_attempts WHERE ip = ?', [$_SERVER['REMOTE_ADDR']]);
            log_in(['id' => $user['id'], 'password_hash' => $hash]); // les autres appareils sont déconnectés
            new_recovery_code((int) $user['id']); // le code utilisé ne marche plus
            flash('Accès rétabli : vos nouveaux identifiants sont enregistrés.');
            redirect('code.php');
        }
    }
}

page_top('Identifiants oubliés', false, 'narrow');
?>
    <h1>Identifiants oubliés</h1>
    <p class="intro">Saisissez le code de secours reçu à la création du compte, puis choisissez un identifiant et un mot de passe. Vos articles ne changent pas.</p>
    <?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif ?>
    <form method="post" class="stack">
      <?= csrf_field() ?>
      <label>Code de secours <small>De la forme XXXX-XXXX-XXXX-XXXX.</small>
        <input name="code" required autocomplete="off" autocapitalize="characters" spellcheck="false"></label>
      <label>Identifiant <small>Le même qu'avant ou un nouveau.</small>
        <input name="username" required maxlength="60" autocomplete="username" value="<?= e($username) ?>"></label>
      <label>Nouveau mot de passe <small><?= PASSWORD_MIN ?> caractères au minimum.</small>
        <input type="password" name="password" required minlength="<?= PASSWORD_MIN ?>" autocomplete="new-password"></label>
      <label>Confirmer le mot de passe <input type="password" name="confirm" required autocomplete="new-password"></label>
      <button class="btn">Enregistrer et me connecter</button>
    </form>
    <p><a class="link" href="login.php">Retour à la connexion</a></p>
<?php page_bottom();
