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

$hasTurnaroundHours = hasColumn($conn, 'tbl_leave_request', 'turnaround_hours');
$hasTurnaroundDays  = hasColumn($conn, 'tbl_leave_request', 'turnaround_days');

$alertHtml = '';
if(isset($_SESSION['error'])){
  $alertHtml .= "<div class='alert alert-danger'>".h($_SESSION['error'])."</div>";
  unset($_SESSION['error']);
}
if(isset($_SESSION['success'])){
  $alertHtml .= "<div class='alert alert-success'>".h($_SESSION['success'])."</div>";
  unset($_SESSION['success']);
}

$status = $_GET['status'] ?? 'PENDING';
$allowed = ['PENDING','APPROVED','REJECTED','CANCELLED','ALL'];
if(!in_array($status, $allowed, true)) $status = 'PENDING';

/*
 |------------------------------------------------------------
 | Changed from emp_code filter to employee name filter
 |------------------------------------------------------------
 */
$emp_name_filter = trim($_GET['emp_name'] ?? '');

$rows = [];

$selectTurnaround = "";
if($hasTurnaroundHours){
  $selectTurnaround .= ", r.turnaround_hours";
}
if($hasTurnaroundDays){
  $selectTurnaround .= ", r.turnaround_days";
}

$sql = "
  SELECT
    r.leave_id,
    r.emp_code,
    r.date_from,
    r.date_to,
    r.total_days,
    r.status,
    r.created_at,
    r.leave_without_pay,
    r.approved_by,
    r.approved_at
    {$selectTurnaround},
    t.leave_code,
    t.leave_name,
    CONCAT(
      e.emp_last_name, ', ',
      e.emp_first_name,
      IF(TRIM(COALESCE(e.emp_middle_name,'')) <> '', CONCAT(' ', LEFT(e.emp_middle_name,1), '.'), '')
    ) AS emp_name,
    e.emp_first_name,
    e.emp_middle_name,
    e.emp_last_name,
    e.emp_status,
    e.is_active,
    ua.ua_first_name AS app_fname,
    ua.ua_last_name AS app_lname
  FROM tbl_leave_request r
  JOIN tbl_leave_types t ON t.leave_type_id = r.leave_type_id
  JOIN tbl_employee e ON e.emp_code = r.emp_code
  LEFT JOIN tbl_user_account ua ON ua.ua_id = r.approved_by
  WHERE e.is_active = 'Active'
    AND e.emp_status IN ('FULL TIME','FULL TIME PROBATIONARY')
";

if($status !== 'ALL'){
  $sql .= " AND r.status = '".$conn->real_escape_string($status)."' ";
}

if($emp_name_filter !== ''){
  $safe = $conn->real_escape_string($emp_name_filter);
  $sql .= " AND (
      e.emp_code LIKE '%{$safe}%'
      OR e.emp_first_name LIKE '%{$safe}%'
      OR e.emp_middle_name LIKE '%{$safe}%'
      OR e.emp_last_name LIKE '%{$safe}%'
      OR CONCAT(e.emp_first_name, ' ', e.emp_last_name) LIKE '%{$safe}%'
      OR CONCAT(e.emp_first_name, ' ', e.emp_middle_name, ' ', e.emp_last_name) LIKE '%{$safe}%'
      OR CONCAT(e.emp_last_name, ', ', e.emp_first_name) LIKE '%{$safe}%'
      OR CONCAT(e.emp_last_name, ', ', e.emp_first_name, ' ', e.emp_middle_name) LIKE '%{$safe}%'
  ) ";
}

$sql .= " ORDER BY r.created_at DESC LIMIT 500";

$res = $conn->query($sql);
if($res){
  while($r = $res->fetch_assoc()){
    $rows[] = $r;
  }
}
?>

<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">
  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header">
      <h1>Leave <small>Requests</small></h1>
    </section>

    <section class="content">
      <?php echo $alertHtml; ?>

      <div class="box box-primary">
        <div class="box-header with-border">
          <h3 class="box-title">Leave Requests</h3>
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
              <a class="btn btn-default" href="leave_requests_admin.php?status=<?php echo h($status); ?>" style="margin-left:6px;">
                <i class="fa fa-times"></i> Clear Filter
              </a>
            <?php endif; ?>
          </form>

          <div class="table-responsive">
            <table class="table table-bordered table-striped" id="reqTable">
              <thead>
                <tr>
                  <th>Date Filed</th>
                  <th>Emp Code</th>
                  <th>Employee</th>
                  <th>Type</th>
                  <th>WOP</th>
                  <th>Date From</th>
                  <th>Date To</th>
                  <th>Days</th>
                  <th>Status</th>
                  <th>Approved By</th>
                  <th>Approved At</th>
                  <?php if($hasTurnaroundHours || $hasTurnaroundDays): ?>
                    <th>Turnaround</th>
                  <?php endif; ?>
                  <th width="220">Action</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach($rows as $r): ?>
                  <?php
                    $isWOP = ((int)($r['leave_without_pay'] ?? 0) === 1);
                    $approvedByName = trim(($r['app_fname'] ?? '').' '.($r['app_lname'] ?? ''));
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
                    <td><?php echo h($r['emp_code']); ?></td>
                    <td><?php echo h($r['emp_name']); ?></td>

                    <td>
                      <?php echo h($r['leave_code'].' - '.$r['leave_name']); ?>
                      <?php if($isWOP): ?>
                        <span class="label label-danger" style="margin-left:6px;">WOP</span>
                      <?php endif; ?>
                    </td>

                    <td class="text-center">
                      <?php if($isWOP): ?>
                        <span class="label label-danger">YES</span>
                      <?php else: ?>
                        <span class="label label-default">NO</span>
                      <?php endif; ?>
                    </td>

                    <td><?php echo h($r['date_from']); ?></td>
                    <td><?php echo h($r['date_to']); ?></td>
                    <td><?php echo h($r['total_days']); ?></td>
                    <td><?php echo h($r['status']); ?></td>
                    <td><?php echo h($approvedByName ?: '-'); ?></td>
                    <td><?php echo h($r['approved_at'] ?: '-'); ?></td>
                    <?php if($hasTurnaroundHours || $hasTurnaroundDays): ?>
                      <td><?php echo h($turnaroundText); ?></td>
                    <?php endif; ?>

                    <td>
                      <button class="btn btn-info btn-xs viewBtn" data-id="<?php echo (int)$r['leave_id']; ?>">
                        <i class="fa fa-eye"></i> View
                      </button>

                      <?php if($r['status'] === 'PENDING'): ?>
                        <a class="btn btn-success btn-xs" href="leave_request_approve.php?id=<?php echo (int)$r['leave_id']; ?>">
                          <i class="fa fa-check"></i> Approve
                        </a>
                        <button class="btn btn-danger btn-xs rejectBtn" data-id="<?php echo (int)$r['leave_id']; ?>">
                          <i class="fa fa-times"></i> Reject
                        </button>
                      <?php else: ?>
                        <span class="text-muted">—</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>

                <?php if(empty($rows)): ?>
                  <tr>
                    <td colspan="<?php echo ($hasTurnaroundHours || $hasTurnaroundDays) ? 13 : 12; ?>" class="text-center text-muted">No records.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>

        </div>
      </div>

    </section>
  </div>

  <?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>

<!-- VIEW MODAL -->
<div class="modal fade" id="viewModal">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">&times;</button>
        <h4 class="modal-title"><b>Leave Application Details</b></h4>
      </div>
      <div class="modal-body">

        <div class="row">
          <div class="col-sm-6">
            <p><b>Employee:</b> <span id="v_emp_name"></span> (<span id="v_emp_code"></span>)</p>
            <p><b>Status:</b> <span id="v_status"></span></p>
            <p><b>Date Filed:</b> <span id="v_created_at"></span></p>
          </div>
          <div class="col-sm-6">
            <p><b>Leave Type:</b> <span id="v_leave_type"></span></p>
            <p><b>Without Pay:</b> <span id="v_wop"></span></p>
            <p><b>Early Departure:</b> <span id="v_early"></span></p>
          </div>
        </div>

        <hr>

        <h4 style="margin-top:0;">Period of Leave</h4>
        <div class="row">
          <div class="col-sm-4"><b>From:</b> <span id="v_from"></span></div>
          <div class="col-sm-4"><b>To:</b> <span id="v_to"></span></div>
          <div class="col-sm-4"><b>Total:</b> <span id="v_total"></span></div>
        </div>

        <hr>

        <h4 style="margin-top:0;">Reason for Leave</h4>
        <div class="well well-sm" id="v_reason" style="margin-bottom:8px;"></div>
        <p><b>Other leave specify:</b> <span id="v_other"></span></p>

        <hr>

        <h4 style="margin-top:0;">Arrangements</h4>
        <ul>
          <li>List of classes to be covered notified to: <b><span id="v_arr1"></span></b></li>
          <li>Class works left for students: <b><span id="v_arr2"></span></b></li>
          <li>Location of classwork: <b><span id="v_arr3"></span></b></li>
        </ul>

        <hr>

        <h4 style="margin-top:0;">Supervisor</h4>
        <p><b>Supervisor Name:</b> <span id="v_supervisor"></span></p>

        <hr>

        <h4 style="margin-top:0;">HRDO Action</h4>
        <p><b>Approved By:</b> <span id="v_approved_by"></span></p>
        <p><b>Approved At:</b> <span id="v_approved_at"></span></p>
        <?php if($hasTurnaroundHours || $hasTurnaroundDays): ?>
          <p><b>Turnaround:</b> <span id="v_turnaround"></span></p>
        <?php endif; ?>
        <p><b>Rejection Reason:</b> <span id="v_rej_reason"></span></p>

      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<!-- REJECT MODAL -->
<div class="modal fade" id="rejectModal">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post" action="leave_request_reject.php">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal">&times;</button>
          <h4 class="modal-title"><b>Reject Leave Request</b></h4>
        </div>
        <div class="modal-body">
          <input type="hidden" name="leave_id" id="reject_leave_id">
          <div class="form-group">
            <label>Reason (required)</label>
            <textarea class="form-control" name="rejection_reason" required rows="4"></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close</button>
          <button type="submit" class="btn btn-danger"><i class="fa fa-times"></i> Reject</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function yesno(v){
  return (parseInt(v, 10) === 1) ? 'YES' : 'NO';
}
function showNA(v){
  return (v === null || v === '' || typeof v === 'undefined') ? '—' : v;
}

$(function(){
  if($.fn.DataTable){
    $('#reqTable').DataTable({
      pageLength: 25
    });
  }

  $('.rejectBtn').click(function(){
    $('#reject_leave_id').val($(this).data('id'));
    $('#rejectModal').modal('show');
  });

  $('.viewBtn').click(function(){
    var id = $(this).data('id');

    $.post('leave_request_row.php', {id:id}, function(resp){
      if(!resp || !resp.status){
        alert((resp && resp.message) ? resp.message : 'Failed to load details');
        return;
      }

      var d = resp.data;

      $('#v_emp_name').text(showNA(d.emp_name));
      $('#v_emp_code').text(showNA(d.emp_code));
      $('#v_status').text(showNA(d.status));
      $('#v_created_at').text(showNA(d.created_at));

      $('#v_leave_type').text(showNA(d.leave_code) + ' - ' + showNA(d.leave_name));
      $('#v_wop').text(yesno(d.leave_without_pay));
      $('#v_early').text(yesno(d.early_departure));

      var fromTxt = showNA(d.date_from) + (d.time_from ? (' ' + d.time_from) : '');
      var toTxt   = showNA(d.date_to) + (d.time_to ? (' ' + d.time_to) : '');
      $('#v_from').text(fromTxt);
      $('#v_to').text(toTxt);
      $('#v_total').text(showNA(d.total_days));

      $('#v_reason').text(showNA(d.reason));
      $('#v_other').text(showNA(d.other_leave_specify));

      $('#v_arr1').text(yesno(d.arrange_classes_notified));
      $('#v_arr2').text(yesno(d.arrange_classworks_left));
      $('#v_arr3').text(showNA(d.arrange_location_of_classwork));

      $('#v_supervisor').text(showNA(d.supervisor_name));

      $('#v_approved_by').text(showNA(d.approved_by_name));
      $('#v_approved_at').text(showNA(d.approved_at));
      <?php if($hasTurnaroundHours || $hasTurnaroundDays): ?>
      $('#v_turnaround').text(showNA(d.turnaround_text));
      <?php endif; ?>
      $('#v_rej_reason').text(showNA(d.rejection_reason));

      $('#viewModal').modal('show');
    }, 'json');
  });
});
</script>

</body>
</html>