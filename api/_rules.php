<?php
require_once 'db.php';

function require_fields(array $data, array $fields): void {
    foreach ($fields as $f) {
        if (!isset($data[$f]) || trim((string)$data[$f]) === '') {
            json_out(['success' => false, 'message' => "Missing field: $f"], 400);
        }
    }
}

function is_valid_date(string $date): bool {
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

function is_valid_time(string $time): bool {
    foreach (['H:i:s', 'H:i'] as $format) {
        $t = DateTime::createFromFormat('!' . $format, $time);
        $errors = DateTime::getLastErrors();

        if (
            $t &&
            ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0)) &&
            $t->format($format) === $time
        ) {
            return true;
        }
    }

    return false;
}

function is_past_date(string $date): bool {
    return $date < date('Y-m-d');
}

function is_future_date(string $date): bool {
    return $date > date('Y-m-d');
}