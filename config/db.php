<?php
declare(strict_types=1);

session_start();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

// Simple .env loader (no Composer required)
function loadEnvFile(string $path): void
{
    if (!is_file($path)) {
        return;
    }
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value, " \t\n\r\0\x0B\"'");
        if ($key !== '' && getenv($key) === false) {
            putenv("$key=$value");
            $_ENV[$key] = $value;
        }
    }
}

loadEnvFile(__DIR__ . '/../.env');

function envValue(string $key, string $default = ''): string
{
    $val = getenv($key);
    return ($val !== false) ? $val : ($_ENV[$key] ?? $default);
}

function getPDO(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $host   = envValue('DATABASE_HOST', 'localhost');
        $port   = envValue('DATABASE_PORT', '3306');
        $dbname = envValue('DATABASE_DBNAME', 'temple_db');
        $user   = envValue('DATABASE_USER', 'root');
        $pass   = envValue('DATABASE_PASSWORD', '');

        $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";
        $pdo = new PDO($dsn, $user, $pass, [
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
