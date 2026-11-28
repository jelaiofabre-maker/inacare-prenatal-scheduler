<?php

require_once __DIR__ . '/db.php';

db();

json_out([
    'success' => true,
    'message' => 'InaCare database connected successfully!'
]);