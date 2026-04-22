<?php
include 'includes/session.php';
header('Content-Type: application/json');

$student_id = trim($_POST['student_id'] ?? '');
$class_id   = (int)($_POST['class_id'] ?? 0);
$period_id  = (int)($_POST['period_id'] ?? 0);

if ($student_id === '' || $class_id <= 0 || $period_id <= 0) {
  echo json_encode(['error' => 'Invalid request.']);
  exit();
}

// Ensure student is enrolled in this class/period
$chk = $conn->prepare("SELECT 1
                       FROM tbl_students_grades
                       WHERE sg_class_id=? AND sg_period_id=? AND sg_student_id=? AND sg_grade_status='Enrolled'
                       LIMIT 1");
$chk->bind_param("iis", $class_id, $period_id, $student_id);
$chk->execute();
$enrolled = $chk->get_result()->fetch_assoc();
$chk->close();

if (!$enrolled) {
  echo json_encode(['error' => 'Student is not enrolled in this class.']);
  exit();
}

$sql = "
  SELECT
    CONCAT(s.s_ln, ', ', s.s_fn, ' ', s.s_mn) AS name,

    MAX(CASE WHEN g.div_id = 1 THEN g.sg_grade END) AS prelim_grade,
    MAX(CASE WHEN g.div_id = 1 THEN g.is_finalized END) AS prelim_final,

    MAX(CASE WHEN g.div_id = 2 THEN g.sg_grade END) AS midterm_grade,
    MAX(CASE WHEN g.div_id = 2 THEN g.is_finalized END) AS midterm_final,

    MAX(CASE WHEN g.div_id = 3 THEN g.sg_grade END) AS semi_grade,
    MAX(CASE WHEN g.div_id = 3 THEN g.is_finalized END) AS semi_final,

    MAX(CASE WHEN g.div_id = 4 THEN g.sg_grade END) AS final_grade,
    MAX(CASE WHEN g.div_id = 4 THEN g.is_finalized END) AS final_final,

    MAX(CASE WHEN g.div_id = 5 THEN g.sg_grade END) AS average_grade,
    MAX(CASE WHEN g.div_id = 5 THEN g.is_finalized END) AS average_final

  FROM tbl_student s
  LEFT JOIN tbl_grade_submissions g
    ON g.sg_student_id = s.s_id_no
   AND g.sg_class_id   = ?
   AND g.sg_period_id  = ?
  WHERE s.s_id_no = ?
  LIMIT 1
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("iis", $class_id, $period_id, $student_id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

echo json_encode($row ?: []);
