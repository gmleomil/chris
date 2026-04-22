<?php
include 'includes/session.php';

if (!isset($_POST['import'])) {
  exit();
}

date_default_timezone_set('Asia/Manila');
$datepass = date("Y-m-d H:i:s");

// Passed from the form/page (NO did/divid)
$class_id = (int)($_POST['code'] ?? 0);   // REQUIRED hidden input
$periodid = (int)($_POST['periodid'] ?? 0);   // REQUIRED hidden input

if ($class_id <= 0 || $periodid <= 0) {
  $_SESSION['error'] = ["Invalid class or period."];
  header('location: subgrade.php?id=' . $class_id . '&pid=' . $periodid);
  exit();
}

/* -------------------- FILE CHECKS -------------------- */
if (!isset($_FILES["file"]["tmp_name"]) || !is_uploaded_file($_FILES["file"]["tmp_name"])) {
  $_SESSION['error'] = ["No file uploaded."];
  header('location: subgrade.php?id=' . $class_id . '&pid=' . $periodid);
  exit();
}

if (($_FILES["file"]["size"] ?? 0) <= 0) {
  $_SESSION['error'] = ["Empty file."];
  header('location: subgrade.php?id=' . $class_id . '&pid=' . $periodid);
  exit();
}

$filename = $_FILES["file"]["tmp_name"];
$origName = $_FILES["file"]["name"] ?? '';
$ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
if ($ext !== 'csv') {
  $_SESSION['error'] = ["Invalid file. Please upload a CSV file (.csv)."];
  header('location: subgrade.php?id=' . $class_id . '&pid=' . $periodid);
  exit();
}

// MIME check (best-effort; shared hosting sometimes reports octet-stream)
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime  = $finfo->file($filename);
$allowedMimes = [
  'text/csv',
  'text/plain',
  'application/csv',
  'text/comma-separated-values',
  'application/vnd.ms-excel',
  'application/octet-stream'
];
if (!in_array($mime, $allowedMimes, true)) {
  $_SESSION['error'] = ["Invalid CSV MIME type: " . $mime];
  header('location: subgrade.php?id=' . $class_id . '&pid=' . $periodid);
  exit();
}

/* -------------------- OPEN CSV -------------------- */
$file = fopen($filename, "r");
if (!$file) {
  $_SESSION['error'] = ["Unable to read the file."];
  header('location: subgrade.php?id=' . $class_id . '&pid=' . $periodid);
  exit();
}

/* -------------------- VALIDATE TEMPLATE HEADER -------------------- */
/**
 * Expected columns (9):
 * 0 Student ID | 1 Name | 2 Course | 3 Year Level | 4 Prelim | 5 Midterm | 6 Semi | 7 Final | 8 Average
 */
$expectedHeader = ['student id','name','course','year level','prelim','midterm','semi','final','average'];

$header = fgetcsv($file, 10000, ",");
if ($header === false) {
  fclose($file);
  $_SESSION['error'] = ["CSV has no header row."];
  header('location: subgrade.php?id=' . $class_id . '&pid=' . $periodid);
  exit();
}

$norm = function($s) {
  $s = strtolower(trim((string)$s));
  $s = preg_replace('/\s+/', ' ', $s);
  return $s;
};

$headerNorm = array_map($norm, $header);

if (count($headerNorm) < 9) {
  fclose($file);
  $_SESSION['error'] = ["Invalid template. Expected 9 columns: Student ID, Name, Course, Year Level, Prelim, Midterm, Semi, Final, Average."];
  header('location: subgrade.php?id=' . $class_id . '&pid=' . $periodid);
  exit();
}

// Validate first 9 header labels in order
for ($i = 0; $i < 9; $i++) {
  if ($headerNorm[$i] !== $expectedHeader[$i]) {
    fclose($file);
    $_SESSION['error'] = [
      "Invalid template header.",
      "Expected: " . implode(", ", $expectedHeader),
      "Found: " . implode(", ", array_slice($headerNorm, 0, 9))
    ];
    header('location: subgrade.php?id=' . $class_id . '&pid=' . $periodid);
    exit();
  }
}

/* -------------------- DIVISION MAP (div_id) -------------------- */
$divMap = [
  1 => ['label' => 'PRELIM',  'col' => 4],
  2 => ['label' => 'MIDTERM', 'col' => 5],
  3 => ['label' => 'SEMI',    'col' => 6],
  4 => ['label' => 'FINAL',   'col' => 7],
  5 => ['label' => 'AVERAGE', 'col' => 8],
];

/* -------------------- ENROLLED STUDENTS CHECK -------------------- */
$enrolled_ids = [];
$enrolled_sql = "SELECT sg_student_id
                 FROM tbl_students_grades
                 WHERE sg_class_id = ? AND sg_period_id = ? AND sg_grade_status = 'Enrolled'";
$stmtEn = $conn->prepare($enrolled_sql);
if ($stmtEn) {
  $stmtEn->bind_param("ii", $class_id, $periodid);
  $stmtEn->execute();
  $resEn = $stmtEn->get_result();
  while ($en_row = $resEn->fetch_assoc()) {
    $enrolled_ids[$en_row['sg_student_id']] = true;
  }
  $stmtEn->close();
}

$not_enrolled = [];
$violations   = [];

/**
 * Rule:
 * - Approved (1): DO NOT overwrite -> violation
 * - Rejected (2): overwrite allowed -> UPDATE (reset is_finalized=0)
 * - Pending (0/NULL): overwrite allowed -> UPDATE
 * - Not existing: INSERT (is_finalized=0)
 */
$rows = []; // $rows[student_id][div_id] = ['mode'=>'insert'|'update', 'grade'=>int]

$exists_sql = "SELECT submission_id, is_finalized
               FROM tbl_grade_submissions
               WHERE sg_class_id = ? AND sg_period_id = ? AND div_id = ? AND sg_student_id = ?
               LIMIT 1";
$stmtEx = $conn->prepare($exists_sql);

$rowNum = 1; // header already read
while (($emapData = fgetcsv($file, 10000, ",")) !== false) {
  $rowNum++;

  if (!isset($emapData[0])) continue;

  $student_id = trim((string)$emapData[0]);
  if ($student_id === '') continue;

  // must be enrolled
  if (!isset($enrolled_ids[$student_id])) {
    $not_enrolled[] = $student_id;
    continue;
  }

  foreach ($divMap as $div_id => $meta) {

    $grade_raw = isset($emapData[$meta['col']]) ? trim((string)$emapData[$meta['col']]) : '';

    // blank grade -> skip (no change)
    if ($grade_raw === '') continue;

    // whole number only (change this if you allow decimals)
    if (!ctype_digit($grade_raw)) {
      $violations[] = "Row {$rowNum}: Student ID {$student_id} has invalid {$meta['label']} grade (must be whole number).";
      continue;
    }

    $grade = (int)$grade_raw;

    if (!$stmtEx) {
      $violations[] = "Internal error checking existing record for Student ID {$student_id} ({$meta['label']}).";
      continue;
    }

    $stmtEx->bind_param("iiis", $class_id, $periodid, $div_id, $student_id);
    $stmtEx->execute();
    $resEx = $stmtEx->get_result();

    if ($rowEx = $resEx->fetch_assoc()) {
      $status = (int)($rowEx['is_finalized'] ?? 0);

      if ($status === 1) {
        $violations[] = "Student ID {$student_id} already has an APPROVED {$meta['label']} grade.";
      } else {
        // pending/rejected -> overwrite allowed
        $rows[$student_id][$div_id] = ['mode' => 'update', 'grade' => $grade];
      }
    } else {
      // new submission -> insert
      $rows[$student_id][$div_id] = ['mode' => 'insert', 'grade' => $grade];
    }
  }
}

fclose($file);
if ($stmtEx) $stmtEx->close();

/* -------------------- REPORT ERRORS AS ARRAY (OPTION 1) -------------------- */
if (!empty($not_enrolled)) {
  $unique = array_values(array_unique($not_enrolled));
  $_SESSION['error'] = array_merge(
    ["The following students are not enrolled in this class:"],
    $unique
  );
  mysqli_close($conn);
  header('location: subgrade.php?id=' . $class_id . '&pid=' . $periodid);
  exit();
}

if (!empty($violations)) {
  $_SESSION['error'] = $violations; // ✅ store as array
  mysqli_close($conn);
  header('location: subgrade.php?id=' . $class_id . '&pid=' . $periodid);
  exit();
}

/* -------------------- WRITE TO DB -------------------- */
$inserted = 0;
$updated  = 0;

$insert_sql = "INSERT INTO tbl_grade_submissions
               (sg_student_id, sg_class_id, sg_period_id, div_id, sg_grade, is_finalized, date_submitted)
               VALUES (?, ?, ?, ?, ?, 0, ?)";

$update_sql = "UPDATE tbl_grade_submissions
               SET sg_grade = ?, is_finalized = 0, remarks = NULL, date_submitted = ?
               WHERE sg_student_id = ? AND sg_class_id = ? AND sg_period_id = ? AND div_id = ? AND is_finalized <> 1";

$stmtIns = $conn->prepare($insert_sql);
$stmtUpd = $conn->prepare($update_sql);

foreach ($rows as $student_id => $divisions) {
  foreach ($divisions as $div_id => $data) {

    if ($data['mode'] === 'insert') {

      if (!$stmtIns) continue;

      $stmtIns->bind_param("siiiss", $student_id, $class_id, $periodid, $div_id, $data['grade'], $datepass);
      if ($stmtIns->execute()) {
        $inserted++;
      } else {
        $_SESSION['error'] = ["Error inserting {$divMap[$div_id]['label']} grade for Student ID {$student_id}."];
        if ($stmtIns) $stmtIns->close();
        if ($stmtUpd) $stmtUpd->close();
        mysqli_close($conn);
        header('location: subgrade.php?id=' . $class_id . '&pid=' . $periodid);
        exit();
      }

    } else { // update

      if (!$stmtUpd) continue;

      $stmtUpd->bind_param("issiii", $data['grade'], $datepass, $student_id, $class_id, $periodid, $div_id);
      if ($stmtUpd->execute()) {
        $updated += ($stmtUpd->affected_rows > 0) ? 1 : 0;
      } else {
        $_SESSION['error'] = ["Error updating {$divMap[$div_id]['label']} grade for Student ID {$student_id}."];
        if ($stmtIns) $stmtIns->close();
        if ($stmtUpd) $stmtUpd->close();
        mysqli_close($conn);
        header('location: subgrade.php?id=' . $class_id . '&pid=' . $periodid);
        exit();
      }

    }

  }
}

if ($stmtIns) $stmtIns->close();
if ($stmtUpd) $stmtUpd->close();

$_SESSION['success'] = ["Imported successfully!", "Inserted: {$inserted}", "Updated (pending/rejected overwritten): {$updated}"];
mysqli_close($conn);
header('location: subgrade.php?id=' . $class_id . '&pid=' . $periodid);
exit();
?>
