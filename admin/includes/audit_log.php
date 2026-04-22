<?php
// includes/audit_log.php

function auditLog(mysqli $conn, string $module, string $action, $record_id = null, $description = null): void
{
  // session.php should define $user (admin user account)
  global $user;

  $ua_id = (int)($user['ua_id'] ?? 0);

  $actor_name = trim(
    ($user['ua_first_name'] ?? '') . ' ' .
    ($user['ua_last_name'] ?? '')
  );
  if ($actor_name === '') $actor_name = 'UNKNOWN';

  $ip = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';

  $record_id = ($record_id === null) ? null : (string)$record_id;
  $description = ($description === null) ? null : (string)$description;

  // NOTE: Your table allows ua_id NULL, but bind_param needs an int.
  // We'll store 0 if ua_id is missing.
  $stmt = $conn->prepare("
    INSERT INTO tbl_audit_logs
      (ua_id, actor_name, module, action, record_id, description, ip_address)
    VALUES (?,?,?,?,?,?,?)
  ");
  if(!$stmt){
    // Don't break the main action if logging fails
    return;
  }

  $stmt->bind_param(
    "issssss",
    $ua_id,
    $actor_name,
    $module,
    $action,
    $record_id,
    $description,
    $ip
  );

  // also do not break if insert fails
  @$stmt->execute();
  $stmt->close();
}