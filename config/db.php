<?php
declare(strict_types=1);

session_start();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

const DB_HOST = '127.0.0.1';
const DB_NAME = 'temple_db';
const DB_USER = 'root';
const DB_PASS = '';

function getPDO(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

function jsonInput(): array
{
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '{}', true);
    return is_array($data) ? $data : [];
}

function jsonResponse(array $payload, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function formatAccountOutput(array $row): array
{
    return [
        'id'       => $row['id'],
        'fullName' => $row['full_name'],
        'username' => $row['username'],
        'role'     => $row['role'],
        'isActive' => (bool)$row['is_active'],
        'permissions' => [
            'pages' => [
                'dashboard'     => (bool)$row['perm_dashboard'],
                'register'      => (bool)$row['perm_register'],
                'masterList'    => (bool)$row['perm_master_list'],
                'kutis'         => (bool)$row['perm_kutis'],
                'monthlyReport' => (bool)$row['perm_monthly_report'],
                'attendance'    => (bool)$row['perm_attendance'],
                'staff'         => (bool)$row['perm_staff'],
                'accounts'      => (bool)$row['perm_accounts'],
            ],
            'actions' => [
                'canCreate' => (bool)$row['can_create'],
                'canEdit'   => (bool)$row['can_edit'],
                'canDelete' => (bool)$row['can_delete'],
                'canExport' => (bool)$row['can_export'],
            ],
        ],
    ];
}

function requireAuth(): array
{
    if (empty($_SESSION['account_id'])) {
        jsonResponse(['error' => 'Unauthorized. Please log in.'], 401);
    }

    $stmt = getPDO()->prepare('SELECT * FROM accounts WHERE id = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([$_SESSION['account_id']]);
    $user = $stmt->fetch();

    if (!$user) {
        session_destroy();
        jsonResponse(['error' => 'Account disabled or not found.'], 401);
    }

    return $user;
}

function requirePermission(array $user, string $column): void
{
    if ($user['role'] === 'admin') {
        return;
    }
    if (empty($user[$column])) {
        jsonResponse(['error' => 'Forbidden. You do not have permission for this action.'], 403);
    }
}
