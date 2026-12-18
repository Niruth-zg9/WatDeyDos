<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';

$user = requireAuth();
$pdo = getPDO();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    requirePermission($user, 'perm_attendance');
    $rows = $pdo->query('SELECT id, att_date AS date, resident_id AS residentId, status FROM attendance')->fetchAll();
    $map = [];
    foreach ($rows as $r) {
        $map[$r['id']] = $r;
    }
    jsonResponse(['data' => $map]);
}

if ($method === 'POST') {
    requirePermission($user, 'can_edit');
    $data = jsonInput();
    $records = isset($data['records']) && is_array($data['records']) ? $data['records'] : [$data];

    $stmt = $pdo->prepare(
        'INSERT INTO attendance (id, att_date, resident_id, status)
         VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE status = VALUES(status)'
    );

    $pdo->beginTransaction();
    try {
        foreach ($records as $rec) {
            $date = trim((string)($rec['date'] ?? ''));
            $residentId = trim((string)($rec['residentId'] ?? ''));
            $status = strtoupper(trim((string)($rec['status'] ?? '')));
            if ($date === '' || $residentId === '' || !in_array($status, ['PRESENT', 'LEAVE', 'ABSENT'], true)) {
                continue;
            }
            $id = $date . '_' . $residentId;
            $stmt->execute([$id, $date, $residentId, $status]);
        }
        $pdo->commit();
        jsonResponse(['ok' => true]);
    } catch (Throwable $e) {
        $pdo->rollBack();
        jsonResponse(['error' => 'Failed to save attendance.'], 500);
    }
}

jsonResponse(['error' => 'Method not allowed.'], 405);
