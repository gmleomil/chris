<?php
include 'includes/session.php';

if (!isset($_POST['classid']) || !isset($_POST['period'])) {
  echo '<p class="text-danger">Invalid request.</p>';
  exit();
}

$classid  = (int)$_POST['classid'];
$periodid = (int)$_POST['period'];
$division = isset($_POST['division']) ? (int)$_POST['division'] : 0; // NEW: division filter

$sql = "SELECT 
          tgs.sg_student_id AS idno, 
          CONCAT(ts.s_ln, ', ', ts.s_fn, ' ', ts.s_mn) AS name, 
          tc.course_code AS course, 
          ts.s_yr_lvl AS year_level, 
          tgs.sg_grade AS grade
        FROM tbl_grade_submissions tgs
        JOIN tbl_student ts ON tgs.sg_student_id = ts.s_id_no
        JOIN tbl_course tc ON ts.s_course_id = tc.course_id
        WHERE tgs.sg_class_id = ? 
          AND tgs.sg_period_id = ?
          AND tgs.div_id = ?   -- ✅ filter for selected division (e.g. Midterm)
        ORDER BY name ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("iii", $classid, $periodid, $division);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
  echo "<div class='table-responsive'>
          <table class='table table-bordered'>
            <thead>
              <tr>
                <th>ID Number</th>
                <th>Name</th>
                <th>Course</th>
                <th>Year Level</th>
                <th>Grade</th>
              </tr>
            </thead>
            <tbody>";
  while ($row = $result->fetch_assoc()) {
    echo "<tr>
            <td>".htmlspecialchars($row['idno'])."</td>
            <td>".htmlspecialchars($row['name'])."</td>
            <td>".htmlspecialchars($row['course'])."</td>
            <td>".htmlspecialchars($row['year_level'])."</td>
            <td>".htmlspecialchars($row['grade'])."</td>
          </tr>";
  }
  echo "</tbody></table></div>";
} else {
  echo '<p>No student grades found for this class and division.</p>';
}

$stmt->close();
$conn->close();
?>
