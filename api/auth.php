<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

if ($action === 'login' && $method === 'POST') {
    $data = jsonInput();
    $username = trim((string)($data['username'] ?? ''));
    $password = (string)($data['password'] ?? '');

    if ($username === '' || $password === '') {
        jsonResponse(['error' => 'Username and password are required.'], 400);
    }

    $stmt = getPDO()->prepare('SELECT * FROM accounts WHERE LOWER(username) = LOWER(?) LIMIT 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        jsonResponse(['error' => 'ឈ្មោះអ្នកប្រើប្រាស់ ឬលេខសម្ងាត់មិនត្រឹមត្រូវទេ!'], 401);
    }

    if (!(bool)$user['is_active']) {
        jsonResponse(['error' => 'គណនីនេះត្រូវបានផ្អាកបណ្ដោះអាសន្ន!'], 403);
    }

    session_regenerate_id(true);
    $_SESSION['account_id'] = $user['id'];

    jsonResponse(['user' => formatAccountOutput($user)]);
}

if ($action === 'logout' && $method === 'POST') {
    session_unset();
    session_destroy();
    jsonResponse(['ok' => true]);
}

if ($action === 'me' && $method === 'GET') {
    $user = requireAuth();
    jsonResponse(['user' => formatAccountOutput($user)]);
}

jsonResponse(['error' => 'Invalid auth action.'], 404);
