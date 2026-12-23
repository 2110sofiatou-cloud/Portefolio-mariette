<?php
/* Première installation : crée les tables et l'unique compte. Se ferme dès que le compte existe,
   la création n'est donc possible qu'une fois, juste après la mise en ligne. */
declare(strict_types=1);
require __DIR__ . '/../app/admin.php';

if (user_exists()) {
    redirect('login.php');
}

$error = '';
$username = input('username');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $password = raw_password('password');
    if (!($error = username_error($username)) && !($error = password_error($password, raw_password('confirm')))) {
        try {
            $pdo = connect();
        } catch (PDOException $e) {
            if ((int) $e->getCode() !== 1049) {
                throw $e;
            }
            $name = str_replace('`', '', (string) config('db_name'));
            connect(false)->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo = connect();
        }
        foreach (array_filter(array_map('trim', explode(';', file_get_contents(__DIR__ . '/../app/schema.sql')))) as $sql) {
            $pdo->exec($sql);
        }
        if (user_exists()) { // un autre envoi vient de créer le compte
            redirect('login.php');
        }
        query('INSERT INTO users (username, password_hash, created_at) VALUES (?, ?, ?)', [$username, password_hash($password, PASSWORD_DEFAULT), now()]);
        $user = query('SELECT * FROM users WHERE username = ?', [$username])->fetch();
        log_in($user);
        new_recovery_code((int) $user['id']);
        flash('Votre compte est créé.');
        redirect('code.php');
    }
}

page_top('Créer votre compte', false, 'narrow');
?>
    <h1>Créer votre compte</h1>
    <p class="intro">Choisissez l'identifiant et le mot de passe qui vous serviront à écrire vos articles. Cette page ne sert qu'une fois. À la fin, un code de secours vous sera donné pour le cas où vous les oublieriez.</p>
    <?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif ?>
    <form method="post" class="stack">
      <?= csrf_field() ?>
      <label>Identifiant <input name="username" required maxlength="60" autocomplete="username" value="<?= e($username) ?>"></label>
      <label>Mot de passe <small><?= PASSWORD_MIN ?> caractères au minimum.</small>
        <input type="password" name="password" required minlength="<?= PASSWORD_MIN ?>" autocomplete="new-password"></label>
      <label>Confirmer le mot de passe <input type="password" name="confirm" required autocomplete="new-password"></label>
      <button class="btn">Créer le compte</button>
    </form>
<?php page_bottom();
