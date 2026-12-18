<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';

$user = requireAuth();
$pdo = getPDO();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $rows = $pdo->query('SELECT id, name, master, capacity, sort_order FROM kuts ORDER BY sort_order ASC, name ASC')->fetchAll();
    jsonResponse(['data' => $rows]);
}

if ($method === 'POST') {
    requirePermission($user, 'can_create');
    $data = jsonInput();

    if (($data['action'] ?? '') === 'init_defaults') {
        $defaults = [
            ['kut-meru', 'កុដិមេរុ', 'ព្រះគ្រូចៅអធិការ', 15, 1],
            ['kut-1',    'កុដិលេខ១', 'មិនទាន់កំណត់',     12, 2],
            ['kut-2',    'កុដិលេខ២', 'មិនទាន់កំណត់',     12, 3],
            ['kut-3',    'កុដិលេខ៣', 'មិនទាន់កំណត់',     12, 4],
            ['kut-4',    'កុដិលេខ៤', 'មិនទាន់កំណត់',     12, 5],
            ['kut-5',    'កុដិលេខ៥', 'មិនទាន់កំណត់',     12, 6],
            ['kut-pali', 'កុដិសាលាបាលី', 'ព្រះគ្រូធម្មាចារ្យ', 20, 7],
            ['kut-7',    'កុដិលេខ៧', 'មិនទាន់កំណត់',     12, 8],
        ];
        $stmt = $pdo->prepare(
            'INSERT INTO kuts (id, name, master, capacity, sort_order) VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE name = VALUES(name), capacity = VALUES(capacity)'
        );
        foreach ($defaults as $k) {
            $stmt->execute($k);
        }
        jsonResponse(['ok' => true]);
    }

    $id = trim((string)($data['id'] ?? 'kut-' . round(microtime(true) * 1000)));
    $name = trim((string)($data['name'] ?? ''));
    if ($name === '') {
        jsonResponse(['error' => 'Kuti name is required.'], 400);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO kuts (id, name, master, capacity, sort_order) VALUES (?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE name = VALUES(name), master = VALUES(master), capacity = VALUES(capacity)'
    );
    $stmt->execute([
        $id,
        $name,
        trim((string)($data['master'] ?? 'មិនទាន់កំណត់')),
        max(1, (int)($data['capacity'] ?? 12)),
        (int)($data['sortOrder'] ?? 99),
    ]);
    jsonResponse(['ok' => true, 'id' => $id], 201);
}

if ($method === 'DELETE') {
    requirePermission($user, 'can_delete');
    $id = trim((string)($_GET['id'] ?? ''));
    if ($id === '') jsonResponse(['error' => 'Missing id.'], 400);
    $stmt = $pdo->prepare('DELETE FROM kuts WHERE id = ?');
    $stmt->execute([$id]);
    jsonResponse(['ok' => true]);
}

jsonResponse(['error' => 'Method not allowed.'], 405);
