<?php
// DB connection only for ZKTeco endpoints (NO session/login checks)
require_once __DIR__ . '/conn.php';

// Force timezone (important for punch_time correctness)
date_default_timezone_set('Asia/Manila');

if (!isset($conn) || $conn->connect_error) {
  http_response_code(500);
  echo "DB CONNECT ERROR";
  exit;
}
