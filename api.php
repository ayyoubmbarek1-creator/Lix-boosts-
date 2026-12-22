<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(int $status, array $data): never {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') respond(405, ['error' => 'Méthode non autorisée.']);
$key = getenv('ZEFAME_API_KEY');
if (!$key) respond(503, ['error' => 'La clé API doit être configurée côté hébergement (ZEFAME_API_KEY).']);
$input = json_decode(file_get_contents('php://input') ?: '', true);
if (!is_array($input)) respond(400, ['error' => 'Requête JSON invalide.']);
$action = $input['action'] ?? '';
$allowed = ['balance', 'services', 'add', 'status'];
if (!in_array($action, $allowed, true)) respond(400, ['error' => 'Action inconnue.']);

$params = ['key' => $key, 'action' => $action];
if ($action === 'add') {
    $service = filter_var($input['service'] ?? null, FILTER_VALIDATE_INT);
    $quantity = filter_var($input['quantity'] ?? null, FILTER_VALIDATE_INT);
    $link = filter_var($input['link'] ?? '', FILTER_VALIDATE_URL);
    if (!$service || !$quantity || !$link) respond(400, ['error' => 'Service, lien et quantité valides obligatoires.']);
    $params += ['service' => $service, 'link' => $link, 'quantity' => $quantity];
    foreach (['comments', 'username'] as $field) {
        if (isset($input[$field]) && is_string($input[$field])) $params[$field] = $input[$field];
    }
} elseif ($action === 'status') {
    $order = filter_var($input['order'] ?? null, FILTER_VALIDATE_INT);
    if (!$order) respond(400, ['error' => 'Identifiant de commande invalide.']);
    $params['order'] = $order;
}

$ch = curl_init('https://zefame.com/api/v2');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query($params),
    CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT => 25,
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_SSL_VERIFYHOST => 2,
]);
$result = curl_exec($ch);
$curlError = curl_error($ch);
$httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
if ($result === false) respond(502, ['error' => 'Connexion au fournisseur impossible.']);
$data = json_decode($result, true);
if (!is_array($data)) respond(502, ['error' => 'Réponse fournisseur invalide.']);
if ($httpCode >= 400 || isset($data['error'])) respond(502, ['error' => (string)($data['error'] ?? 'Erreur du fournisseur.')]);
echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
