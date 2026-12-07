<?php

require_once '_auth.php';
require_once '_rules.php';

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// ========================================
// CREATE USER FUNCTION
// ========================================

function create_user(PDO $pdo, array $data, string $role): void {

    require_fields($data, ['full_name', 'username', 'password']);

    $username = trim($data['username']);

    if (!preg_match('/^[A-Za-z0-9_]{3,50}$/', $username)) {
        json_out(['success' => false, 'message' => 'Username must be 3-50 letters, numbers, or underscore.'], 400);
    }

    if (strlen($data['password']) < 6) {
        json_out(['success' => false, 'message' => 'Password must be at least 6 characters.'], 400);
    }

    $barangayId = null;

    if ($role !== 'admin') {
        require_fields($data, ['barangay_id']);

        $barangayId = (int)$data['barangay_id'];

        $check = $pdo->prepare('SELECT 1 FROM barangays WHERE barangay_id = ?');
        $check->execute([$barangayId]);

        if (!$check->fetch()) {
            json_out(['success' => false, 'message' => 'Barangay does not exist.'], 400);
        }
    }

    $dup = $pdo->prepare('SELECT 1 FROM users WHERE username = ?');
    $dup->execute([$username]);

    if ($dup->fetch()) {
        json_out(['success' => false, 'message' => 'Username already taken.'], 409);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO users (full_name, username, password, role, barangay_id) VALUES (?, ?, ?, ?, ?)'
    );

    $stmt->execute([
        trim($data['full_name']),
        $username,
        password_hash($data['password'], PASSWORD_DEFAULT),
        $role,
        $barangayId
    ]);

    json_out([
        'success' => true,
        'message' => 'User created successfully.',
        'user_id' => (int)$pdo->lastInsertId()
    ], 201);
}

// ========================================
// LOGIN
// POST ?action=login
// ========================================

if ($method === 'POST' && $action === 'login') {

    $data = json_in();
    require_fields($data, ['username', 'password']);

    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
    $stmt->execute([trim($data['username'])]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($data['password'], $user['password'])) {
        json_out([
            'success' => false,
            'message' => 'Invalid username or password.'
        ], 401);
    }

    session_regenerate_id(true);

    $_SESSION['user'] = [
        'user_id'     => (int)$user['user_id'],
        'full_name'   => $user['full_name'],
        'username'    => $user['username'],
        'role'        => $user['role'],
        'barangay_id' => $user['barangay_id'] !== null ? (int)$user['barangay_id'] : null
    ];

    json_out([
        'success' => true,
        'message' => 'Login successful.',
        'user' => $_SESSION['user']
    ]);
}


// ========================================
// LOGOUT
// POST ?action=logout
// ========================================

if ($method === 'POST' && $action === 'logout') {

    $_SESSION = [];
    session_destroy();

    json_out([
        'success' => true,
        'message' => 'Logged out.'
    ]);
}


// ========================================
// REGISTER
// POST ?action=register
// ========================================

if ($method === 'POST' && $action === 'register') {

    create_user($pdo, json_in(), 'mother');
}


// ========================================
// GET CURRENT USER
// GET ?action=me
// ========================================

if ($method === 'GET' && $action === 'me') {

    json_out([
        'success' => true,
        'user' => require_login()
    ]);
}


// ========================================
// ADMIN - LIST ALL USERS
// GET
// ========================================

if ($method === 'GET') {

    require_role(['admin']);

    $rows = $pdo->query(
        'SELECT user_id, full_name, username, role,
         barangay_id, created_at
         FROM users ORDER BY user_id'
    )->fetchAll();

    json_out([
        'success' => true,
        'data' => $rows
    ]);
}


// ========================================
// ADMIN - CREATE USER
// POST
// ========================================

if ($method === 'POST') {

    require_role(['admin']);

    $data = json_in();
    require_fields($data, ['role']);

    if (!in_array($data['role'], ['mother', 'bhw', 'midwife', 'admin'], true)) {
        json_out([
            'success' => false,
            'message' => 'Invalid role.'
        ], 400);
    }

    create_user($pdo, $data, $data['role']);
}


// ========================================
// METHOD NOT ALLOWED
// ========================================

json_out([
    'success' => false,
    'message' => 'Method not allowed.'
], 405);