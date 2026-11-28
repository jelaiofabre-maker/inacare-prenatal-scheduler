<?php
require_once '_auth.php';
require_once '_rules.php';

$pdo = db();
$user = require_login();
$method = $_SERVER['REQUEST_METHOD'];

$select = 'SELECT s.schedule_id, s.midwife_id, m.full_name AS midwife_name,
                  s.barangay_id, b.barangay_name,
                  s.schedule_date, s.start_time, s.end_time, s.status
           FROM midwife_schedules s
           JOIN midwives m ON m.midwife_id = s.midwife_id
           JOIN barangays b ON b.barangay_id = s.barangay_id';

function find_midwife(PDO $pdo, int $id): ?array {
    $stmt = $pdo->prepare('SELECT midwife_id, user_id, barangay_id FROM midwives WHERE midwife_id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function my_midwife_id(PDO $pdo, array $user): ?int {
    $stmt = $pdo->prepare('SELECT midwife_id FROM midwives WHERE user_id = ?');
    $stmt->execute([(int)$user['user_id']]);
    $row = $stmt->fetch();
    return $row ? (int)$row['midwife_id'] : null;
}

function normalize_time(string $t): string {
    $t = trim($t);
    return strlen($t) === 5 ? $t . ':00' : $t;
}

function has_overlap(PDO $pdo, int $midwifeId, string $date, string $start, string $end, int $excludeId = 0): bool {
    $stmt = $pdo->prepare(
        'SELECT 1 FROM midwife_schedules
         WHERE midwife_id = ? AND schedule_date = ?
           AND start_time < ? AND end_time > ?
           AND schedule_id <> ?'
    );
    $stmt->execute([$midwifeId, $date, $end, $start, $excludeId]);
    return (bool)$stmt->fetch();
}

function validate_times(string $start, string $end): void {
    if (!is_valid_time($start) || !is_valid_time($end)) {
        json_out(['success' => false, 'message' => 'Invalid time format. Use HH:MM or HH:MM:SS.'], 400);
    }
    if ($end <= $start) {
        json_out(['success' => false, 'message' => 'End time must be after start time.'], 400);
    }
}

switch ($method) {

    case 'GET':
        if (isset($_GET['id'])) {
            $stmt = $pdo->prepare($select . ' WHERE s.schedule_id = ?');
            $stmt->execute([(int)$_GET['id']]);
            $s = $stmt->fetch();
            if (!$s) json_out(['success' => false, 'message' => 'Schedule not found.'], 404);
            if ($user['role'] !== 'admin' && (int)$s['barangay_id'] !== (int)$user['barangay_id']) {
                json_out(['success' => false, 'message' => 'You are not allowed to view this schedule.'], 403);
            }
            json_out(['success' => true, 'data' => $s]);
        }

        $where = [];
        $params = [];

        if ($user['role'] !== 'admin') {
            $where[] = 's.barangay_id = ?';
            $params[] = (int)$user['barangay_id'];
        } elseif (isset($_GET['barangay_id'])) {
            $where[] = 's.barangay_id = ?';
            $params[] = (int)$_GET['barangay_id'];
        }
        if (isset($_GET['midwife_id'])) {
            $where[] = 's.midwife_id = ?';
            $params[] = (int)$_GET['midwife_id'];
        }
        if (isset($_GET['date'])) {
            $where[] = 's.schedule_date = ?';
            $params[] = $_GET['date'];
        }
        if (isset($_GET['status'])) {
            if (!in_array($_GET['status'], ['available', 'unavailable'], true)) {
                json_out(['success' => false, 'message' => 'Invalid status.'], 400);
            }
            $where[] = 's.status = ?';
            $params[] = $_GET['status'];
        }

        $sql = $select . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
             . ' ORDER BY s.schedule_date, s.start_time';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        json_out(['success' => true, 'data' => $stmt->fetchAll()]);

    case 'POST':
        $user = require_role(['admin', 'midwife']);
        $d = json_in();

        if ($user['role'] === 'midwife') {
            $mine = my_midwife_id($pdo, $user);
            if ($mine === null) {
                json_out(['success' => false, 'message' => 'No midwife record for this account.'], 403);
            }
            if (isset($d['midwife_id']) && (int)$d['midwife_id'] !== $mine) {
                json_out(['success' => false, 'message' => 'You can only create your own schedule.'], 403);
            }
            $d['midwife_id'] = $mine;
        }

        require_fields($d, ['midwife_id', 'schedule_date', 'start_time', 'end_time']);

        $midwife = find_midwife($pdo, (int)$d['midwife_id']);
        if (!$midwife) {
            json_out(['success' => false, 'message' => 'Midwife does not exist.'], 400);
        }

        $barangayId = isset($d['barangay_id']) ? (int)$d['barangay_id'] : (int)$midwife['barangay_id'];
        if ($barangayId !== (int)$midwife['barangay_id']) {
            json_out(['success' => false, 'message' => "Barangay must match the midwife's barangay."], 400);
        }

        $date = trim($d['schedule_date']);
        if (!is_valid_date($date)) {
            json_out(['success' => false, 'message' => 'Invalid date. Use YYYY-MM-DD.'], 400);
        }
        if (is_past_date($date)) {
            json_out(['success' => false, 'message' => 'Date cannot be in the past.'], 400);
        }

        $start = normalize_time($d['start_time']);
        $end   = normalize_time($d['end_time']);
        validate_times($start, $end);

        $status = $d['status'] ?? 'available';
        if (!in_array($status, ['available', 'unavailable'], true)) {
            json_out(['success' => false, 'message' => 'Status must be available or unavailable.'], 400);
        }

        if (has_overlap($pdo, (int)$midwife['midwife_id'], $date, $start, $end)) {
            json_out(['success' => false, 'message' => 'Schedule overlaps with an existing schedule.'], 409);
        }

        $pdo->prepare(
            'INSERT INTO midwife_schedules (midwife_id, barangay_id, schedule_date, start_time, end_time, status)
             VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([(int)$midwife['midwife_id'], $barangayId, $date, $start, $end, $status]);

        json_out([
            'success' => true,
            'message' => 'Schedule added successfully.',
            'schedule_id' => (int)$pdo->lastInsertId()
        ], 201);

    case 'PUT':
        $user = require_role(['admin', 'midwife']);
        $d = json_in();
        require_fields($d, ['schedule_id']);

        $stmt = $pdo->prepare('SELECT * FROM midwife_schedules WHERE schedule_id = ?');
        $stmt->execute([(int)$d['schedule_id']]);
        $s = $stmt->fetch();
        if (!$s) json_out(['success' => false, 'message' => 'Schedule not found.'], 404);

        if ($user['role'] === 'midwife') {
            $mine = my_midwife_id($pdo, $user);
            if ($mine === null || $mine !== (int)$s['midwife_id']) {
                json_out(['success' => false, 'message' => 'You can only edit your own schedule.'], 403);
            }
        }

        $date   = isset($d['schedule_date']) ? trim($d['schedule_date']) : $s['schedule_date'];
        $start  = isset($d['start_time']) ? normalize_time($d['start_time']) : $s['start_time'];
        $end    = isset($d['end_time']) ? normalize_time($d['end_time']) : $s['end_time'];
        $status = $d['status'] ?? $s['status'];

        if (!is_valid_date($date)) {
            json_out(['success' => false, 'message' => 'Invalid date. Use YYYY-MM-DD.'], 400);
        }
        if ($date !== $s['schedule_date'] && is_past_date($date)) {
            json_out(['success' => false, 'message' => 'Date cannot be in the past.'], 400);
        }
        validate_times($start, $end);
        if (!in_array($status, ['available', 'unavailable'], true)) {
            json_out(['success' => false, 'message' => 'Status must be available or unavailable.'], 400);
        }
        if (has_overlap($pdo, (int)$s['midwife_id'], $date, $start, $end, (int)$s['schedule_id'])) {
            json_out(['success' => false, 'message' => 'Schedule overlaps with an existing schedule.'], 409);
        }

        $pdo->prepare(
            'UPDATE midwife_schedules SET schedule_date = ?, start_time = ?, end_time = ?, status = ?
             WHERE schedule_id = ?'
        )->execute([$date, $start, $end, $status, (int)$s['schedule_id']]);

        json_out(['success' => true, 'message' => 'Schedule updated successfully.']);

    case 'DELETE':
        require_role(['admin']);
        $id = isset($_GET['id']) ? (int)$_GET['id'] : (int)(json_in()['schedule_id'] ?? 0);
        if ($id <= 0) {
            json_out(['success' => false, 'message' => 'Missing schedule id.'], 400);
        }

        $stmt = $pdo->prepare('SELECT 1 FROM midwife_schedules WHERE schedule_id = ?');
        $stmt->execute([$id]);
        if (!$stmt->fetch()) {
            json_out(['success' => false, 'message' => 'Schedule not found.'], 404);
        }

        try {
            $pdo->prepare('DELETE FROM midwife_schedules WHERE schedule_id = ?')->execute([$id]);
        } catch (PDOException $e) {
            json_out(['success' => false, 'message' => 'Schedule is in use and cannot be deleted.'], 409);
        }
        json_out(['success' => true, 'message' => 'Schedule deleted successfully.']);

    default:
        json_out(['success' => false, 'message' => 'Method not allowed.'], 405);
}