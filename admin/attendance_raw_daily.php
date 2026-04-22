<?php
include 'includes/session.php';
include 'includes/timezone.php';
include 'includes/header.php';

date_default_timezone_set('Asia/Manila');

function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function hasTable($conn, $table){
  $t = $conn->real_escape_string($table);
  $q = $conn->query("SHOW TABLES LIKE '{$t}'");
  return ($q && $q->num_rows > 0);
}

function punchLabel($t){
  if ($t === null || $t === '') return '';
  $t = (int)$t;
  // Adjust mapping if your device uses different meaning
  if($t === 0) return "IN";
  if($t === 1) return "OUT";
  return "TYPE ".$t;
}

$today = date('Y-m-d');

// Filters (default today)
$from = $_GET['from'] ?? $today;
$to   = $_GET['to']   ?? $today;

function validDate($d){ return (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $d); }
if(!validDate($from)) $from = $today;
if(!validDate($to))   $to   = $today;

// normalize if reversed
if(strtotime($to) < strtotime($from)){
  $tmp = $from; $from = $to; $to = $tmp;
}

$fromDT = $from." 00:00:00";
$toDT   = $to." 23:59:59";

$rows = [];

// Ensure needed tables exist
if(!hasTable($conn,'tbl_attendance_raw')){
  $_SESSION['error'] = "Missing table: tbl_attendance_raw";
} else {

  // Join to show employee name + device name
  $sql = "
    SELECT
      r.raw_id,
      r.device_id,
      r.emp_code,
      r.punch_time,
      r.punch_type,
      r.verify_mode,
      r.work_code,
      r.source,

      CONCAT(
        IFNULL(e.emp_last_name,''), ', ',
        IFNULL(e.emp_first_name,''), 
        CASE 
          WHEN e.emp_middle_name IS NULL OR e.emp_middle_name = '' THEN ''
          ELSE CONCAT(' ', e.emp_middle_name)
        END
      ) AS employee_name,

      d.device_name
    FROM tbl_attendance_raw r
    LEFT JOIN tbl_employee e
      ON e.emp_code = r.emp_code
    LEFT JOIN tbl_bio_device d
      ON d.device_id = r.device_id
    WHERE r.punch_time BETWEEN ? AND ?
    ORDER BY r.punch_time DESC
  ";

  $stmt = $conn->prepare($sql);
  if(!$stmt){
    $_SESSION['error'] = "Query prepare failed: ".$conn->error;
  } else {
    $stmt->bind_param("ss", $fromDT, $toDT);
    $stmt->execute();
    $res = $stmt->get_result();
    if($res){
      while($r = $res->fetch_assoc()){
        $rows[] = $r;
      }
    }
    $stmt->close();
  }
}
?>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header">
      <h1>Attendance Logs <small>Raw (Device Logs)</small></h1>
      <ol class="breadcrumb">
        <li><a href="home.php"><i class="fa fa-dashboard"></i> Home</a></li>
        <li class="active">Attendance Logs</li>
      </ol>
    </section>

    <section class="content">

      <?php
        if(isset($_SESSION['error'])){
          echo "
            <div class='alert alert-danger alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert' aria-hidden='true'>&times;</button>
              <h4><i class='icon fa fa-warning'></i> Error!</h4>
              ".h($_SESSION['error'])."
            </div>
          ";
          unset($_SESSION['error']);
        }
        if(isset($_SESSION['success'])){
          echo "
            <div class='alert alert-success alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert' aria-hidden='true'>&times;</button>
              <h4><i class='icon fa fa-check'></i> Success!</h4>
              ".h($_SESSION['success'])."
            </div>
          ";
          unset($_SESSION['success']);
        }
      ?>

      <!-- Filters -->
      <div class="box">
        <div class="box-header with-border">
          <h3 class="box-title">Filter by Date</h3>
        </div>
        <div class="box-body">
          <form class="form-inline" method="GET" action="">
            <div class="form-group">
              <label for="from">From</label>
              <input type="date" class="form-control" name="from" id="from" value="<?php echo h($from); ?>">
            </div>
            <div class="form-group" style="margin-left:10px;">
              <label for="to">To</label>
              <input type="date" class="form-control" name="to" id="to" value="<?php echo h($to); ?>">
            </div>

            <button type="submit" class="btn btn-primary" style="margin-left:10px;">
              <i class="fa fa-filter"></i> Apply
            </button>

            <a class="btn btn-default" style="margin-left:5px;"
               href="?from=<?php echo h($today); ?>&to=<?php echo h($today); ?>">
              Today
            </a>
          </form>

          <hr style="margin:12px 0;">

          <div>
            <strong>Showing:</strong> <?php echo h($from); ?> to <?php echo h($to); ?>
            <span class="pull-right">
              <strong>Total logs:</strong> <?php echo number_format(count($rows)); ?>
            </span>
          </div>
        </div>
      </div>

      <!-- Table -->
      <div class="box">
        <div class="box-header with-border">
          <h3 class="box-title">Logs</h3>
        </div>
        <div class="box-body table-responsive">
          <table id="rawTable" class="table table-bordered table-striped">
            <thead>
              <tr>
                <th>#</th>
                <th>Date/Time</th>
                <th>Employee</th>
                <th>Emp Code</th>
                <th>Device</th>
                <th>Source</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach($rows as $r): ?>
                <tr>
                  <td><?php echo (int)$r['raw_id']; ?></td>
                  <td><?php echo h($r['punch_time']); ?></td>

                  <td>
                    <strong><?php echo h(trim($r['employee_name']) ?: 'Unknown Employee'); ?></strong>
                  </td>

                  <td><?php echo h($r['emp_code']); ?></td>

                  <td>
                    <span class="label label-primary">
                      <?php echo h($r['device_name'] ?: ('Device #'.(int)$r['device_id'])); ?>
                    </span>
                  </td>

                 
                  <td><?php echo h($r['source']); ?></td>
                </tr>
              <?php endforeach; ?>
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
$(function () {
  $('#rawTable').DataTable({
    "order": [[1, "desc"]],
    "pageLength": 25
  });
});
</script>
</body>
</html>