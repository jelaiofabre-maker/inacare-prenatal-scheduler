<?php
require_once '_auth.php';
require_once '_rules.php';

$pdo = db();
$user = require_login();
$method = $_SERVER['REQUEST_METHOD'];

function find_mother(PDO $pdo, int $id): ?array {
    $stmt = $pdo->prepare('SELECT * FROM mothers WHERE mother_id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function barangay_exists(PDO $pdo, int $id): bool {
    $stmt = $pdo->prepare('SELECT 1 FROM barangays WHERE barangay_id = ?');
    $stmt->execute([$id]);
    return (bool)$stmt->fetch();
}

function can_access(array $user, array $mother): bool {
    $role = $user['role'];

    // Admin can access all mother records
    if ($role === 'admin') {
        return true;
    }

    // Mother can access only her own record
    if ($role === 'mother') {
        return (int)$mother['user_id'] === (int)$user['user_id'];
    }

    // BHW and Midwife can access records in their barangay
    if ($role === 'bhw' || $role === 'midwife') {
        return (int)$mother['barangay_id'] === (int)$user['barangay_id'];
    }

    // Other roles are not allowed
    return false;
}

function validate_fields(PDO $pdo, array $d): void {
    if (isset($d['age'])) {
        if (!ctype_digit((string)$d['age']) || (int)$d['age'] < 10 || (int)$d['age'] > 60) {
            json_out(['success' => false, 'message' => 'Age must be between 10 and 60.'], 400);
        }
    }

    if (isset($d['contact_number']) && !preg_match('/^[0-9+]{7,15}$/', (string)$d['contact_number'])) {
        json_out(['success' => false, 'message' => 'Invalid contact number.'], 400);
    }

    if (isset($d['expected_delivery_date'])) {
        $edd = (string)$d['expected_delivery_date'];

        if (!is_valid_date($edd)) {
            json_out(['success' => false, 'message' => 'Date must be YYYY-MM-DD.'], 400);
        }

        if (is_past_date($edd)) {
            json_out(['success' => false, 'message' => 'Expected delivery date cannot be in the past.'], 400);
        }
    }

    if (isset($d['barangay_id']) && !barangay_exists($pdo, (int)$d['barangay_id'])) {
        json_out(['success' => false, 'message' => 'Barangay does not exist.'], 400);
    }
}

switch ($method) {

    case 'GET':
        if (isset($_GET['id'])) {
            $m = find_mother($pdo, (int)$_GET['id']);

            if (!$m) {
                json_out(['success' => false, 'message' => 'Mother not found.'], 404);
            }

            if (!can_access($user, $m)) {
                json_out(['success' => false, 'message' => 'You are not allowed to view this record.'], 403);
            }

            json_out(['success' => true, 'data' => $m]);
        }

        if ($user['role'] === 'admin') {
            $rows = $pdo->query('SELECT * FROM mothers ORDER BY mother_id')->fetchAll();

        } elseif ($user['role'] === 'mother') {
            $stmt = $pdo->prepare('SELECT * FROM mothers WHERE user_id = ? ORDER BY mother_id');
            $stmt->execute([$user['user_id']]);
            $rows = $stmt->fetchAll();

        } elseif ($user['role'] === 'bhw' || $user['role'] === 'midwife') {
            $stmt = $pdo->prepare('SELECT * FROM mothers WHERE barangay_id = ? ORDER BY mother_id');
            $stmt->execute([$user['barangay_id']]);
            $rows = $stmt->fetchAll();

        } else {
            json_out(['success' => false, 'message' => 'You are not allowed to view mother records.'], 403);
        }

        json_out(['success' => true, 'data' => $rows]);

    case 'POST':
        require_role(['admin', 'bhw', 'mother']);

        $d = json_in();

        require_fields($d, [
            'full_name',
            'age',
            'address',
            'contact_number',
            'expected_delivery_date'
        ]);

        $userId = null;

        if ($user['role'] === 'mother') {
            $d['barangay_id'] = $user['barangay_id'];
            $userId = $user['user_id'];

        } elseif ($user['role'] === 'bhw') {
            if (isset($d['barangay_id']) && (int)$d['barangay_id'] !== (int)$user['barangay_id']) {
                json_out(['success' => false, 'message' => 'BHW can only register mothers in their own barangay.'], 403);
            }

            $d['barangay_id'] = $user['barangay_id'];

        } else {
            require_fields($d, ['barangay_id']);
            $userId = $d['user_id'] ?? null;
        }

        if (empty($d['barangay_id'])) {
            json_out(['success' => false, 'message' => 'Barangay is required.'], 400);
        }

        validate_fields($pdo, $d);

        $stmt = $pdo->prepare(
            'INSERT INTO mothers (user_id, full_name, age, address, barangay_id, contact_number, expected_delivery_date)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );

        try {
            $stmt->execute([
                $userId,
                trim($d['full_name']),
                (int)$d['age'],
                trim($d['address']),
                (int)$d['barangay_id'],
                $d['contact_number'],
                $d['expected_delivery_date']
            ]);
        } catch (PDOException $e) {
            json_out(['success' => false, 'message' => 'Mother record already exists for this user, or user does not exist.'], 409);
        }

        json_out([
            'success' => true,
            'message' => 'Mother registered successfully.',
            'mother_id' => (int)$pdo->lastInsertId()
        ], 201);

    case 'PUT':
        $d = json_in();

        require_fields($d, ['mother_id']);

        $m = find_mother($pdo, (int)$d['mother_id']);

        if (!$m) {
            json_out(['success' => false, 'message' => 'Mother not found.'], 404);
        }

        if (!can_access($user, $m)) {
            json_out(['success' => false, 'message' => 'You are not allowed to update this record.'], 403);
        }

        if ($user['role'] === 'midwife') {
            $allowed = ['expected_delivery_date'];

        } elseif ($user['role'] === 'admin') {
            $allowed = [
                'full_name',
                'age',
                'address',
                'contact_number',
                'expected_delivery_date',
                'barangay_id'
            ];

        } elseif ($user['role'] === 'mother' || $user['role'] === 'bhw') {
            $allowed = [
                'full_name',
                'age',
                'address',
                'contact_number',
                'expected_delivery_date'
            ];

        } else {
            json_out(['success' => false, 'message' => 'You are not allowed to update this record.'], 403);
        }

        $d = array_intersect_key($d, array_flip($allowed));

        if (!$d) {
            json_out(['success' => false, 'message' => 'Nothing to update.'], 400);
        }

        validate_fields($pdo, $d);

        $sets = [];
        $vals = [];

        foreach ($d as $col => $val) {
            $sets[] = "$col = ?";
            $vals[] = is_string($val) ? trim($val) : $val;
        }

        $vals[] = (int)$m['mother_id'];

        $pdo->prepare(
            'UPDATE mothers SET ' . implode(', ', $sets) . ' WHERE mother_id = ?'
        )->execute($vals);

        json_out(['success' => true, 'message' => 'Mother updated successfully.']);

    default:
        json_out(['success' => false, 'message' => 'Method not allowed.'], 405);
}