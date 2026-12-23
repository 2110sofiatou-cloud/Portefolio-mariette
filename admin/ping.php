<?php
/* Garde la session ouverte pendant l'écriture et redonne le jeton du formulaire
   après une reconnexion dans un autre onglet. */
declare(strict_types=1);
require __DIR__ . '/../app/admin.php';

$ok = (bool) current_user();
http_response_code($ok ? 200 : 401);
header('Content-Type: application/json');
echo json_encode($ok ? ['csrf' => csrf_token()] : []);
