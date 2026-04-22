<?php
function computeWorkingDays($conn, $emp_code, $date_from, $date_to){
  // requires tbl_calendar_date populated
  $sql = "
    SELECT COUNT(*) AS cnt
    FROM tbl_calendar_date c
    LEFT JOIN tbl_attendance_holiday h
      ON h.hol_date = c.cal_date AND h.is_active=1
    LEFT JOIN tbl_attendance_restday r
      ON r.emp_code = ?
     AND r.dow = (CASE DAYOFWEEK(c.cal_date) WHEN 1 THEN 7 ELSE DAYOFWEEK(c.cal_date)-1 END)
     AND c.cal_date >= r.effective_from
     AND (r.effective_to IS NULL OR c.cal_date <= r.effective_to)
    WHERE c.cal_date BETWEEN ? AND ?
      AND h.hol_id IS NULL
      AND DAYOFWEEK(c.cal_date) <> 1  -- exclude Sunday
      AND r.rest_id IS NULL           -- exclude extra rest day
  ";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("sss", $emp_code, $date_from, $date_to);
  $stmt->execute();
  $row = $stmt->get_result()->fetch_assoc();
  $stmt->close();
  return (int)($row['cnt'] ?? 0);
}
