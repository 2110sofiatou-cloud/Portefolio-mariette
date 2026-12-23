<?php
/* Écriture et modification d'un article. */
declare(strict_types=1);
require __DIR__ . '/../app/admin.php';
require_login();

$old = null;
if (isset($_GET['id'])) {
    $old = find_post((int) $_GET['id']);
    if (!$old) {
        flash("Cet article n'existe plus.");
        redirect('index.php');
    }
}
$post = $old ?? ['title' => '', 'excerpt' => '', 'body' => '', 'cover' => '', 'cover_alt' => ''];
$live = $old && $old['status'] === 'published';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = input('action');
    $post = post_from_form();
    $errors = validate_post($post, $action === 'publish' || ($live && $action === 'save'));
    if (!$errors) {
        $id = save_post($post, $old);
        if ($action === 'publish') {
            set_status($id, 'published');
            flash('« ' . $post['title'] . ' » est publié.');
            redirect('index.php');
        }
        if ($action === 'unpublish') {
            set_status($id, 'draft');
        }
        flash($live && $action === 'save' ? 'Article mis à jour.' : 'Brouillon enregistré.');
        redirect('edit.php?id=' . $id);
    }
}

$tools = [
    ['h2', 'Intertitre', 'Intertitre'],
    ['h3', 'Sous-titre', 'Sous-titre'],
    ['p', 'Texte', 'Texte normal'],
    ['bold', 'Gras', 'Gras (Ctrl+B)'],
    ['italic', 'Italique', 'Italique (Ctrl+I)'],
    ['insertUnorderedList', 'Liste', 'Liste à puces'],
    ['insertOrderedList', 'Liste 1-2-3', 'Liste numérotée'],
    ['blockquote', 'Citation', 'Citation'],
    ['link', 'Lien', 'Ajouter ou modifier un lien'],
    ['image', 'Image', 'Insérer une image'],
    ['undo', 'Annuler', 'Annuler la dernière action (Ctrl+Z)'],
    ['redo', 'Rétablir', 'Rétablir (Ctrl+Y)'],
];

page_top($old ? 'Modifier un article' : 'Nouvel article', true, 'editor-page');
?>
    <form method="post" id="post-form" data-dirty="<?= $errors ? '1' : '' ?>">
      <?= csrf_field() ?>
      <div class="actions">
        <a class="back" href="index.php"><span aria-hidden="true">←</span> Articles</a>
        <p class="state"><span class="status<?= $live ? ' is-live' : '' ?>"><?= $live ? 'Publié' : 'Brouillon' ?></span> <span id="save-state" role="status"></span></p>
        <button class="link" name="action" value="preview" formaction="preview.php" formtarget="_blank" formnovalidate>Aperçu</button>
        <?php if ($live): ?>
        <button class="btn quiet" name="action" value="unpublish">Repasser en brouillon</button>
        <button class="btn" name="action" value="save">Mettre à jour</button>
        <?php else: ?>
        <button class="btn quiet" name="action" value="save">Enregistrer le brouillon</button>
        <button class="btn" name="action" value="publish">Publier</button>
        <?php endif ?>
      </div>
      <?php if ($errors): ?>
      <div class="error" role="alert"><?php foreach ($errors as $m): ?><p><?= e($m) ?></p><?php endforeach ?></div>
      <?php endif ?>

      <label class="sr" for="title">Titre</label>
      <textarea id="title" name="title" rows="1" maxlength="160" required placeholder="Titre de l'article"><?= e($post['title']) ?></textarea>

      <label for="excerpt">Résumé <small>Une ou deux phrases, affichées dans la liste des articles et lors des partages.</small></label>
      <textarea id="excerpt" name="excerpt" rows="2" maxlength="300"><?= e($post['excerpt']) ?></textarea>

      <fieldset class="cover">
        <legend>Image de couverture</legend>
        <input type="hidden" name="cover" id="cover" value="<?= e($post['cover']) ?>">
        <img id="cover-img" alt="" <?= $post['cover'] ? 'src="../' . e($post['cover']) . '"' : 'hidden' ?>>
        <div>
          <label class="btn quiet file">Choisir une image<input type="file" id="cover-file" accept="image/jpeg,image/png,image/webp"></label>
          <button type="button" class="link danger" id="cover-remove" <?= $post['cover'] ? '' : 'hidden' ?>>Retirer l'image</button>
          <p id="cover-msg" role="status"></p>
        </div>
        <label id="cover-alt-row" <?= $post['cover'] ? '' : 'hidden' ?>>Description de l'image <small>Lue aux personnes qui ne voient pas l'image.</small>
          <input name="cover_alt" maxlength="200" value="<?= e($post['cover_alt']) ?>"></label>
      </fieldset>

      <span class="label" id="body-label">Texte de l'article</span>
      <div class="toolbar" role="toolbar" aria-label="Mise en forme">
        <?php foreach ($tools as [$cmd, $text, $title]): ?><button type="button" data-cmd="<?= $cmd ?>" title="<?= e($title) ?>"><?= e($text) ?></button><?php endforeach ?>
      </div>
      <div id="editor" contenteditable="true" role="textbox" aria-multiline="true" aria-labelledby="body-label"><?= body_html($post['body'], '../') ?></div>
      <textarea name="body" id="body" hidden><?= e($post['body']) ?></textarea>
      <noscript><p class="error">Activez JavaScript dans votre navigateur pour écrire un article.</p></noscript>
    </form>

    <dialog id="link-dialog" aria-labelledby="link-h">
      <form method="dialog" class="stack">
        <h2 id="link-h">Lien</h2>
        <label>Adresse <input id="link-url" type="text" inputmode="url" placeholder="https://"></label>
        <p class="field-error" id="link-msg" role="alert"></p>
        <div class="row"><button class="btn" value="ok">Appliquer</button><button class="link danger" value="remove" id="link-remove">Retirer le lien</button><button class="link" type="button" data-close>Annuler</button></div>
      </form>
    </dialog>
    <dialog id="image-dialog" aria-labelledby="image-h">
      <form method="dialog" class="stack">
        <h2 id="image-h">Insérer une image</h2>
        <label>Fichier <small>JPG, PNG ou WebP, 15 Mo au maximum.</small><input id="image-file" type="file" accept="image/jpeg,image/png,image/webp"></label>
        <label>Description <small>Lue aux personnes qui ne voient pas l'image.</small><input id="image-alt" maxlength="200"></label>
        <label>Légende <small>Facultative, affichée sous l'image.</small><input id="image-caption" maxlength="300"></label>
        <p class="field-error" id="image-msg" role="alert"></p>
        <div class="row"><button class="btn" value="ok" id="image-ok">Insérer</button><button class="link" type="button" data-close>Annuler</button></div>
      </form>
    </dialog>
<?php page_bottom();
