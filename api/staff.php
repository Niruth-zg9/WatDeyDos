<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';

$user = requireAuth();
$pdo = getPDO();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    requirePermission($user, 'perm_staff');
    $rows = $pdo->query('SELECT * FROM staff ORDER BY created_at DESC')->fetchAll();
    $mapped = array_map(static fn($s) => [
        'id'       => $s['id'],
        'category' => $s['category'],
        'name'     => $s['name'],
        'gender'   => $s['gender'],
        'position' => $s['position'],
        'dob'      => $s['dob'] ?? '',
        'pob'      => $s['pob'],
        'idCard'   => $s['id_card'],
        'phone'    => $s['phone'],
        'address'  => $s['address'],
        'status'   => $s['status'],
        'notes'    => $s['notes'],
    ], $rows);
    jsonResponse(['data' => $mapped]);
}

if ($method === 'POST' || $method === 'PUT') {
    $data = jsonInput();
    $isUpdate = !empty($data['id']) && $method === 'PUT';
    requirePermission($user, $isUpdate ? 'can_edit' : 'can_create');

    $id = trim((string)($data['id'] ?? 'stf-' . round(microtime(true) * 1000)));
    $dob = trim((string)($data['dob'] ?? ''));

    $stmt = $pdo->prepare('
        INSERT INTO staff (id, category, name, gender, position, dob, pob, id_card, phone, address, status, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            category = VALUES(category), name = VALUES(name), gender = VALUES(gender),
            position = VALUES(position), dob = VALUES(dob), pob = VALUES(pob),
            id_card = VALUES(id_card), phone = VALUES(phone), address = VALUES(address),
            status = VALUES(status), notes = VALUES(notes)
    ');
    $stmt->execute([
        $id,
        $data['category'] ?? 'ព្រឹទ្ធាចារ្យ',
        trim((string)($data['name'] ?? '')),
        $data['gender'] ?? 'ប្រុស',
        trim((string)($data['position'] ?? '')),
        $dob === '' ? null : $dob,
        trim((string)($data['pob'] ?? '')),
        trim((string)($data['idCard'] ?? '')),
        trim((string)($data['phone'] ?? '')),
        trim((string)($data['address'] ?? '')),
        $data['status'] ?? 'កំពុងបម្រើការ',
        trim((string)($data['notes'] ?? '')),
    ]);

    jsonResponse(['ok' => true, 'id' => $id]);
}

if ($method === 'DELETE') {
    requirePermission($user, 'can_delete');
    $id = trim((string)($_GET['id'] ?? ''));
    if ($id === '') jsonResponse(['error' => 'Missing id.'], 400);
    $stmt = $pdo->prepare('DELETE FROM staff WHERE id = ?');
    $stmt->execute([$id]);
    jsonResponse(['ok' => true]);
}

jsonResponse(['error' => 'Method not allowed.'], 405);
