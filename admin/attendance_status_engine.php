<?php
include 'includes/session.php';
include 'includes/header.php';

date_default_timezone_set('Asia/Manila');
function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to'] ?? date('Y-m-t');

function validDate($d){ return (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $d); }
if(!validDate($from)) $from = date('Y-m-01');
if(!validDate($to)) $to = date('Y-m-t');
if(strtotime($to) < strtotime($from)) { $tmp=$from; $from=$to; $to=$tmp; }

$alertHtml = '';
if(isset($_SESSION['error'])){ $alertHtml .= "<div class='alert alert-danger'>".h($_SESSION['error'])."</div>"; unset($_SESSION['error']); }
if(isset($_SESSION['success'])){ $alertHtml .= "<div class='alert alert-success'>".h($_SESSION['success'])."</div>"; unset($_SESSION['success']); }

// Eligible employees for engine
$ELIGIBLE = ["FULL TIME","FULL TIME PROBATIONARY","PROBATIONARY"];
$in = "'" . implode("','", array_map([$conn,'real_escape_string'], $ELIGIBLE)) . "'";

if(isset($_POST['run_engine'])){
  $from = $_POST['from'] ?? $from;
  $to   = $_POST['to'] ?? $to;

  if(!validDate($from) || !validDate($to) || strtotime($to) < strtotime($from)){
    $_SESSION['error'] = "Invalid date range.";
    header("Location: attendance_status_engine.php?from=".urlencode($from)."&to=".urlencode($to));
    exit;
  }

  $conn->begin_transaction();
  try {

    // 1) Ensure daily rows exist per eligible employee per date in range
    $sqlIns = "
      INSERT IGNORE INTO tbl_attendance_daily
        (emp_code, att_date, sched_in, sched_out, status, late_minutes, undertime_minutes, overtime_minutes, work_minutes, leave_days, present_days)
      SELECT
        e.emp_code,
        c.cal_date,
        '08:30:00',
        '17:00:00',
        'ABSENT',
        0,0,0,0,
        0.00,
        0.00
      FROM tbl_calendar_date c
      JOIN tbl_employee e
        ON e.is_active='Active'
       AND e.emp_status IN ($in)
       AND e.emp_code IS NOT NULL AND e.emp_code <> ''
      WHERE c.cal_date BETWEEN ? AND ?
    ";
    $st = $conn->prepare($sqlIns);
    $st->bind_param("ss", $from, $to);
    $st->execute();
    $st->close();

    // 2) Apply remarks/source and adjust sched_in/sched_out for partial leaves
    $sqlUpd = "
      UPDATE tbl_attendance_daily d
      JOIN tbl_employee e
        ON e.emp_code=d.emp_code
       AND e.is_active='Active'
       AND e.emp_status IN ($in)

      LEFT JOIN tbl_attendance_holiday h
        ON h.hol_date=d.att_date AND h.is_active=1

      LEFT JOIN tbl_attendance_restday r
        ON r.emp_code=d.emp_code
       AND r.dow = (CASE DAYOFWEEK(d.att_date) WHEN 1 THEN 7 ELSE DAYOFWEEK(d.att_date)-1 END)
       AND d.att_date >= r.effective_from
       AND (r.effective_to IS NULL OR d.att_date <= r.effective_to)

      LEFT JOIN tbl_attendance_osd o
        ON o.emp_code=d.emp_code
       AND o.status='APPROVED'
       AND d.att_date BETWEEN o.date_from AND o.date_to

      LEFT JOIN tbl_leave_request lr
        ON lr.emp_code=d.emp_code
       AND lr.status='APPROVED'
       AND d.att_date BETWEEN lr.date_from AND lr.date_to
       AND lr.leave_id = (
          SELECT MIN(lr2.leave_id)
          FROM tbl_leave_request lr2
          WHERE lr2.emp_code=d.emp_code
            AND lr2.status='APPROVED'
            AND d.att_date BETWEEN lr2.date_from AND lr2.date_to
       )

      LEFT JOIN tbl_leave_types lt
        ON lt.leave_type_id=lr.leave_type_id

      SET
        /* reset base schedule per day */
        d.sched_in  = IF(d.is_locked=1, d.sched_in, '08:30:00'),
        d.sched_out = IF(d.is_locked=1, d.sched_out, '17:00:00'),

        /* schedule adjustment for partial leave */
        d.sched_in = IF(d.is_locked=1, d.sched_in,
          CASE
            WHEN lr.leave_id IS NULL THEN d.sched_in
            ELSE
              CASE
                WHEN
                  TIME(CASE WHEN d.att_date=lr.date_from AND lr.time_from IS NOT NULL THEN lr.time_from ELSE '08:30:00' END) <= '08:30:00'
                  AND
                  TIME(CASE WHEN d.att_date=lr.date_to AND lr.time_to IS NOT NULL THEN lr.time_to ELSE '17:00:00' END) > '08:30:00'
                THEN TIME(CASE WHEN d.att_date=lr.date_to AND lr.time_to IS NOT NULL THEN lr.time_to ELSE '17:00:00' END)
                ELSE '08:30:00'
              END
          END
        ),

        d.sched_out = IF(d.is_locked=1, d.sched_out,
          CASE
            WHEN lr.leave_id IS NULL THEN d.sched_out
            ELSE
              CASE
                WHEN
                  TIME(CASE WHEN d.att_date=lr.date_to AND lr.time_to IS NOT NULL THEN lr.time_to ELSE '17:00:00' END) >= '17:00:00'
                  AND
                  TIME(CASE WHEN d.att_date=lr.date_from AND lr.time_from IS NOT NULL THEN lr.time_from ELSE '08:30:00' END) < '17:00:00'
                THEN TIME(CASE WHEN d.att_date=lr.date_from AND lr.time_from IS NOT NULL THEN lr.time_from ELSE '08:30:00' END)
                ELSE '17:00:00'
              END
          END
        ),

        d.status_source = IF(d.is_locked=1, d.status_source,
          CASE
            WHEN h.hol_id IS NOT NULL THEN 'HOLIDAY'
            WHEN lr.leave_id IS NOT NULL THEN 'LEAVE'
            WHEN o.osd_id IS NOT NULL THEN 'OSD'
            WHEN (DAYOFWEEK(d.att_date)=1 OR r.rest_id IS NOT NULL) THEN 'RESTDAY'
            ELSE 'ATTENDANCE'
          END
        ),

        d.ref_table = IF(d.is_locked=1, d.ref_table,
          CASE
            WHEN h.hol_id IS NOT NULL THEN 'tbl_attendance_holiday'
            WHEN lr.leave_id IS NOT NULL THEN 'tbl_leave_request'
            WHEN o.osd_id IS NOT NULL THEN 'tbl_attendance_osd'
            WHEN (DAYOFWEEK(d.att_date)=1 OR r.rest_id IS NOT NULL) THEN 'tbl_attendance_restday'
            ELSE NULL
          END
        ),

        d.ref_id = IF(d.is_locked=1, d.ref_id,
          CASE
            WHEN h.hol_id IS NOT NULL THEN h.hol_id
            WHEN lr.leave_id IS NOT NULL THEN lr.leave_id
            WHEN o.osd_id IS NOT NULL THEN o.osd_id
            WHEN (DAYOFWEEK(d.att_date)=1 OR r.rest_id IS NOT NULL) THEN r.rest_id
            ELSE NULL
          END
        ),

        d.remarks = IF(d.is_locked=1, d.remarks,
          CASE
            WHEN h.hol_id IS NOT NULL THEN CONCAT('HOLIDAY: ', h.hol_name)
            WHEN o.osd_id IS NOT NULL THEN CONCAT('OSD: ', IFNULL(o.osd_type,'OFFICIAL'), IF(o.location IS NULL OR o.location='', '', CONCAT(' @',o.location)))
            WHEN lr.leave_id IS NOT NULL THEN
              CONCAT(
                'LEAVE: ', IFNULL(lt.leave_name,''),
                ' (',
                IF(d.att_date=lr.date_from AND lr.time_from IS NOT NULL, TIME(lr.time_from), '08:30:00'),
                ' - ',
                IF(d.att_date=lr.date_to AND lr.time_to IS NOT NULL, TIME(lr.time_to), '17:00:00'),
                ')'
              )
            WHEN (DAYOFWEEK(d.att_date)=1 OR r.rest_id IS NOT NULL) THEN 'REST DAY'
            ELSE d.remarks
          END
        ),

        d.computed_at = IF(d.is_locked=1, d.computed_at, NOW())

      WHERE d.att_date BETWEEN ? AND ?
        AND d.is_locked=0
    ";
    $st2 = $conn->prepare($sqlUpd);
    $st2->bind_param("ss", $from, $to);
    $st2->execute();
    $st2->close();

    // 3) Compute leave_days/present_days + recompute late/ut/ot/work + final status
    // ✅ FIX: If HOLIDAY/OSD/LEAVE/RESTDAY => DO NOT COUNT LATE/UT/OT/WORK
    $sqlCalc = "
      UPDATE tbl_attendance_daily d
      JOIN tbl_employee e
        ON e.emp_code=d.emp_code
       AND e.is_active='Active'
       AND e.emp_status IN ($in)

      LEFT JOIN tbl_attendance_holiday h
        ON h.hol_date=d.att_date AND h.is_active=1

      LEFT JOIN tbl_attendance_osd o
        ON o.emp_code=d.emp_code
       AND o.status='APPROVED'
       AND d.att_date BETWEEN o.date_from AND o.date_to

      LEFT JOIN tbl_attendance_restday r
        ON r.emp_code=d.emp_code
       AND r.dow = (CASE DAYOFWEEK(d.att_date) WHEN 1 THEN 7 ELSE DAYOFWEEK(d.att_date)-1 END)
       AND d.att_date >= r.effective_from
       AND (r.effective_to IS NULL OR d.att_date <= r.effective_to)

      LEFT JOIN tbl_leave_request lr
        ON lr.emp_code=d.emp_code
       AND lr.status='APPROVED'
       AND d.att_date BETWEEN lr.date_from AND lr.date_to
       AND lr.leave_id = (
          SELECT MIN(lr2.leave_id)
          FROM tbl_leave_request lr2
          WHERE lr2.emp_code=d.emp_code
            AND lr2.status='APPROVED'
            AND d.att_date BETWEEN lr2.date_from AND lr2.date_to
       )

      SET
        d.leave_days = IF(d.is_locked=1, d.leave_days,
          CASE
            WHEN lr.leave_id IS NULL THEN 0.00
            ELSE
              ROUND(
                GREATEST(
                  0,
                  TIMESTAMPDIFF(
                    MINUTE,
                    CONCAT(d.att_date,' ',
                      GREATEST('08:30:00',
                        TIME(CASE WHEN d.att_date=lr.date_from AND lr.time_from IS NOT NULL THEN lr.time_from ELSE '08:30:00' END)
                      )
                    ),
                    CONCAT(d.att_date,' ',
                      LEAST('17:00:00',
                        TIME(CASE WHEN d.att_date=lr.date_to AND lr.time_to IS NOT NULL THEN lr.time_to ELSE '17:00:00' END)
                      )
                    )
                  )
                ) / 510,
              2)
          END
        ),

        /* If day is HOLIDAY/OSD/LEAVE/RESTDAY => zero out computed mins */
        d.late_minutes = IF(d.is_locked=1, d.late_minutes,
          CASE
            WHEN h.hol_id IS NOT NULL THEN 0
            WHEN o.osd_id IS NOT NULL THEN 0
            WHEN (DAYOFWEEK(d.att_date)=1 OR r.rest_id IS NOT NULL) THEN 0
            WHEN lr.leave_id IS NOT NULL THEN 0
            WHEN d.time_in IS NULL THEN 0
            ELSE GREATEST(0, TIMESTAMPDIFF(MINUTE, CONCAT(d.att_date,' ',d.sched_in), d.time_in))
          END
        ),

        d.undertime_minutes = IF(d.is_locked=1, d.undertime_minutes,
          CASE
            WHEN h.hol_id IS NOT NULL THEN 0
            WHEN o.osd_id IS NOT NULL THEN 0
            WHEN (DAYOFWEEK(d.att_date)=1 OR r.rest_id IS NOT NULL) THEN 0
            WHEN lr.leave_id IS NOT NULL THEN 0
            WHEN d.time_out IS NULL THEN 0
            ELSE GREATEST(0, TIMESTAMPDIFF(MINUTE, d.time_out, CONCAT(d.att_date,' ',d.sched_out)))
          END
        ),

        d.overtime_minutes = IF(d.is_locked=1, d.overtime_minutes,
          CASE
            WHEN h.hol_id IS NOT NULL THEN 0
            WHEN o.osd_id IS NOT NULL THEN 0
            WHEN (DAYOFWEEK(d.att_date)=1 OR r.rest_id IS NOT NULL) THEN 0
            WHEN lr.leave_id IS NOT NULL THEN 0
            WHEN d.time_out IS NULL THEN 0
            ELSE GREATEST(0, TIMESTAMPDIFF(MINUTE, CONCAT(d.att_date,' ',d.sched_out), d.time_out))
          END
        ),

        d.work_minutes = IF(d.is_locked=1, d.work_minutes,
          CASE
            WHEN h.hol_id IS NOT NULL THEN 0
            WHEN o.osd_id IS NOT NULL THEN 0
            WHEN (DAYOFWEEK(d.att_date)=1 OR r.rest_id IS NOT NULL) THEN 0
            WHEN lr.leave_id IS NOT NULL THEN 0
            WHEN d.time_in IS NULL OR d.time_out IS NULL THEN 0
            ELSE GREATEST(0, TIMESTAMPDIFF(MINUTE, d.time_in, d.time_out))
          END
        ),

        /* present_days logic remains */
        d.present_days = IF(d.is_locked=1, d.present_days,
          CASE
            WHEN h.hol_id IS NOT NULL THEN 0.00
            WHEN o.osd_id IS NOT NULL THEN 1.00
            WHEN (DAYOFWEEK(d.att_date)=1 OR r.rest_id IS NOT NULL) THEN 0.00
            WHEN lr.leave_id IS NOT NULL THEN
              CASE WHEN d.time_in IS NULL THEN 0.00 ELSE ROUND(1.00 - d.leave_days, 2) END
            ELSE
              CASE WHEN d.time_in IS NULL THEN 0.00 ELSE 1.00 END
          END
        ),

        d.status = IF(d.is_locked=1, d.status,
          CASE
            WHEN h.hol_id IS NOT NULL THEN 'HOLIDAY'
            WHEN o.osd_id IS NOT NULL THEN 'OSD'
            WHEN (DAYOFWEEK(d.att_date)=1 OR r.rest_id IS NOT NULL) THEN 'RESTDAY'
            WHEN lr.leave_id IS NOT NULL AND d.leave_days >= 1.00 THEN 'LEAVE'
            WHEN d.time_in IS NULL THEN 'ABSENT'
            WHEN d.late_minutes > 0 THEN 'LATE'
            WHEN d.undertime_minutes > 0 THEN 'UNDERTIME'
            ELSE 'PRESENT'
          END
        ),

        d.computed_at = IF(d.is_locked=1, d.computed_at, NOW())

      WHERE d.att_date BETWEEN ? AND ?
        AND d.is_locked=0
    ";
    $st3 = $conn->prepare($sqlCalc);
    $st3->bind_param("ss", $from, $to);
    $st3->execute();
    $st3->close();

    $conn->commit();
    $_SESSION['success'] = "Status engine updated.";
    header("Location: attendance_status_engine.php?from=".urlencode($from)."&to=".urlencode($to));
    exit;

  } catch(Exception $ex){
    $conn->rollback();
    $_SESSION['error'] = "Engine failed: ".$ex->getMessage();
    header("Location: attendance_status_engine.php?from=".urlencode($from)."&to=".urlencode($to));
    exit;
  }
}

// Preview
$preview = [];
$stmtP = $conn->prepare("
  SELECT d.att_date, d.emp_code,
         CONCAT(e.emp_last_name, ', ', e.emp_first_name) AS emp_name,
         d.status, d.remarks,
         d.sched_in, d.sched_out,
         d.time_in, d.time_out,
         d.late_minutes, d.undertime_minutes, d.overtime_minutes,
         d.leave_days, d.present_days
  FROM tbl_attendance_daily d
  JOIN tbl_employee e ON e.emp_code=d.emp_code
  WHERE d.att_date BETWEEN ? AND ?
    AND e.is_active='Active'
    AND e.emp_status IN ($in)
  ORDER BY d.att_date DESC, emp_name ASC
  LIMIT 200
");
$stmtP->bind_param("ss", $from, $to);
$stmtP->execute();
$resP = $stmtP->get_result();
while($r=$resP->fetch_assoc()) $preview[] = $r;
$stmtP->close();
?>

<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">
  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header">
      <h1>Attendance <small>Status Engine</small></h1>
    </section>

    <section class="content">
      <?php echo $alertHtml; ?>

      <div class="box box-primary">
        <div class="box-header with-border">
          <h3 class="box-title">Run Status Engine</h3>
        </div>
        <div class="box-body">
          <form method="post" class="form-inline">
            <label>From</label>
            <input type="date" class="form-control" name="from" value="<?php echo h($from); ?>" required>

            <label style="margin-left:10px;">To</label>
            <input type="date" class="form-control" name="to" value="<?php echo h($to); ?>" required>

            <button class="btn btn-primary" type="submit" name="run_engine" style="margin-left:10px;">
              <i class="fa fa-cogs"></i> Run Engine
            </button>
          </form>
        </div>
      </div>

      <div class="box">
        <div class="box-header with-border">
          <h3 class="box-title">Preview (latest 200 rows)</h3>
        </div>
        <div class="box-body table-responsive">
          <table class="table table-bordered table-striped" id="prevTbl">
            <thead>
              <tr>
                <th>Date</th>
                <th>Emp Code</th>
                <th>Name</th>
                <th>Status</th>
                <th>Remarks</th>
                <th>Sched In</th>
                <th>Sched Out</th>
                <th>Time In</th>
                <th>Time Out</th>
                <th>Late</th>
                <th>UT</th>
                <th>OT</th>
                <th>Leave</th>
                <th>Present</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach($preview as $p): ?>
              <tr>
                <td><?php echo h($p['att_date']); ?></td>
                <td><?php echo h($p['emp_code']); ?></td>
                <td><?php echo h($p['emp_name']); ?></td>
                <td><b><?php echo h($p['status']); ?></b></td>
                <td><?php echo h($p['remarks']); ?></td>
                <td><?php echo h($p['sched_in']); ?></td>
                <td><?php echo h($p['sched_out']); ?></td>
                <td><?php echo h($p['time_in']); ?></td>
                <td><?php echo h($p['time_out']); ?></td>
                <td><?php echo (int)$p['late_minutes']; ?></td>
                <td><?php echo (int)$p['undertime_minutes']; ?></td>
                <td><?php echo (int)$p['overtime_minutes']; ?></td>
                <td><?php echo h(number_format((float)$p['leave_days'],2)); ?></td>
                <td><?php echo h(number_format((float)$p['present_days'],2)); ?></td>
              </tr>
              <?php endforeach; ?>
              <?php if(empty($preview)): ?>
              <tr><td colspan="14" class="text-center text-muted">No rows.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </section>
  </div>

  <?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>
<script>
$(function(){
  if ($.fn.DataTable) $('#prevTbl').DataTable({pageLength: 25});
});
</script>
</body>
</html>
