<?php
function getPendingCounts($conn){
  $counts = [
    'updates' => 0,
    'documents' => 0,
    'osd' => 0,
    'leave' => 0,
    'coe' => 0
  ];

  // Employee Update Requests
  $q = $conn->query("SELECT COUNT(*) c FROM tbl_employee_update_requests WHERE request_status='PENDING'");
  if($q) $counts['updates'] = (int)$q->fetch_assoc()['c'];

  // Employee Document Requests
  $q = $conn->query("SELECT COUNT(*) c FROM tbl_employee_document_requests WHERE request_status='PENDING'");
  if($q) $counts['documents'] = (int)$q->fetch_assoc()['c'];

  // OSD
  $q = $conn->query("SELECT COUNT(*) c FROM tbl_attendance_osd WHERE status='PENDING'");
  if($q) $counts['osd'] = (int)$q->fetch_assoc()['c'];

  // Leave
  $q = $conn->query("SELECT COUNT(*) c FROM tbl_leave_request WHERE status='PENDING'");
  if($q) $counts['leave'] = (int)$q->fetch_assoc()['c'];

  // COE
  $q = $conn->query("SELECT COUNT(*) c FROM tbl_coe_requests WHERE status='PENDING'");
  if($q) $counts['coe'] = (int)$q->fetch_assoc()['c'];

  return $counts;
}
?>