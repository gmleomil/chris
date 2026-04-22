<?php
include 'includes/session.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: subject.php');
  exit();
}

$class_id   = (int)($_POST['class_id'] ?? 0);
$period_id  = (int)($_POST['period_id'] ?? 0);
$student_id = trim($_POST['student_id'] ?? '');

if ($class_id <= 0 || $period_id <= 0 || $student_id === '') {
  $_SESSION['error'] = ['Invalid request.'];
  header('Location: subgrade.php?id='.$class_id.'&pid='.$period_id);
  exit();
}

// Ensure enrolled
$chk = $conn->prepare("SELECT 1
                       FROM tbl_students_grades
                       WHERE sg_class_id=? AND sg_period_id=? AND sg_student_id=? AND sg_grade_status='Enrolled'
                       LIMIT 1");
$chk->bind_param("iis", $class_id, $period_id, $student_id);
$chk->execute();
$enrolled = $chk->get_result()->fetch_assoc();
$chk->close();

if (!$enrolled) {
  $_SESSION['error'] = ['Student is not enrolled in this class.'];
  header('Location: subgrade.php?id='.$class_id.'&pid='.$period_id);
  exit();
}

date_default_timezone_set('Asia/Manila');
$datepass = date("Y-m-d H:i:s");

function parseGrade($v) {
  $v = trim((string)$v);
  if ($v === '') return null;         // skip if empty
  if (!ctype_digit($v)) return 'BAD'; // whole number required
  return (int)$v;
}

// map div_id => input name
$inputs = [
  1 => $_POST['prelim']  ?? '',
  2 => $_POST['midterm'] ?? '',
  3 => $_POST['semi']    ?? '',
  4 => $_POST['final']   ?? '',
  5 => $_POST['average'] ?? '',
];

$errors = [];
$updatedOrInserted = 0;
$skippedApproved   = 0;

// prepared statements
$sel = $conn->prepare("SELECT is_finalized
                       FROM tbl_grade_submissions
                       WHERE sg_student_id=? AND sg_class_id=? AND sg_period_id=? AND div_id=?
                       LIMIT 1");

$ins = $conn->prepare("INSERT INTO tbl_grade_submissions
                       (sg_student_id, sg_class_id, sg_period_id, div_id, sg_grade, is_finalized, date_submitted)
                       VALUES (?, ?, ?, ?, ?, 0, ?)");

$upd = $conn->prepare("UPDATE tbl_grade_submissions
                       SET sg_grade=?, is_finalized=0, remarks=NULL, date_submitted=?
                       WHERE sg_student_id=? AND sg_class_id=? AND sg_period_id=? AND div_id=?
                         AND is_finalized <> 1");

foreach ($inputs as $div_id => $raw) {
  $g = parseGrade($raw);

  if ($g === null) continue; // user left blank, skip
  if ($g === 'BAD') { $errors[] = "Invalid grade for division {$div_id}. Grade must be a whole number."; continue; }

  // check existing status
  $sel->bind_param("siii", $student_id, $class_id, $period_id, $div_id);
  $sel->execute();
  $res = $sel->get_result();

  if ($ex = $res->fetch_assoc()) {
    if ((int)$ex['is_finalized'] === 1) {
      $skippedApproved++;
      continue; // locked
    }
    // update (pending or rejected)
    $upd->bind_param("issiii", $g, $datepass, $student_id, $class_id, $period_id, $div_id);
    if ($upd->execute()) $updatedOrInserted++;
    else $errors[] = "Failed to update division {$div_id}.";
  } else {
    // insert new row
    $ins->bind_param("siiiis", $student_id, $class_id, $period_id, $div_id, $g, $datepass);
    if ($ins->execute()) $updatedOrInserted++;
    else $errors[] = "Failed to insert division {$div_id}.";
  }
}

$sel->close();
$ins->close();
$upd->close();

if (!empty($errors)) {
  $_SESSION['error'] = $errors;
} else {
  $_SESSION['success'] = [
    "Grades saved successfully.",
    "Updated/Inserted: {$updatedOrInserted}",
    "Skipped (Approved locked): {$skippedApproved}"
  ];
}

header('Location: subgrade.php?id='.$class_id.'&pid='.$period_id);
exit();
