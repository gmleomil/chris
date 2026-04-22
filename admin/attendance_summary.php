<?php
include 'includes/session.php';
include 'includes/header.php';

date_default_timezone_set('Asia/Manila');
function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to'] ?? date('Y-m-t');

// Optional: do not count future days (default ON)
$capFuture = isset($_GET['cap_future']) ? (int)$_GET['cap_future'] : 1;

// Optional: include today in absence counting? default YES
$includeToday = isset($_GET['include_today']) ? (int)$_GET['include_today'] : 1;

function validDate($d){ return (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $d); }
if(!validDate($from)) $from = date('Y-m-01');
if(!validDate($to)) $to = date('Y-m-t');
if(strtotime($to) < strtotime($from)) { $tmp=$from; $from=$to; $to=$tmp; }

// --- Effective "as of" end date (cap future)
$today = date('Y-m-d');
$asOf = $to;

if ($capFuture === 1) {
  // If you want "not yet done" to exclude today too, set include_today=0
  $cutoff = $includeToday ? $today : date('Y-m-d', strtotime('-1 day'));
  if (strtotime($asOf) > strtotime($cutoff)) $asOf = $cutoff;
}

// If from is after asOf, clamp from as well (avoid empty/inverted range)
if (strtotime($from) > strtotime($asOf)) {
  $from = $asOf;
}

// eligible employee statuses for summary
$ELIGIBLE = ["FULL TIME","FULL TIME PROBATIONARY","PROBATIONARY"];
$in = "'" . implode("','", array_map([$conn,'real_escape_string'], $ELIGIBLE)) . "'";

/*
  - Use tbl_calendar_date as base.
  - Working day = NOT holiday AND NOT restday
  - Absent = working day AND (daily.status is NULL OR daily.status='ABSENT')
  - CAP FUTURE: query uses $asOf (effective end date)
*/
$sql = "
SELECT
  e.emp_code AS bio_no,
  CONCAT(e.emp_last_name, ', ', e.emp_first_name, IFNULL(CONCAT(' ', e.emp_middle_name), '')) AS employee_name,

  SUM(CASE WHEN d.status IN ('PRESENT','LATE','UNDERTIME') AND IFNULL(d.late_minutes,0) > 0 THEN 1 ELSE 0 END) AS no_of_lates,
  SUM(CASE WHEN d.status IN ('PRESENT','LATE','UNDERTIME') THEN IFNULL(d.late_minutes,0) ELSE 0 END) AS late_total_minutes,

  SUM(IFNULL(d.present_days,0)) AS present_days,
  SUM(IFNULL(d.leave_days,0))   AS leave_days,

  SUM(CASE WHEN d.status='OSD'     THEN 1 ELSE 0 END) AS osd_days,
  SUM(CASE WHEN d.status='HOLIDAY' THEN 1 ELSE 0 END) AS holiday_days_total,
  SUM(CASE WHEN d.status='RESTDAY' THEN 1 ELSE 0 END) AS rest_days,

  SUM(
    CASE
      WHEN h.hol_id IS NULL
       AND NOT (DAYOFWEEK(c.cal_date)=1 OR r.rest_id IS NOT NULL)
      THEN 1 ELSE 0
    END
  ) AS working_days,

  SUM(
    CASE
      WHEN h.hol_id IS NULL
       AND NOT (DAYOFWEEK(c.cal_date)=1 OR r.rest_id IS NOT NULL)
       AND (d.status IS NULL OR d.status='ABSENT')
      THEN 1 ELSE 0
    END
  ) AS absent_days

FROM tbl_employee e
JOIN tbl_calendar_date c
  ON c.cal_date BETWEEN ? AND ?

LEFT JOIN tbl_attendance_holiday h
  ON h.hol_date=c.cal_date AND h.is_active=1

LEFT JOIN tbl_attendance_restday r
  ON r.emp_code=e.emp_code
 AND r.dow = (CASE DAYOFWEEK(c.cal_date) WHEN 1 THEN 7 ELSE DAYOFWEEK(c.cal_date)-1 END)
 AND c.cal_date >= r.effective_from
 AND (r.effective_to IS NULL OR c.cal_date <= r.effective_to)

LEFT JOIN tbl_attendance_daily d
  ON d.emp_code=e.emp_code
 AND d.att_date=c.cal_date

WHERE e.is_active='Active'
  AND e.emp_status IN ($in)

GROUP BY e.emp_code, employee_name
ORDER BY employee_name ASC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $from, $asOf);
$stmt->execute();
$res = $stmt->get_result();

$rows = [];
while($r = $res->fetch_assoc()){
  $lateMin = (int)$r['late_total_minutes'];
  $hh = intdiv($lateMin, 60);
  $mm = $lateMin % 60;
  if($lateMin <= 0) $r['late_hours_text'] = "0";
  else $r['late_hours_text'] = ($hh>0 ? ($hh." hour".($hh>1?"s":"")." ") : "") . ($mm>0 ? ($mm." minute".($mm>1?"s":"")) : "0");

  $rows[] = $r;
}
$stmt->close();
?>

<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">
  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header">
      <h1>Attendance <small>Summary</small></h1>
      <p class="text-muted" style="margin:6px 0 0;">
        Showing results from <b><?php echo h($from); ?></b> to <b><?php echo h($asOf); ?></b>
        <?php if($asOf !== $to): ?>
          <span class="label label-warning" style="margin-left:6px;">Capped to today</span>
        <?php endif; ?>
      </p>
    </section>

    <section class="content">

      <div class="box box-primary">
        <div class="box-header with-border">
          <div class="pull-right">
            <button type="button" class="btn btn-success btn-sm" id="btnRunAttendance">
              <i class="fa fa-refresh"></i> Run Attendance
            </button>

            <a class="btn btn-primary btn-sm" target="_blank"
               href="attendance_summary_print.php?from=<?php echo urlencode($from); ?>&to=<?php echo urlencode($asOf); ?>">
              <i class="fa fa-print"></i> Print Report
            </a>
          </div>
          <h3 class="box-title">Attendance Summary</h3>
        </div>

        <div class="box-body">
          <form class="form-inline" method="get" style="margin-bottom:10px;">
            <label>From:</label>
            <input type="date" class="form-control" name="from" value="<?php echo h($from); ?>">

            <label style="margin-left:10px;">To:</label>
            <input type="date" class="form-control" name="to" value="<?php echo h($to); ?>">

            <label style="margin-left:10px;">
              <input type="checkbox" name="cap_future" value="1" <?php echo $capFuture ? 'checked' : ''; ?>>
              Don’t count future dates
            </label>

            <label style="margin-left:10px;">
              <input type="checkbox" name="include_today" value="1" <?php echo $includeToday ? 'checked' : ''; ?>>
              Include today
            </label>

            <button type="submit" class="btn btn-primary" style="margin-left:10px;">
              <i class="fa fa-search"></i> Load
            </button>
          </form>

          <div class="table-responsive">
            <table id="attSumTbl" class="table table-bordered table-striped">
              <thead>
                <tr>
                  <th>Bio #</th>
                  <th>Employee Name</th>
                  <th>No. of Lates</th>
                  <th>Total Late Time</th>
                  <th>Absent</th>
                  <th>Present</th>
                  <th>Leave</th>
                  <th>Holiday</th>
                  <th>Events (OSD)</th>
                  <th>Restdays</th>
                  <th style="width:110px;">Action</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach($rows as $r): ?>
                <tr>
                  <td><?php echo h($r['bio_no']); ?></td>
                  <td><?php echo h($r['employee_name']); ?></td>
                  <td><?php echo (int)$r['no_of_lates']; ?></td>
                  <td><?php echo h($r['late_hours_text']); ?></td>
                  <td><?php echo (int)$r['absent_days']; ?></td>
                  <td><b><?php echo h(number_format((float)$r['present_days'], 2)); ?></b></td>
                  <td><?php echo h(number_format((float)$r['leave_days'], 2)); ?></td>
                  <td><?php echo (int)$r['holiday_days_total']; ?></td>
                  <td><?php echo (int)$r['osd_days']; ?></td>
                  <td><?php echo (int)$r['rest_days']; ?></td>
                  <td>
                    <a class="btn btn-info btn-xs"
                      href="attendance_employee_view.php?emp_code=<?php echo urlencode($r['bio_no']); ?>&from=<?php echo urlencode($from); ?>&to=<?php echo urlencode($asOf); ?>">
                      <i class="fa fa-eye"></i> View
                    </a>
                  </td>
                </tr>
                <?php endforeach; ?>

                <?php if(empty($rows)): ?>
                  <tr><td colspan="11" class="text-center text-muted">No records.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>

          <p class="text-muted" style="margin-top:8px;">
            Absent is counted only up to the effective end date (<b><?php echo h($asOf); ?></b>).
          </p>

        </div>
      </div>

    </section>
  </div>

  <?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>
<script>
$(function(){
  if ($.fn.DataTable) $('#attSumTbl').DataTable({
    pageLength: 25,
    order: [[1,'asc']]
  });

  $('#btnRunAttendance').on('click', function(){
    var from = $('input[name="from"]').val();
    var to   = $('input[name="to"]').val();
    if(!from || !to){
      alert('Please select From and To dates.');
      return;
    }

    // cap to today in UI too (so pipeline does not waste time on future dates)
    var today = new Date();
    var yyyy = today.getFullYear();
    var mm = String(today.getMonth()+1).padStart(2,'0');
    var dd = String(today.getDate()).padStart(2,'0');
    var todayStr = yyyy + '-' + mm + '-' + dd;

    var capFuture = $('input[name="cap_future"]').is(':checked');
    var includeToday = $('input[name="include_today"]').is(':checked');

    var cutoff = todayStr;
    if(capFuture && !includeToday){
      // yesterday
      var y = new Date(today.getTime() - 86400000);
      cutoff = y.getFullYear() + '-' + String(y.getMonth()+1).padStart(2,'0') + '-' + String(y.getDate()).padStart(2,'0');
    }

    var effectiveTo = to;
    if(capFuture && effectiveTo > cutoff) effectiveTo = cutoff;

    if(!confirm('Run Attendance Compute + Status Engine for ' + from + ' to ' + effectiveTo + '?')) return;

    var $btn = $(this);
    $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Running...');

    $.ajax({
      url: 'attendance_run_pipeline.php',
      method: 'POST',
      dataType: 'json',
      data: { from: from, to: effectiveTo },
      success: function(resp){
        if(resp && resp.status){
          alert(resp.message || 'Done!');
          window.location.href = 'attendance_summary.php?from=' + encodeURIComponent(from) + '&to=' + encodeURIComponent(to)
            + '&cap_future=' + (capFuture?1:0) + '&include_today=' + (includeToday?1:0);
        }else{
          alert((resp && resp.message) ? resp.message : 'Failed.');
          $btn.prop('disabled', false).html('<i class="fa fa-refresh"></i> Run Attendance');
        }
      },
      error: function(xhr){
        console.log(xhr.responseText);
        alert('Error: ' + xhr.status + ' ' + xhr.statusText + '\n\n' + (xhr.responseText || ''));
        $btn.prop('disabled', false).html('<i class="fa fa-refresh"></i> Run Attendance');
      }
    });
  });
});
</script>
</body>
</html>