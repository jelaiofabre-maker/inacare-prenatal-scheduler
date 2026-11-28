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

    // =====================================
    // GET - VIEW APPOINTMENTS
    // =====================================
    case 'GET':
        $user = require_login();

        $sql = "SELECT a.*, m.full_name AS mother_name,
                       w.full_name AS midwife_name
                FROM appointments a
                JOIN mothers m ON m.mother_id = a.mother_id
                JOIN midwives w ON w.midwife_id = a.midwife_id";

        $params = [];

        if ($user['role'] === 'mother') {
            $sql .= " WHERE m.user_id = ?";
            $params[] = uid($user);

        } elseif ($user['role'] === 'bhw') {
            $sql .= " WHERE a.barangay_id = ?";
            $params[] = $user['barangay_id'] ?? 0;

        } elseif ($user['role'] === 'midwife') {
    $sql .= " WHERE a.barangay_id = ?";
    $params[] = $user['barangay_id'] ?? 0;


        } elseif ($user['role'] !== 'admin') {
            json_out([
                'success' => false,
                'message' => 'You are not allowed to view appointments.'
            ], 403);
        }

        $sql .= " ORDER BY a.appointment_date, a.appointment_time";

        $st = $pdo->prepare($sql);
        $st->execute($params);

        json_out([
            'success' => true,
            'data' => $st->fetchAll()
        ]);

    // =====================================
    // POST - MOTHER BOOKS APPOINTMENT
    // =====================================
    case 'POST':
        $user = require_role(['mother']);
        $in = json_in();

        require_fields($in, [
            'midwife_id',
            'appointment_date',
            'appointment_time'
        ]);

        $midwife_id = (int)$in['midwife_id'];
        $date = trim($in['appointment_date']);
        $time = trim($in['appointment_time']);

        if (strlen($time) === 5) {
            $time .= ':00';
        }

        if (!is_valid_date($date)) {
            json_out([
                'success' => false,
                'message' => 'Invalid appointment_date (use YYYY-MM-DD).'
            ], 400);
        }

        if (!is_valid_time($time)) {
            json_out([
                'success' => false,
                'message' => 'Invalid appointment_time (use HH:MM:SS).'
            ], 400);
        }

        if (is_past_date($date)) {
            json_out([
                'success' => false,
                'message' => 'Appointment date cannot be in the past.'
            ], 400);
        }

        // Find mother's profile
        $st = $pdo->prepare(
            "SELECT mother_id, barangay_id
             FROM mothers
             WHERE user_id = ?"
        );
        $st->execute([uid($user)]);
        $mother = $st->fetch();

        if (!$mother) {
            json_out([
                'success' => false,
                'message' => 'Mother profile not found.'
            ], 404);
        }

        // Check if midwife exists
        $st = $pdo->prepare(
            "SELECT midwife_id
             FROM midwives
             WHERE midwife_id = ?"
        );
        $st->execute([$midwife_id]);

        if (!$st->fetch()) {
            json_out([
                'success' => false,
                'message' => 'Midwife not found.'
            ], 404);
        }

        // Midwife must belong to mother's barangay
        $st = $pdo->prepare(
            "SELECT midwife_id
             FROM midwives
             WHERE midwife_id = ?
             AND barangay_id = ?"
        );
        $st->execute([
            $midwife_id,
            $mother['barangay_id']
        ]);

        if (!$st->fetch()) {
            json_out([
                'success' => false,
                'message' => 'You can only book with a midwife in your barangay.'
            ], 403);
        }

        // Check available schedule
        $st = $pdo->prepare(
            "SELECT schedule_id
             FROM midwife_schedules
             WHERE midwife_id = ?
             AND barangay_id = ?
             AND schedule_date = ?
             AND status = 'available'
             AND ? >= start_time
             AND ? < end_time"
        );

        $st->execute([
            $midwife_id,
            $mother['barangay_id'],
            $date,
            $time,
            $time
        ]);

        if (!$st->fetch()) {
            json_out([
                'success' => false,
                'message' => 'Midwife is not available at that date/time.'
            ], 409);
        }

        // Check duplicate booking
        $st = $pdo->prepare(
            "SELECT appointment_id, status
             FROM appointments
             WHERE midwife_id = ?
             AND appointment_date = ?
             AND appointment_time = ?"
        );

        $st->execute([
            $midwife_id,
            $date,
            $time
        ]);

        $existing = $st->fetch();

        if ($existing && $existing['status'] !== 'cancelled') {
            json_out([
                'success' => false,
                'message' => 'That slot is already booked.'
            ], 409);
        }

        // Reuse cancelled appointment row
        if ($existing) {
            $pdo->prepare(
                "UPDATE appointments
                 SET mother_id = ?,
                     barangay_id = ?,
                     status = 'pending'
                 WHERE appointment_id = ?"
            )->execute([
                $mother['mother_id'],
                $mother['barangay_id'],
                $existing['appointment_id']
            ]);

            json_out([
                'success' => true,
                'message' => 'Appointment booked.',
                'appointment_id' => (int)$existing['appointment_id']
            ], 201);
        }

        // Insert new appointment
        $pdo->prepare(
            "INSERT INTO appointments
             (mother_id, midwife_id, barangay_id,
              appointment_date, appointment_time)
             VALUES (?, ?, ?, ?, ?)"
        )->execute([
            $mother['mother_id'],
            $midwife_id,
            $mother['barangay_id'],
            $date,
            $time
        ]);

        json_out([
            'success' => true,
            'message' => 'Appointment booked.',
            'appointment_id' => (int)$pdo->lastInsertId()
        ], 201);

    // =====================================
    // PUT - UPDATE APPOINTMENT STATUS
    // =====================================
    case 'PUT':
        $user = require_role(['mother', 'midwife', 'admin']);
        $in = json_in();

        require_fields($in, [
            'appointment_id',
            'status'
        ]);

        $id = (int)$in['appointment_id'];
        $status = $in['status'];

        if (!in_array($status, [
            'confirmed',
            'completed',
            'cancelled'
        ], true)) {
            json_out([
                'success' => false,
                'message' => 'status must be confirmed, completed, or cancelled.'
            ], 400);
        }

        // Find appointment
        $st = $pdo->prepare(
            "SELECT a.*,
                    m.user_id AS mother_user,
                    w.user_id AS midwife_user
             FROM appointments a
             JOIN mothers m ON m.mother_id = a.mother_id
             JOIN midwives w ON w.midwife_id = a.midwife_id
             WHERE a.appointment_id = ?"
        );

        $st->execute([$id]);
        $appt = $st->fetch();

        if (!$appt) {
            json_out([
                'success' => false,
                'message' => 'Appointment not found.'
            ], 404);
        }

        // Mother can only cancel own appointment
        if ($user['role'] === 'mother') {

            if (
                (int)$appt['mother_user'] !== uid($user) ||
                $status !== 'cancelled'
            ) {
                json_out([
                    'success' => false,
                    'message' => 'Mothers can only cancel their own appointments.'
                ], 403);
            }

        // Midwife can only confirm or complete own appointments
        } elseif ($user['role'] === 'midwife') {

            if ((int)$appt['midwife_user'] !== uid($user)) {
                json_out([
                    'success' => false,
                    'message' => 'Not your appointment.'
                ], 403);
            }

            if (!in_array($status, ['confirmed', 'completed'], true)) {
                json_out([
                    'success' => false,
                    'message' => 'Midwives can only confirm or complete appointments.'
                ], 403);
            }
        }

        // Prevent changes to completed or cancelled appointments
        if (in_array($appt['status'], ['completed', 'cancelled'], true)) {
            json_out([
                'success' => false,
                'message' => 'Appointment is already ' . $appt['status'] . '.'
            ], 409);
        }

        // Update appointment
        $pdo->prepare(
            "UPDATE appointments
             SET status = ?
             WHERE appointment_id = ?"
        )->execute([
            $status,
            $id
        ]);

        json_out([
            'success' => true,
            'message' => 'Appointment updated.'
        ]);

    default:
        json_out([
            'success' => false,
            'message' => 'Method not allowed.'
        ], 405);
}