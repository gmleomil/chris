<?php include 'includes/session.php'; ?>
<?php
if(!isset($_SESSION['emp_id'])){
  $_SESSION['error'] = "Please login first.";
  header("Location: emp_login.php");
  exit();
}

date_default_timezone_set('Asia/Manila');

if (!function_exists('h')) {
  function h($v){
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
  }
}

function hasColumn($conn, $table, $column){
  $t = str_replace('`','``',$table);
  $c = $conn->real_escape_string($column);
  $q = $conn->query("SHOW COLUMNS FROM `{$t}` LIKE '{$c}'");
  return ($q && $q->num_rows > 0);
}

$emp_id = (int)$_SESSION['emp_id'];

// load employee
$stmtEmp = $conn->prepare("
  SELECT emp_id, emp_code, emp_first_name, emp_middle_name, emp_last_name
  FROM tbl_employee
  WHERE emp_id = ? AND is_active = 'Active'
  LIMIT 1
");
if(!$stmtEmp){
  $_SESSION['error'] = "Server error: failed to load employee.";
  header("Location: employee_dashboard.php");
  exit();
}
$stmtEmp->bind_param("i", $emp_id);
$stmtEmp->execute();
$emp = $stmtEmp->get_result()->fetch_assoc();
$stmtEmp->close();

if(!$emp){
  $_SESSION['error'] = "Employee record not found.";
  header("Location: employee_dashboard.php");
  exit();
}

$emp_code = trim((string)($emp['emp_code'] ?? ''));
$emp_name = trim(
  ($emp['emp_first_name'] ?? '').' '.
  ($emp['emp_middle_name'] ?? '').' '.
  ($emp['emp_last_name'] ?? '')
);

if($emp_code === ''){
  $_SESSION['error'] = "Employee code not found.";
  header("Location: employee_dashboard.php");
  exit();
}

$status = isset($_GET['status']) ? trim($_GET['status']) : 'ALL';
$allowed = ['PENDING','APPROVED','REJECTED','ALL'];
if(!in_array($status, $allowed, true)) $status = 'ALL';

$hasRequestedByEmpId = hasColumn($conn, 'tbl_attendance_osd', 'requested_by_emp_id');
$hasEmployeeRemarks  = hasColumn($conn, 'tbl_attendance_osd', 'employee_remarks');
$hasTurnaroundHours  = hasColumn($conn, 'tbl_attendance_osd', 'turnaround_hours');
$hasTurnaroundDays   = hasColumn($conn, 'tbl_attendance_osd', 'turnaround_days');

// alerts
$alertHtml = '';
if(isset($_SESSION['error'])){
  $alertHtml .= "<div class='alert alert-danger'>".h($_SESSION['error'])."</div>";
  unset($_SESSION['error']);
}
if(isset($_SESSION['success'])){
  $alertHtml .= "<div class='alert alert-success'>".h($_SESSION['success'])."</div>";
  unset($_SESSION['success']);
}

// query history
$selectCols = "
  o.osd_id,
  o.emp_code,
  o.date_from,
  o.date_to,
  o.osd_type,
  o.location,
  o.remarks,
  o.status,
  o.encoded_by,
  o.approved_by,
  o.approved_at,
  o.created_at
";

if($hasRequestedByEmpId){
  $selectCols .= ", o.requested_by_emp_id";
}
if($hasEmployeeRemarks){
  $selectCols .= ", o.employee_remarks";
}
if($hasTurnaroundHours){
  $selectCols .= ", o.turnaround_hours";
}
if($hasTurnaroundDays){
  $selectCols .= ", o.turnaround_days";
}

$sql = "
  SELECT {$selectCols},
         ap.ua_first_name AS app_fname,
         ap.ua_last_name AS app_lname
  FROM tbl_attendance_osd o
  LEFT JOIN tbl_user_account ap ON ap.ua_id = o.approved_by
  WHERE o.emp_code = ?
";

$params = [];
$types = "s";
$params[] = $emp_code;

if($hasRequestedByEmpId){
  $sql .= " AND (o.requested_by_emp_id = ? OR o.requested_by_emp_id IS NULL) ";
  $types .= "i";
  $params[] = $emp_id;
}

if($status !== 'ALL'){
  $sql .= " AND o.status = ? ";
  $types .= "s";
  $params[] = $status;
}

$sql .= " ORDER BY o.created_at DESC, o.osd_id DESC LIMIT 300 ";

$stmt = $conn->prepare($sql);
if(!$stmt){
  $_SESSION['error'] = "Server error: failed to load OSD records.";
  header("Location: employee_dashboard.php");
  exit();
}
$stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();

$rows = [];
while($r = $res->fetch_assoc()){
  $rows[] = $r;
}
$stmt->close();
?>
<?php include 'includes/header.php'; ?>

<body class="hold-transition skin-blue layout-top-nav">
<div class="wrapper">

  <?php include 'includes/navbar.php'; ?>

  <div class="content-wrapper">
    <div class="container">

      <section class="content-header">
        <h1>Out-of-School Duty</h1>
        <ol class="breadcrumb">
          <li><a href="employee_dashboard.php"><i class="fa fa-dashboard"></i> Home</a></li>
          <li class="active">OSD</li>
        </ol>
      </section>

      <section class="content">
        <?php echo $alertHtml; ?>

        <div class="box box-primary">
          <div class="box-header with-border">
            <h3 class="box-title">My OSD Requests</h3>
            <div class="box-tools pull-right">
              <a class="btn btn-default btn-sm" href="employee_osd.php?status=ALL">All</a>
              <a class="btn btn-default btn-sm" href="employee_osd.php?status=PENDING">Pending</a>
              <a class="btn btn-default btn-sm" href="employee_osd.php?status=APPROVED">Approved</a>
              <a class="btn btn-default btn-sm" href="employee_osd.php?status=REJECTED">Rejected</a>
              <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#addOSDRequest">
                <i class="fa fa-plus"></i> Apply OSD
              </button>
            </div>
          </div>

          <div class="box-body">
            <div class="row" style="margin-bottom:10px;">
              <div class="col-sm-12">
                <strong>Employee:</strong> <?php echo h($emp_name); ?>
                &nbsp; | &nbsp;
                <strong>Bio No:</strong> <?php echo h($emp_code); ?>
              </div>
            </div>

            <div class="table-responsive">
              <table id="osdEmployeeTable" class="table table-bordered table-striped">
                <thead>
                  <tr>
                    <th>Filed</th>
                    <th>Status</th>
                    <th>Date From</th>
                    <th>Date To</th>
                    <th>Type</th>
                    <th>Location</th>
                    <th>Remarks</th>
                    <?php if($hasEmployeeRemarks): ?>
                      <th>My Note</th>
                    <?php endif; ?>
                    <th>Approved By</th>
                    <th>Approved At</th>
                    <?php if($hasTurnaroundHours || $hasTurnaroundDays): ?>
                      <th>Turnaround</th>
                    <?php endif; ?>
                  </tr>
                </thead>
                <tbody>
                  <?php if(empty($rows)): ?>
                    <tr>
                      <td colspan="<?php echo ($hasEmployeeRemarks ? ($hasTurnaroundHours || $hasTurnaroundDays ? 11 : 10) : ($hasTurnaroundHours || $hasTurnaroundDays ? 10 : 9)); ?>" class="text-center text-muted">
                        No OSD records found.
                      </td>
                    </tr>
                  <?php else: ?>
                    <?php foreach($rows as $r): ?>
                      <?php
                        $st = $r['status'] ?? '';
                        $cls = ($st === 'PENDING') ? 'label label-warning' : (($st === 'APPROVED') ? 'label label-success' : 'label label-danger');
                        $approvedBy = trim(($r['app_fname'] ?? '').' '.($r['app_lname'] ?? ''));

                        $turnaroundText = '-';
                        if($hasTurnaroundHours && isset($r['turnaround_hours']) && $r['turnaround_hours'] !== null && $r['turnaround_hours'] !== ''){
                          $turnaroundText = number_format((float)$r['turnaround_hours'], 2).' hrs';
                          if($hasTurnaroundDays && isset($r['turnaround_days']) && $r['turnaround_days'] !== null && $r['turnaround_days'] !== ''){
                            $turnaroundText .= ' / '.number_format((float)$r['turnaround_days'], 2).' days';
                          }
                        }
                      ?>
                      <tr>
                        <td><?php echo h($r['created_at']); ?></td>
                        <td><span class="<?php echo $cls; ?>"><?php echo h($st); ?></span></td>
                        <td><?php echo h($r['date_from']); ?></td>
                        <td><?php echo h($r['date_to']); ?></td>
                        <td><?php echo h($r['osd_type']); ?></td>
                        <td><?php echo h($r['location']); ?></td>
                        <td style="max-width:220px;"><?php echo h($r['remarks']); ?></td>
                        <?php if($hasEmployeeRemarks): ?>
                          <td style="max-width:220px;"><?php echo h($r['employee_remarks'] ?? ''); ?></td>
                        <?php endif; ?>
                        <td><?php echo h($approvedBy ?: '-'); ?></td>
                        <td><?php echo h($r['approved_at'] ?: '-'); ?></td>
                        <?php if($hasTurnaroundHours || $hasTurnaroundDays): ?>
                          <td><?php echo h($turnaroundText); ?></td>
                        <?php endif; ?>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>

          <div class="box-footer">
            <p class="text-muted" style="margin:0;">
              OSD requests submitted here are subject to HR/Admin approval before they are treated as official OSD records.
            </p>
          </div>
        </div>

      </section>

    </div>
  </div>

  <?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>

<div class="modal fade" id="addOSDRequest" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form class="form-horizontal" method="POST" action="employee_osd_submit.php" autocomplete="off">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal">&times;</button>
          <h4 class="modal-title"><b>Apply OSD</b></h4>
        </div>

        <div class="modal-body">

          <div class="alert alert-info" style="margin-bottom:15px;">
            Your OSD request will be submitted for approval by HR/Admin.
          </div>

          <div class="form-group">
            <label class="col-sm-3 control-label">Employee</label>
            <div class="col-sm-9">
              <input type="text" class="form-control" value="<?php echo h($emp_name); ?> (<?php echo h($emp_code); ?>)" readonly>
            </div>
          </div>

          <div class="form-group">
            <label class="col-sm-3 control-label">Date From</label>
            <div class="col-sm-9">
              <input type="date" class="form-control" name="date_from" required>
            </div>
          </div>

          <div class="form-group">
            <label class="col-sm-3 control-label">Date To</label>
            <div class="col-sm-9">
              <input type="date" class="form-control" name="date_to" required>
            </div>
          </div>

          <div class="form-group">
            <label class="col-sm-3 control-label">Type</label>
            <div class="col-sm-9">
              <input type="text" class="form-control" name="osd_type" value="OFFICIAL" required>
            </div>
          </div>

          <div class="form-group">
            <label class="col-sm-3 control-label">Location</label>
            <div class="col-sm-9">
              <input type="text" class="form-control" name="location">
            </div>
          </div>

          <div class="form-group">
            <label class="col-sm-3 control-label">Remarks</label>
            <div class="col-sm-9">
              <textarea class="form-control" name="remarks" rows="3" placeholder="Official purpose / brief details"></textarea>
            </div>
          </div>

          <?php if($hasEmployeeRemarks): ?>
          <div class="form-group">
            <label class="col-sm-3 control-label">My Note</label>
            <div class="col-sm-9">
              <textarea class="form-control" name="employee_remarks" rows="3" placeholder="Optional note for HR/Admin"></textarea>
            </div>
          </div>
          <?php endif; ?>

        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close</button>
          <button type="submit" class="btn btn-primary"><i class="fa fa-send"></i> Submit Request</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
$(function(){
  if ($.fn.DataTable) {
    $('#osdEmployeeTable').DataTable({
      "order": [[0, "desc"]]
    });
  }
});
</script>

</body>
</html>