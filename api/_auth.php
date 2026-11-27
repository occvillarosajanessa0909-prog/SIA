<?php
declare(strict_types=1);

require_once __DIR__ . '/_db.php';

header('Content-Type: application/json');

// Lets the React app on another port send the session cookie.
header('Access-Control-Allow-Origin: ' . config()['cors_origin']);
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

session_start();

function json_out(mixed $data, int $code = 200): never
{
    http_response_code($code);
    echo json_encode($data);
    exit;
}

function fail(int $code, string $message): never
{
    json_out(['error' => $message], $code);
}

// Reads the JSON body. Returns an empty array if there is none.
function body(): array
{
    $data = json_decode(file_get_contents('php://input') ?: '', true);
    return is_array($data) ? $data : [];
}

// Returns the logged-in user, or 401 if nobody is logged in.
function current_user(): array
{
    static $user = null;
    if ($user === null) {
        if (empty($_SESSION['user_id'])) {
            fail(401, 'Login required');
        }
        $stmt = db()->prepare('SELECT id, username, role FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch() ?: fail(401, 'Login required');
    }
    return $user;
}

// 403 if the logged-in user has the wrong role.
function require_role(array $user, string $role): void
{
    if ($user['role'] !== $role) {
        fail(403, 'Forbidden');
    }
}