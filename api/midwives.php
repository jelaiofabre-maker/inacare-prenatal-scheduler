<?php
require_once '_auth.php';
require_once '_rules.php';

$pdo = db();
$user = require_login();
$method = $_SERVER['REQUEST_METHOD'];

function barangay_exists(PDO $pdo, int $id): bool {
    $stmt = $pdo->prepare('SELECT 1 FROM barangays WHERE barangay_id = ?');
    $stmt->execute([$id]);
    return (bool)$stmt->fetch();
}

$select = 'SELECT m.midwife_id, m.user_id, m.full_name, m.barangay_id, b.barangay_name
           FROM midwives m
           JOIN barangays b ON b.barangay_id = m.barangay_id';

switch ($method) {

    case 'GET':
        if (isset($_GET['id'])) {
            $stmt = $pdo->prepare($select . ' WHERE m.midwife_id = ?');
            $stmt->execute([(int)$_GET['id']]);
            $m = $stmt->fetch();

            if (!$m) {
                json_out(['success' => false, 'message' => 'Midwife not found.'], 404);
            }

            if (!in_array($user['role'], ['admin', 'bhw', 'midwife', 'mother'], true)) {
                json_out(['success' => false, 'message' => 'You are not allowed to view this midwife.'], 403);
            }

            if ($user['role'] !== 'admin' && (int)$m['barangay_id'] !== (int)$user['barangay_id']) {
                json_out(['success' => false, 'message' => 'You are not allowed to view this midwife.'], 403);
            }

            json_out(['success' => true, 'data' => $m]);
        }

        if ($user['role'] === 'admin') {
            if (isset($_GET['barangay_id'])) {
                $stmt = $pdo->prepare($select . ' WHERE m.barangay_id = ? ORDER BY m.midwife_id');
                $stmt->execute([(int)$_GET['barangay_id']]);
            } else {
                $stmt = $pdo->query($select . ' ORDER BY m.midwife_id');
            }

        } elseif (in_array($user['role'], ['bhw', 'midwife', 'mother'], true)) {
            $stmt = $pdo->prepare($select . ' WHERE m.barangay_id = ? ORDER BY m.midwife_id');
            $stmt->execute([$user['barangay_id']]);

        } else {
            json_out(['success' => false, 'message' => 'You are not allowed to view midwife records.'], 403);
        }

        json_out(['success' => true, 'data' => $stmt->fetchAll()]);

    case 'POST':
        require_role(['admin']);
        $d = json_in();
        require_fields($d, ['user_id', 'full_name', 'barangay_id']);

        $u = $pdo->prepare('SELECT user_id, role, barangay_id FROM users WHERE user_id = ?');
        $u->execute([(int)$d['user_id']]);
        $account = $u->fetch();

        if (!$account || $account['role'] !== 'midwife') {
            json_out(['success' => false, 'message' => 'User must exist and have the midwife role.'], 400);
        }
        if (!barangay_exists($pdo, (int)$d['barangay_id'])) {
            json_out(['success' => false, 'message' => 'Barangay does not exist.'], 400);
        }
        if ((int)$account['barangay_id'] !== (int)$d['barangay_id']) {
            json_out(['success' => false, 'message' => "Barangay must match the user's barangay."], 400);
        }

        $dup = $pdo->prepare('SELECT 1 FROM midwives WHERE user_id = ?');
        $dup->execute([(int)$d['user_id']]);
        if ($dup->fetch()) {
            json_out(['success' => false, 'message' => 'This user is already a midwife.'], 409);
        }

        $pdo->prepare('INSERT INTO midwives (user_id, full_name, barangay_id) VALUES (?, ?, ?)')
            ->execute([(int)$d['user_id'], trim($d['full_name']), (int)$d['barangay_id']]);

        json_out([
            'success' => true,
            'message' => 'Midwife added successfully.',
            'midwife_id' => (int)$pdo->lastInsertId()
        ], 201);

    case 'PUT':
        require_role(['admin']);
        $d = json_in();
        require_fields($d, ['midwife_id']);

        $stmt = $pdo->prepare('SELECT * FROM midwives WHERE midwife_id = ?');
        $stmt->execute([(int)$d['midwife_id']]);
        $m = $stmt->fetch();
        if (!$m) json_out(['success' => false, 'message' => 'Midwife not found.'], 404);

        $name = isset($d['full_name']) ? trim($d['full_name']) : $m['full_name'];
        $bid  = isset($d['barangay_id']) ? (int)$d['barangay_id'] : (int)$m['barangay_id'];

        if ($name === '') {
            json_out(['success' => false, 'message' => 'Name cannot be empty.'], 400);
        }
        if (!barangay_exists($pdo, $bid)) {
            json_out(['success' => false, 'message' => 'Barangay does not exist.'], 400);
        }

        $pdo->beginTransaction();
        $pdo->prepare('UPDATE midwives SET full_name = ?, barangay_id = ? WHERE midwife_id = ?')
            ->execute([$name, $bid, (int)$m['midwife_id']]);
        $pdo->prepare('UPDATE users SET barangay_id = ? WHERE user_id = ?')
            ->execute([$bid, (int)$m['user_id']]);
        $pdo->commit();

        json_out(['success' => true, 'message' => 'Midwife updated successfully.']);

    default:
        json_out(['success' => false, 'message' => 'Method not allowed.'], 405);
}