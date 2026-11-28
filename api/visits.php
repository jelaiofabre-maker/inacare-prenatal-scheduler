<?php
require_once 'db.php';
require_once '_auth.php';
require_once '_rules.php';

$method = $_SERVER['REQUEST_METHOD'];
$pdo = db();

function uid(array $u): int {
    return (int)($u['user_id'] ?? $u['id'] ?? 0);
}

switch ($method) {

case 'GET':
    $user = require_login();

    $sql = "SELECT v.*, m.full_name AS mother_name
            FROM visits v
            JOIN mothers m ON m.mother_id = v.mother_id";
    $params = [];

    if ($user['role'] === 'mother') {
        $sql .= " WHERE m.user_id = ?";
        $params[] = uid($user);

    } elseif ($user['role'] === 'bhw') {
        $sql .= " WHERE m.barangay_id = ?";
        $params[] = $user['barangay_id'] ?? 0;

    } elseif ($user['role'] === 'midwife') {
        $sql .= " WHERE m.barangay_id = (
                    SELECT barangay_id
                    FROM midwives
                    WHERE user_id = ?
                  )";
        $params[] = uid($user);

    } elseif ($user['role'] !== 'admin') {
        json_out([
            'success' => false,
            'message' => 'You are not allowed to view visits.'
        ], 403);
    }

    $sql .= " ORDER BY v.visit_date DESC, v.visit_id DESC";

    $st = $pdo->prepare($sql);
    $st->execute($params);

    json_out([
        'success' => true,
        'data' => $st->fetchAll()
    ]);
    break;


case 'POST':
    $user = require_role(['bhw', 'midwife']);

    $in = json_in();

    require_fields($in, ['mother_id', 'visit_date']);

    $mother_id = (int)$in['mother_id'];
    $visit_date = trim($in['visit_date']);
    $status = $in['status'] ?? 'completed';

    $appointment_id = !empty($in['appointment_id'])
        ? (int)$in['appointment_id']
        : null;

    $weight = $in['weight'] ?? null;
    $bp = $in['blood_pressure'] ?? null;
    $remarks = $in['remarks'] ?? null;

    // Validate visit date
    if (!is_valid_date($visit_date)) {
        json_out([
            'success' => false,
            'message' => 'Invalid visit_date (use YYYY-MM-DD).'
        ], 400);
    }

    if (is_future_date($visit_date)) {
        json_out([
            'success' => false,
            'message' => 'Visit date cannot be in the future.'
        ], 400);
    }

    // Validate status
    if (!in_array($status, ['completed', 'missed'], true)) {
        json_out([
            'success' => false,
            'message' => 'status must be completed or missed.'
        ], 400);
    }

    // Validate weight
    if ($weight !== null &&
        (!is_numeric($weight) || $weight <= 0 || $weight > 999.99)) {
        json_out([
            'success' => false,
            'message' => 'Invalid weight.'
        ], 400);
    }

    // Validate blood pressure
    if ($bp !== null && !preg_match('/^\d{2,3}\/\d{2,3}$/', $bp)) {
        json_out([
            'success' => false,
            'message' => 'blood_pressure must look like 120/80.'
        ], 400);
    }

    // Check mother
    $st = $pdo->prepare("
        SELECT mother_id, barangay_id
        FROM mothers
        WHERE mother_id = ?
    ");
    $st->execute([$mother_id]);

    $mother = $st->fetch();

    if (!$mother) {
        json_out([
            'success' => false,
            'message' => 'Mother not found.'
        ], 404);
    }

    // Check barangay permissions
    if ($user['role'] === 'bhw') {

        if ($status === 'missed') {
            json_out([
                'success' => false,
                'message' => 'Only midwives can mark a visit as missed.'
            ], 403);
        }

        if ((int)($user['barangay_id'] ?? 0) !==
            (int)$mother['barangay_id']) {
            json_out([
                'success' => false,
                'message' => 'Mother is not in your barangay.'
            ], 403);
        }

    } else {

        $st = $pdo->prepare("
            SELECT midwife_id
            FROM midwives
            WHERE user_id = ? AND barangay_id = ?
        ");
        $st->execute([
            uid($user),
            $mother['barangay_id']
        ]);

        if (!$st->fetch()) {
            json_out([
                'success' => false,
                'message' => 'Mother is not in your barangay.'
            ], 403);
        }
    }

    // Validate appointment
    if ($appointment_id !== null) {

        $st = $pdo->prepare("
            SELECT appointment_id, status
            FROM appointments
            WHERE appointment_id = ? AND mother_id = ?
        ");

        $st->execute([
            $appointment_id,
            $mother_id
        ]);

        $appointment = $st->fetch(PDO::FETCH_ASSOC);

        if (!$appointment) {
            json_out([
                'success' => false,
                'message' => 'Appointment not found for this mother.'
            ], 404);
        }

        if (in_array($appointment['status'], ['cancelled', 'completed'], true)) {
            json_out([
                'success' => false,
                'message' => 'Cannot record a visit for a cancelled or completed appointment.'
            ], 409);
        }
    }

    // Insert visit
    $pdo->prepare("
        INSERT INTO visits
        (mother_id, appointment_id, visit_date, weight,
         blood_pressure, remarks, status)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ")->execute([
        $mother_id,
        $appointment_id,
        $visit_date,
        $weight,
        $bp,
        $remarks,
        $status
    ]);

    $visit_id = (int)$pdo->lastInsertId();

    // Update appointment if visit is completed
    if ($appointment_id !== null && $status === 'completed') {
        $pdo->prepare("
            UPDATE appointments
            SET status = 'completed'
            WHERE appointment_id = ?
        ")->execute([$appointment_id]);
    }

    json_out([
        'success' => true,
        'message' => 'Visit recorded.',
        'visit_id' => $visit_id
    ], 201);
    break;


default:
    json_out([
        'success' => false,
        'message' => 'Method not allowed.'
    ], 405);
}