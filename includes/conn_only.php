<?php
// DB-only connection include (no session checks)
require_once __DIR__ . '/conn.php'; // or whatever file creates $conn

if (!isset($conn) || !$conn) {
  http_response_code(500);
  echo "DB CONNECT ERROR";
  exit;
}
