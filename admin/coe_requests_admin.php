<?php
include 'includes/session.php';
include 'includes/header.php';

date_default_timezone_set('Asia/Manila');

function h($v){
  return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function hasColumn($conn, $table, $column){
  $t = str_replace('`','``',$table);
  $c = $conn->real_escape_string($column);
  $q = $conn->query("SHOW COLUMNS FROM `{$t}` LIKE '{$c}'");
  return ($q && $q->num_rows > 0);
}

$alertHtml = '';
if(isset($_SESSION['error'])){
  $alertHtml .= "<div class='alert alert-danger'>".h($_SESSION['error'])."</div>";
  unset($_SESSION['error']);
}
if(isset($_SESSION['success'])){
  $alertHtml .= "<div class='alert alert-success'>".h($_SESSION['success'])."</div>";
  unset($_SESSION['success']);
}

$checkTbl = $conn->query("SHOW TABLES LIKE 'tbl_coe_requests'");
$hasTable = ($checkTbl && $checkTbl->num_rows > 0);

$hasRequestedAt = false;
$hasApprovedBy = false;
$hasApprovedAt = false;
$hasTurnaroundHours = false;
$hasTurnaroundDays = false;

if($hasTable){
  $hasRequestedAt = hasColumn($conn, 'tbl_coe_requests', 'requested_at');
  $hasApprovedBy = hasColumn($conn, 'tbl_coe_requests', 'approved_by');
  $hasApprovedAt = hasColumn($conn, 'tbl_coe_requests', 'approved_at');
  $hasTurnaroundHours = hasColumn($conn, 'tbl_coe_requests', 'turnaround_hours');
  $hasTurnaroundDays = hasColumn($conn, 'tbl_coe_requests', 'turnaround_days');
}

$status = $_GET['status'] ?? 'PENDING';
$allowed = ['PENDING','APPROVED','REJECTED','ALL'];
if(!in_array($status, $allowed, true)) $status = 'PENDING';

$emp_name_filter = trim($_GET['emp_name'] ?? '');

$rows = [];

if($hasTable){
  $selectExtra = '';

  if($hasRequestedAt){
    $selectExtra .= ", r.requested_at";
  } else {
    $selectExtra .= ", r.created_at";
  }

  if($hasApprovedBy){
    $selectExtra .= ", r.approved_by, ua.ua_first_name AS app_fname, ua.ua_last_name AS app_lname";
  }
  if($hasApprovedAt){
    $selectExtra .= ", r.approved_at";
  }
  if($hasTurnaroundHours){
    $selectExtra .= ", r.turnaround_hours";
  }
  if($hasTurnaroundDays){
    $selectExtra .= ", r.turnaround_days";
  }

  $sql = "
    SELECT
      r.coe_id,
      r.emp_code,
      r.purpose,
      r.remarks,
      r.status
      {$selectExtra},
      CONCAT(
        COALESCE(e.emp_last_name,''), ', ',
        COALESCE(e.emp_first_name,''),
        IF(TRIM(COALESCE(e.emp_middle_name,'')) <> '', CONCAT(' ', LEFT(e.emp_middle_name,1), '.'), '')
      ) AS emp_name,
      e.email,
      e.is_active
    FROM tbl_coe_requests r
    LEFT JOIN tbl_employee e ON e.emp_code = r.emp_code
  ";

  if($hasApprovedBy){
    $sql .= " LEFT JOIN tbl_user_account ua ON ua.ua_id = r.approved_by ";
  }

  $sql .= " WHERE 1=1 ";

  if($status !== 'ALL'){
    $sql .= " AND r.status = '".$conn->real_escape_string($status)."' ";
  }

  if($emp_name_filter !== ''){
    $safe = $conn->real_escape_string($emp_name_filter);
    $sql .= " AND (
      r.emp_code LIKE '%{$safe}%'
      OR e.emp_first_name LIKE '%{$safe}%'
      OR e.emp_middle_name LIKE '%{$safe}%'
      OR e.emp_last_name LIKE '%{$safe}%'
      OR CONCAT(e.emp_first_name, ' ', e.emp_last_name) LIKE '%{$safe}%'
      OR CONCAT(e.emp_last_name, ', ', e.emp_first_name) LIKE '%{$safe}%'
    ) ";
  }

  $requestedField = $hasRequestedAt ? 'r.requested_at' : 'r.created_at';
  $sql .= " ORDER BY {$requestedField} DESC, r.coe_id DESC LIMIT 500 ";

  $res = $conn->query($sql);
  if($res){
    while($r = $res->fetch_assoc()){
      $rows[] = $r;
    }
  }
}
?>

<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">
  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header">
      <h1>Certificate of Employment <small>Requests</small></h1>
    </section>

    <section class="content">
      <?php echo $alertHtml; ?>

      <?php if(!$hasTable): ?>
        <div class="alert alert-warning">
          COE request table is not yet created.
        </div>
      <?php else: ?>

      <div class="box box-primary">
        <div class="box-header with-border">
          <h3 class="box-title">COE Requests</h3>
        </div>

        <div class="box-body">
          <form class="form-inline" method="get" style="margin-bottom:10px;">
            <label>Status</label>
            <select class="form-control" name="status">
              <?php foreach($allowed as $s): ?>
                <option value="<?php echo h($s); ?>" <?php echo ($status === $s ? 'selected' : ''); ?>>
                  <?php echo h($s); ?>
                </option>
              <?php endforeach; ?>
            </select>

            <label style="margin-left:10px;">Employee Name</label>
            <input
              type="text"
              class="form-control"
              name="emp_name"
              value="<?php echo h($emp_name_filter); ?>"
              placeholder="e.g. Juan or Dela Cruz"
            >

            <button class="btn btn-default" type="submit" style="margin-left:10px;">
              <i class="fa fa-search"></i> Load
            </button>

            <?php if($emp_name_filter !== ''): ?>
              <a class="btn btn-default" href="coe_requests_admin.php?status=<?php echo h($status); ?>" style="margin-left:6px;">
                <i class="fa fa-times"></i> Clear Filter
              </a>
            <?php endif; ?>
          </form>

          <div class="table-responsive">
            <table class="table table-bordered table-striped" id="coeTable">
              <thead>
                <tr>
                  <th>Date Requested</th>
                  <th>Emp Code</th>
                  <th>Employee</th>
                  <th>Purpose</th>
                  <th>Status</th>
                  <th>Approved By</th>
                  <th>Approved At</th>
                  <?php if($hasTurnaroundHours || $hasTurnaroundDays): ?>
                    <th>Turnaround</th>
                  <?php endif; ?>
                  <th>Release Note</th>
                  <th width="260">Action</th>
                </tr>
              </thead>
              <tbody>
                <?php if(empty($rows)): ?>
                  <tr>
                    <td colspan="<?php echo ($hasTurnaroundHours || $hasTurnaroundDays) ? 10 : 9; ?>" class="text-center text-muted">
                      No records.
                    </td>
                  </tr>
                <?php else: ?>
                  <?php foreach($rows as $r): ?>
                    <?php
                      $requestedAt = $hasRequestedAt ? ($r['requested_at'] ?? '') : ($r['created_at'] ?? '');
                      $approvedByName = $hasApprovedBy ? trim(($r['app_fname'] ?? '').' '.($r['app_lname'] ?? '')) : '';
                      $approvedAt = $hasApprovedAt ? ($r['approved_at'] ?? '') : '';

                      $turnaroundText = '-';
                      if($hasTurnaroundHours && isset($r['turnaround_hours']) && $r['turnaround_hours'] !== null && $r['turnaround_hours'] !== ''){
                        $turnaroundText = number_format((float)$r['turnaround_hours'], 2).' hrs';
                        if($hasTurnaroundDays && isset($r['turnaround_days']) && $r['turnaround_days'] !== null && $r['turnaround_days'] !== ''){
                          $turnaroundText .= ' / '.number_format((float)$r['turnaround_days'], 2).' days';
                        }
                      }

                      $st = strtoupper((string)($r['status'] ?? 'PENDING'));
                      if($st === 'APPROVED'){
                        $badge = 'label label-success';
                      } elseif($st === 'REJECTED'){
                        $badge = 'label label-danger';
                      } else {
                        $badge = 'label label-warning';
                      }

                      $releaseNote = ($st === 'APPROVED')
                        ? 'Ready for pickup at HR Office'
                        : '—';
                    ?>
                    <tr>
                      <td><?php echo h($requestedAt); ?></td>
                      <td><?php echo h($r['emp_code']); ?></td>
                      <td><?php echo h($r['emp_name'] ?? ''); ?></td>
                      <td><?php echo h($r['purpose'] ?? ''); ?></td>
                      <td><span class="<?php echo $badge; ?>"><?php echo h($st); ?></span></td>
                      <td><?php echo h($approvedByName ?: '-'); ?></td>
                      <td><?php echo h($approvedAt ?: '-'); ?></td>
                      <?php if($hasTurnaroundHours || $hasTurnaroundDays): ?>
                        <td><?php echo h($turnaroundText); ?></td>
                      <?php endif; ?>
                      <td><?php echo h($releaseNote); ?></td>
                      <td>
                        <button class="btn btn-info btn-xs viewBtn"
                                data-id="<?php echo (int)$r['coe_id']; ?>"
                                data-empcode="<?php echo h($r['emp_code']); ?>"
                                data-empname="<?php echo h($r['emp_name'] ?? ''); ?>"
                                data-purpose="<?php echo h($r['purpose'] ?? ''); ?>"
                                data-remarks="<?php echo h($r['remarks'] ?? ''); ?>"
                                data-status="<?php echo h($st); ?>"
                                data-requested="<?php echo h($requestedAt); ?>"
                                data-approvedby="<?php echo h($approvedByName ?: '-'); ?>"
                                data-approvedat="<?php echo h($approvedAt ?: '-'); ?>"
                                data-turnaround="<?php echo h($turnaroundText); ?>"
                                data-release="<?php echo h($releaseNote); ?>">
                          <i class="fa fa-eye"></i> View
                        </button>

                        <?php if($st === 'PENDING'): ?>
                          <form method="post" action="coe_request_approve.php" style="display:inline;">
                            <input type="hidden" name="coe_id" value="<?php echo (int)$r['coe_id']; ?>">
                            <button type="submit" class="btn btn-success btn-xs" onclick="return confirm('Approve this COE request?');">
                              <i class="fa fa-check"></i> Approve
                            </button>
                          </form>

                          <form method="post" action="coe_request_reject.php" style="display:inline;">
                            <input type="hidden" name="coe_id" value="<?php echo (int)$r['coe_id']; ?>">
                            <button type="submit" class="btn btn-danger btn-xs" onclick="return confirm('Reject this COE request?');">
                              <i class="fa fa-times"></i> Reject
                            </button>
                          </form>
                        <?php else: ?>
                          <span class="text-muted">—</span>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>

        </div>
      </div>

      <?php endif; ?>

    </section>
  </div>

  <?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>

<div class="modal fade" id="viewModal">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">&times;</button>
        <h4 class="modal-title"><b>COE Request Details</b></h4>
      </div>
      <div class="modal-body">
        <p><b>Employee:</b> <span id="v_emp_name"></span> (<span id="v_emp_code"></span>)</p>
        <p><b>Purpose:</b> <span id="v_purpose"></span></p>
        <p><b>Remarks:</b> <span id="v_remarks"></span></p>
        <p><b>Status:</b> <span id="v_status"></span></p>
        <p><b>Date Requested:</b> <span id="v_requested"></span></p>
        <p><b>Approved By:</b> <span id="v_approved_by"></span></p>
        <p><b>Approved At:</b> <span id="v_approved_at"></span></p>
        <?php if($hasTurnaroundHours || $hasTurnaroundDays): ?>
          <p><b>Turnaround:</b> <span id="v_turnaround"></span></p>
        <?php endif; ?>
        <p><b>Release Note:</b> <span id="v_release"></span></p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<script>
function showNA(v){
  return (v === null || v === '' || typeof v === 'undefined') ? '—' : v;
}

$(function(){
  if($.fn.DataTable){
    $('#coeTable').DataTable({
      pageLength: 25,
      order: [[0, 'desc']]
    });
  }

  $('.viewBtn').click(function(){
    var empName = $(this).data('empname');
    var empCode = $(this).data('empcode');
    var purpose = $(this).data('purpose');
    var remarks = $(this).data('remarks');
    var status = $(this).data('status');
    var requested = $(this).data('requested');
    var approvedBy = $(this).data('approvedby');
    var approvedAt = $(this).data('approvedat');
    var turnaround = $(this).data('turnaround');
    var release = $(this).data('release');

    $('#v_emp_name').text(showNA(empName));
    $('#v_emp_code').text(showNA(empCode));
    $('#v_purpose').text(showNA(purpose));
    $('#v_remarks').text(showNA(remarks));
    $('#v_status').text(showNA(status));
    $('#v_requested').text(showNA(requested));
    $('#v_approved_by').text(showNA(approvedBy));
    $('#v_approved_at').text(showNA(approvedAt));
    <?php if($hasTurnaroundHours || $hasTurnaroundDays): ?>
    $('#v_turnaround').text(showNA(turnaround));
    <?php endif; ?>
    $('#v_release').text(showNA(release));

    $('#viewModal').modal('show');
  });
});
</script>

</body>
</html>