<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';

$user = requireAuth();
requirePermission($user, 'perm_accounts');

$pdo = getPDO();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $rows = $pdo->query('SELECT * FROM accounts ORDER BY created_at ASC')->fetchAll();
    jsonResponse(['data' => array_map('formatAccountOutput', $rows)]);
}

if ($method === 'POST') {
    $data = jsonInput();
    $id = trim((string)($data['id'] ?? 'acc-' . round(microtime(true) * 1000)));
    $fullName = trim((string)($data['fullName'] ?? ''));
    $username = trim((string)($data['username'] ?? ''));
    $password = (string)($data['password'] ?? '');
    $role = in_array($data['role'] ?? '', ['admin', 'manager', 'staff', 'viewer'], true) ? $data['role'] : 'viewer';
    $isActive = !isset($data['isActive']) || $data['isActive'] ? 1 : 0;

    if ($fullName === '' || $username === '') {
        jsonResponse(['error' => 'Full name and username are required.'], 400);
    }

    $pages = $data['permissions']['pages'] ?? [];
    $actions = $data['permissions']['actions'] ?? [];

    $chk = $pdo->prepare('SELECT id, password_hash FROM accounts WHERE id = ? LIMIT 1');
    $chk->execute([$id]);
    $existing = $chk->fetch();

    if ($existing) {
        $hash = $password !== '' ? password_hash($password, PASSWORD_DEFAULT) : $existing['password_hash'];
        $stmt = $pdo->prepare('
            UPDATE accounts SET
                full_name = ?, username = ?, password_hash = ?, role = ?, is_active = ?,
                perm_dashboard = ?, perm_register = ?, perm_master_list = ?, perm_kutis = ?,
                perm_monthly_report = ?, perm_attendance = ?, perm_staff = ?, perm_accounts = ?,
                can_create = ?, can_edit = ?, can_delete = ?, can_export = ?
            WHERE id = ?
        ');
        $stmt->execute([
            $fullName, $username, $hash, $role, $isActive,
            !empty($pages['dashboard']) ? 1 : 0,
            !empty($pages['register']) ? 1 : 0,
            !empty($pages['masterList']) ? 1 : 0,
            !empty($pages['kutis']) ? 1 : 0,
            !empty($pages['monthlyReport']) ? 1 : 0,
            !empty($pages['attendance']) ? 1 : 0,
            !empty($pages['staff']) ? 1 : 0,
            !empty($pages['accounts']) ? 1 : 0,
            !empty($actions['canCreate']) ? 1 : 0,
            !empty($actions['canEdit']) ? 1 : 0,
            !empty($actions['canDelete']) ? 1 : 0,
            !empty($actions['canExport']) ? 1 : 0,
            $id,
        ]);
    } else {
        if ($password === '') {
            jsonResponse(['error' => 'Password is required for new accounts.'], 400);
        }
        $stmt = $pdo->prepare('
            INSERT INTO accounts (
                id, full_name, username, password_hash, role, is_active,
                perm_dashboard, perm_register, perm_master_list, perm_kutis,
                perm_monthly_report, perm_attendance, perm_staff, perm_accounts,
                can_create, can_edit, can_delete, can_export
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $id, $fullName, $username, password_hash($password, PASSWORD_DEFAULT), $role, $isActive,
            !empty($pages['dashboard']) ? 1 : 0,
            !empty($pages['register']) ? 1 : 0,
            !empty($pages['masterList']) ? 1 : 0,
            !empty($pages['kutis']) ? 1 : 0,
            !empty($pages['monthlyReport']) ? 1 : 0,
            !empty($pages['attendance']) ? 1 : 0,
            !empty($pages['staff']) ? 1 : 0,
            !empty($pages['accounts']) ? 1 : 0,
            !empty($actions['canCreate']) ? 1 : 0,
            !empty($actions['canEdit']) ? 1 : 0,
            !empty($actions['canDelete']) ? 1 : 0,
            !empty($actions['canExport']) ? 1 : 0,
        ]);
    }

    jsonResponse(['ok' => true, 'id' => $id]);
}

if ($method === 'DELETE') {
    $id = trim((string)($_GET['id'] ?? ''));
    if ($id === '' || $id === 'acc-super-admin') {
        jsonResponse(['error' => 'Cannot delete this account.'], 400);
    }
    $stmt = $pdo->prepare('DELETE FROM accounts WHERE id = ?');
    $stmt->execute([$id]);
    jsonResponse(['ok' => true]);
}

jsonResponse(['error' => 'Method not allowed.'], 405);
