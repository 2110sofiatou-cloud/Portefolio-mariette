<?php
/* Affiche une seule fois le code de secours qui vient d'être créé. */
declare(strict_types=1);
require __DIR__ . '/../app/admin.php';
$user = require_login();

$code = $_SESSION['recovery_code'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    unset($_SESSION['recovery_code']);
    redirect('index.php');
}
if ($code === '') {
    redirect('index.php');
}

page_top('Code de secours', false, 'narrow');
?>
    <h1>Votre code de secours</h1>
    <p class="intro">Si vous oubliez un jour votre mot de passe ou votre identifiant, ce code vous permettra d'en choisir de nouveaux, depuis le lien « Identifiant ou mot de passe oublié ? » de la page de connexion.</p>
    <p class="code"><?= e($code) ?></p>
    <p>Votre identifiant : <strong><?= e($user['username']) ?></strong></p>
    <p><strong>Notez ce code sur papier ou prenez-le en photo</strong>, et gardez-le ailleurs que dans ce navigateur. Il ne sera plus jamais affiché. Chaque utilisation le remplace par un nouveau.</p>
    <form method="post" class="stack">
      <?= csrf_field() ?>
      <label class="check"><input type="checkbox" required> J'ai noté mon code de secours</label>
      <button class="btn">Continuer</button>
    </form>
<?php page_bottom();
