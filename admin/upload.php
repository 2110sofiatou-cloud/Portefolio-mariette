<?php
/* Reçoit une image depuis l'éditeur ; répond en JSON. */
declare(strict_types=1);
require __DIR__ . '/../app/admin.php';

function reply(int $code, array $data): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (!current_user()) {
    reply(401, ['error' => 'Votre session a expiré. Reconnectez-vous dans un autre onglet, puis réessayez.']);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    reply(405, ['error' => 'Envoi non valide.']);
}
if (!$_POST && !$_FILES) { // PHP vide tout quand l'envoi dépasse post_max_size
    reply(413, ['error' => 'Cette image est trop lourde pour le serveur.']);
}
if (!csrf_valid()) {
    reply(403, ['error' => 'Votre session a changé. Enregistrez votre article, puis réessayez.']);
}
ensure_schema();
$file = $_FILES['image'] ?? [];
if (is_array($file['tmp_name'] ?? null)) {
    reply(400, ['error' => 'Envoyez une seule image à la fois.']);
}
try {
    reply(200, ['path' => store_image($file)]);
} catch (DomainException $e) {
    reply(422, ['error' => $e->getMessage()]);
}
