<?php
include 'includes/session.php';
include 'includes/header.php';

if (!isset($_SESSION['emp_id'])) {
  $_SESSION['error'] = 'Please log in first.';
  header('location: index.php');
  exit();
}

function h($v){
  return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function hasColumn($conn, $table, $column){
  $t = str_replace('`','``',$table);
  $c = $conn->real_escape_string($column);
  $q = $conn->query("SHOW COLUMNS FROM `{$t}` LIKE '{$c}'");
  return ($q && $q->num_rows > 0);
}

$emp_code = (string)($_SESSION['emp_code'] ?? ($user['emp_code'] ?? ''));
if($emp_code === ''){
  $_SESSION['error'] = 'Missing employee code session.';
  header('location: employee_dashboard.php');
  exit();
}

// request table check
$hasTable = false;
$qCheck = $conn->query("SHOW TABLES LIKE 'tbl_coe_requests'");
if($qCheck && $qCheck->num_rows > 0){
  $hasTable = true;
}

$hasTurnaroundHours = false;
$hasTurnaroundDays  = false;
$hasApprovedBy      = false;
if($hasTable){
  $hasTurnaroundHours = hasColumn($conn, 'tbl_coe_requests', 'turnaround_hours');
  $hasTurnaroundDays  = hasColumn($conn, 'tbl_coe_requests', 'turnaround_days');
  $hasApprovedBy      = hasColumn($conn, 'tbl_coe_requests', 'approved_by');
}

// fetch requests
$rows = [];
if($hasTable){
  $selectExtra = '';
  $joinExtra = '';

  if($hasTurnaroundHours){
    $selectExtra .= ", r.turnaround_hours";
  }
  if($hasTurnaroundDays){
    $selectExtra .= ", r.turnaround_days";
  }
  if($hasApprovedBy){
    $selectExtra .= ", r.approved_by, ua.ua_first_name AS app_fname, ua.ua_last_name AS app_lname";
    $joinExtra .= " LEFT JOIN tbl_user_account ua ON ua.ua_id = r.approved_by ";
  }

  $stmt = $conn->prepare("
    SELECT
      r.coe_id,
      r.emp_code,
      r.purpose,
      r.remarks,
      r.status,
      r.requested_at,
      r.approved_at,
      r.file_path
      {$selectExtra}
    FROM tbl_coe_requests r
    {$joinExtra}
    WHERE r.emp_code=?
    ORDER BY r.requested_at DESC
  ");
  if($stmt){
    $stmt->bind_param("s", $emp_code);
    $stmt->execute();
    $res = $stmt->get_result();
    while($res && ($r = $res->fetch_assoc())){
      $rows[] = $r;
    }
    $stmt->close();
  }
}

// turnaround display config if request has not yet been processed
$turnaround_days_default = 3;
?>

<body class="hold-transition skin-blue layout-top-nav">
<div class="wrapper">

  <?php include 'includes/navbar.php'; ?>

  <div class="content-wrapper">
    <div class="container">

      <section class="content-header">
        <h1>Certificate of Employment (COE)</h1>
        <ol class="breadcrumb">
          <li><a href="employee_dashboard.php"><i class="fa fa-dashboard"></i> Home</a></li>
          <li class="active">COE Request</li>
        </ol>
      </section>

      <section class="content">

        <?php
        if(isset($_SESSION['error'])){
          echo "<div class='alert alert-danger'>".h($_SESSION['error'])."</div>";
          unset($_SESSION['error']);
        }
        if(isset($_SESSION['success'])){
          echo "<div class='alert alert-success'>".h($_SESSION['success'])."</div>";
          unset($_SESSION['success']);
        }
        ?>

        <?php if(!$hasTable): ?>
          <div class="alert alert-warning">
            COE request module is not yet ready. Please contact HR/Admin.
          </div>
        <?php else: ?>

        <div class="alert alert-info">
          <b>Processing Time:</b> COE requests are processed within
          <b><?php echo (int)$turnaround_days_default; ?> working days</b>.
        </div>

        <div style="margin-bottom:15px;">
          <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#addModal">
            <i class="fa fa-plus"></i> Request COE
          </button>
        </div>

        <div class="box box-primary">
          <div class="box-header with-border">
            <h3 class="box-title">My COE Requests</h3>
          </div>

          <div class="box-body table-responsive">
            <table id="coeTable" class="table table-bordered table-striped">
              <thead>
                <tr>
                  <th>Date Requested</th>
                  <th>Purpose</th>
                  <th>Remarks</th>
                  <th>Status</th>
                  <?php if($hasApprovedBy): ?>
                    <th>Approved By</th>
                  <?php endif; ?>
                  <th>Approved At</th>
                  <?php if($hasTurnaroundHours || $hasTurnaroundDays): ?>
                    <th>Turnaround</th>
                  <?php endif; ?>
                  <th>Remarks</th>
                </tr>
              </thead>
              <tbody>
                <?php if(empty($rows)): ?>
                  <tr>
                    <td colspan="<?php echo ($hasApprovedBy ? 1 : 0) + (($hasTurnaroundHours || $hasTurnaroundDays) ? 1 : 0) + 6; ?>" class="text-center text-muted">
                      No records found.
                    </td>
                  </tr>
                <?php else: ?>
                  <?php foreach($rows as $r): ?>
                    <?php
                      $status = strtoupper((string)($r['status'] ?? 'PENDING'));
                      if($status === 'PENDING'){
                        $badge = 'label label-warning';
                      } elseif($status === 'APPROVED'){
                        $badge = 'label label-success';
                      } else {
                        $badge = 'label label-danger';
                      }

                      $turnaroundText = '-';
                      if($hasTurnaroundHours && isset($r['turnaround_hours']) && $r['turnaround_hours'] !== null && $r['turnaround_hours'] !== ''){
                        $turnaroundText = number_format((float)$r['turnaround_hours'], 2).' hrs';
                        if($hasTurnaroundDays && isset($r['turnaround_days']) && $r['turnaround_days'] !== null && $r['turnaround_days'] !== ''){
                          $turnaroundText .= ' / '.number_format((float)$r['turnaround_days'], 2).' days';
                        }
                      }

                      $approvedByName = '';
                      if($hasApprovedBy){
                        $approvedByName = trim(($r['app_fname'] ?? '').' '.($r['app_lname'] ?? ''));
                      }
                    ?>
                    <tr>
                      <td><?php echo h($r['requested_at'] ?? ''); ?></td>
                      <td><?php echo h($r['purpose'] ?? ''); ?></td>
                      <td><?php echo h($r['remarks'] ?? ''); ?></td>
                      <td><span class="<?php echo $badge; ?>"><?php echo h($status); ?></span></td>
                      <?php if($hasApprovedBy): ?>
                        <td><?php echo h($approvedByName ?: '-'); ?></td>
                      <?php endif; ?>
                      <td><?php echo h($r['approved_at'] ?? '-'); ?></td>
                      <?php if($hasTurnaroundHours || $hasTurnaroundDays): ?>
                        <td><?php echo h($turnaroundText); ?></td>
                      <?php endif; ?>
                      <td>
                        <?php if($status === 'APPROVED' && !empty($r['file_path'])): ?>
                          <span class="text-success">Ready for pickup at HR Office</span>
                        <?php else: ?>
                          <span class="text-muted">-</span>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <?php endif; ?>

      </section>
    </div>
  </div>

  <?php include 'includes/footer.php'; ?>
</div>

<!-- APPLY MODAL -->
<div class="modal fade" id="addModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">

      <form method="POST" action="employee_coe_save.php">

        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
          <h4 class="modal-title"><b>Request Certificate of Employment</b></h4>
        </div>

        <div class="modal-body">

          <div class="form-group">
            <label for="purpose">Purpose <span class="text-danger">*</span></label>
            <input type="text" name="purpose" id="purpose" class="form-control" required>
          </div>

          <div class="form-group">
            <label for="remarks">Remarks</label>
            <textarea name="remarks" id="remarks" class="form-control" rows="3" placeholder="Optional"></textarea>
          </div>

          <div class="alert alert-warning" style="margin-top:10px; margin-bottom:0;">
            <b>Note:</b> This request will be processed within
            <b><?php echo (int)$turnaround_days_default; ?> working days</b>.
          </div>

        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Cancel</button>
          <button type="submit" name="submit" class="btn btn-primary">Submit Request</button>
        </div>

      </form>

    </div>
  </div>
</div>

<?php include 'includes/scripts.php'; ?>

<script>
$(function(){
  if ($.fn.DataTable) {
    $('#coeTable').DataTable({
      order: [[0, 'desc']]
    });
  }
});
</script>

</body>
</html>