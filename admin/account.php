<?php
/* Mon compte : identifiant, mot de passe et code de secours. */
declare(strict_types=1);
require __DIR__ . '/../app/admin.php';
$user = require_login();
upgrade_users();
$user = query('SELECT * FROM users WHERE id = ?', [$user['id']])->fetch();

$error = '';
$username = $_SERVER['REQUEST_METHOD'] === 'POST' ? input('username') : $user['username'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $new = raw_password('password');
    if (!password_verify(raw_password('current'), $user['password_hash'])) {
        usleep(500000);
        $error = 'Le mot de passe actuel est incorrect.';
    } elseif (!($error = username_error($username)) && !($error = $new !== '' ? password_error($new, raw_password('confirm')) : '')) {
        query('UPDATE users SET username = ? WHERE id = ?', [$username, $user['id']]);
        $done = [];
        if ($username !== $user['username']) {
            $done[] = 'identifiant modifié';
        }
        if ($new !== '') {
            $user['password_hash'] = password_hash($new, PASSWORD_DEFAULT);
            query('UPDATE users SET password_hash = ? WHERE id = ?', [$user['password_hash'], $user['id']]);
            log_in($user);
            $done[] = 'mot de passe modifié, vos autres appareils sont déconnectés';
        }
        if (!empty($_POST['new_code'])) {
            new_recovery_code((int) $user['id']);
            flash($done ? ucfirst(implode(' ; ', $done)) . '.' : 'Nouveau code de secours créé.');
            redirect('code.php');
        }
        flash($done ? ucfirst(implode(' ; ', $done)) . '.' : 'Aucun changement.');
        redirect('account.php');
    }
}

page_top('Mon compte', true, 'narrow');
?>
    <h1>Mon compte</h1>
    <?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif ?>
    <?php if ($user['recovery_hash'] === ''): ?>
    <p class="error">Vous n'avez pas de code de secours : cochez la case plus bas pour en créer un, sinon un oubli de mot de passe vous bloquerait.</p>
    <?php endif ?>
    <form method="post" class="stack">
      <?= csrf_field() ?>
      <label>Identifiant <input name="username" required maxlength="60" autocomplete="username" value="<?= e($username) ?>"></label>
      <fieldset>
        <legend>Changer le mot de passe <small>Laissez vide pour garder l'actuel. <?= PASSWORD_MIN ?> caractères au minimum.</small></legend>
        <label>Nouveau mot de passe <input type="password" name="password" minlength="<?= PASSWORD_MIN ?>" autocomplete="new-password"></label>
        <label>Confirmer le nouveau mot de passe <input type="password" name="confirm" autocomplete="new-password"></label>
      </fieldset>
      <label class="check"><input type="checkbox" name="new_code" value="1"<?= $user['recovery_hash'] === '' ? ' checked' : '' ?>> Créer un nouveau code de secours (l'ancien ne marchera plus)</label>
      <label>Mot de passe actuel <small>Pour confirmer que c'est bien vous.</small>
        <input type="password" name="current" required autocomplete="current-password"></label>
      <button class="btn">Enregistrer</button>
    </form>
<?php page_bottom();
