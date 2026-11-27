<?php
require_once __DIR__ . '/_auth.php';

switch ($_SERVER['REQUEST_METHOD']) {

    case 'GET':
        // Who am I?
        $user = current_user();
        json_out(['id' => (int)$user['id'], 'username' => $user['username'], 'role' => $user['role']]);

    case 'POST':
        $d      = body();
        $action = $d['action'] ?? '';

        if ($action === 'register') {
            $username = trim((string)($d['username'] ?? ''));
            $password = (string)($d['password'] ?? '');
            $fullName = trim((string)($d['full_name'] ?? ''));

            if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username) || strlen($password) < 8 || $fullName === '') {
                fail(422, 'Username 3 to 30 letters, digits or _; password 8+ characters; full name required');
            }

            try {
                // Role is always student. Signup can never create a teacher.
                db()->prepare("INSERT INTO users (username, full_name, password_hash, role) VALUES (?, ?, ?, 'student')")
                    ->execute([$username, $fullName, password_hash($password, PASSWORD_DEFAULT)]);
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    fail(409, 'Username already taken');
                }
                throw $e;
            }
            json_out(['message' => 'Registered'], 201);
        }

        if ($action === 'login') {
            $stmt = db()->prepare('SELECT id, password_hash FROM users WHERE username = ?');
            $stmt->execute([trim((string)($d['username'] ?? ''))]);
            $user = $stmt->fetch();

            if (!$user || !password_verify((string)($d['password'] ?? ''), $user['password_hash'])) {
                fail(401, 'Wrong username or password');
            }
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['id'];
            json_out(['message' => 'Logged in']);
        }

        if ($action === 'logout') {
            current_user();
            $_SESSION = [];
            session_destroy();
            json_out(['message' => 'Logged out']);
        }

        fail(422, 'Action must be register, login or logout');

    default:
        fail(405, 'Method not allowed');
}