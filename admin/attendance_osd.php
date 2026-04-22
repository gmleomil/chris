<?php
include 'includes/session.php';
include 'includes/header.php';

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

$status = isset($_GET['status']) ? trim($_GET['status']) : 'APPROVED';
$allowed = ['PENDING','APPROVED','REJECTED','ALL'];
if(!in_array($status, $allowed, true)) $status = 'APPROVED';

// detect optional columns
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

// list
$rows = [];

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
         CONCAT(
           COALESCE(e.emp_last_name,''), ', ',
           COALESCE(e.emp_first_name,''),
           IF(COALESCE(e.emp_middle_name,'') <> '', CONCAT(' ', LEFT(e.emp_middle_name,1), '.'), '')
         ) AS emp_name,
         en.ua_first_name AS enc_fname, en.ua_last_name AS enc_lname,
         ap.ua_first_name AS app_fname, ap.ua_last_name AS app_lname
";

if($hasRequestedByEmpId){
  $sql .= ",
         CONCAT(
           COALESCE(re.emp_last_name,''), ', ',
           COALESCE(re.emp_first_name,''),
           IF(COALESCE(re.emp_middle_name,'') <> '', CONCAT(' ', LEFT(re.emp_middle_name,1), '.'), '')
         ) AS requester_name
  ";
}

$sql .= "
  FROM tbl_attendance_osd o
  LEFT JOIN tbl_employee e ON e.emp_code = o.emp_code
  LEFT JOIN tbl_user_account en ON en.ua_id = o.encoded_by
  LEFT JOIN tbl_user_account ap ON ap.ua_id = o.approved_by
";

if($hasRequestedByEmpId){
  $sql .= " LEFT JOIN tbl_employee re ON re.emp_id = o.requested_by_emp_id ";
}

if($status !== 'ALL'){
  $sql .= " WHERE o.status = ? ";
}

$sql .= " ORDER BY
            CASE
              WHEN o.status = 'PENDING' THEN 0
              WHEN o.status = 'APPROVED' THEN 1
              WHEN o.status = 'REJECTED' THEN 2
              ELSE 3
            END,
            o.created_at DESC
          LIMIT 500 ";

$stmt = $conn->prepare($sql);
if(!$stmt){
  die("Prepare failed: " . $conn->error);
}

if($status !== 'ALL'){
  $stmt->bind_param("s", $status);
}

$stmt->execute();
$res = $stmt->get_result();
while($r = $res->fetch_assoc()){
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
      <h1>Attendance <small>Out-of-School Duty (OSD)</small></h1>
    </section>

    <section class="content">
      <?php echo $alertHtml; ?>

      <div class="box box-primary">
        <div class="box-header with-border">
          <h3 class="box-title">OSD Records</h3>
          <div class="box-tools pull-right">
            <a class="btn btn-default btn-sm" href="attendance_osd.php?status=APPROVED">Approved</a>
            <a class="btn btn-default btn-sm" href="attendance_osd.php?status=PENDING">Pending</a>
            <a class="btn btn-default btn-sm" href="attendance_osd.php?status=REJECTED">Rejected</a>
            <a class="btn btn-default btn-sm" href="attendance_osd.php?status=ALL">All</a>
            <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#addOSD">
              <i class="fa fa-plus"></i> Add OSD
            </button>
          </div>
        </div>

        <div class="box-body table-responsive">
          <table id="osdTable" class="table table-bordered table-striped">
            <thead>
              <tr>
                <th>Filed</th>
                <th>Status</th>
                <th>Emp Code</th>
                <th>Employee</th>
                <?php if($hasRequestedByEmpId): ?>
                  <th>Requested By</th>
                <?php endif; ?>
                <th>Date From</th>
                <th>Date To</th>
                <th>Type</th>
                <th>Location</th>
                <th>Remarks</th>
                <?php if($hasEmployeeRemarks): ?>
                  <th>Employee Note</th>
                <?php endif; ?>
                <th>Encoded By</th>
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
                $st = $r['status'];
                $cls = ($st === 'PENDING') ? 'label label-warning' : (($st === 'APPROVED') ? 'label label-success' : 'label label-danger');
                $encodedBy = trim(($r['enc_fname'] ?? '').' '.($r['enc_lname'] ?? ''));
                $approvedBy = trim(($r['app_fname'] ?? '').' '.($r['app_lname'] ?? ''));
                $requesterName = $hasRequestedByEmpId ? trim((string)($r['requester_name'] ?? '')) : '';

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
                <td><?php echo h($r['emp_code']); ?></td>
                <td><?php echo h($r['emp_name'] ?? ''); ?></td>
                <?php if($hasRequestedByEmpId): ?>
                  <td><?php echo h($requesterName ?: '-'); ?></td>
                <?php endif; ?>
                <td><?php echo h($r['date_from']); ?></td>
                <td><?php echo h($r['date_to']); ?></td>
                <td><?php echo h($r['osd_type']); ?></td>
                <td><?php echo h($r['location']); ?></td>
                <td style="max-width:220px;"><?php echo h($r['remarks']); ?></td>
                <?php if($hasEmployeeRemarks): ?>
                  <td style="max-width:220px;"><?php echo h($r['employee_remarks'] ?? ''); ?></td>
                <?php endif; ?>
                <td><?php echo h($encodedBy ?: '-'); ?></td>
                <td><?php echo h($approvedBy ?: '-'); ?></td>
                <td><?php echo h($r['approved_at'] ?: '-'); ?></td>
                <?php if($hasTurnaroundHours || $hasTurnaroundDays): ?>
                  <td><?php echo h($turnaroundText); ?></td>
                <?php endif; ?>
                <td>
                  <?php if($st === 'PENDING'): ?>
                    <form action="attendance_osd_action.php" method="POST" style="display:inline;">
                      <input type="hidden" name="osd_id" value="<?php echo (int)$r['osd_id']; ?>">
                      <input type="hidden" name="action" value="approve">
                      <button type="submit" class="btn btn-success btn-xs" onclick="return confirm('Approve this OSD request?');">
                        <i class="fa fa-check"></i> Approve
                      </button>
                    </form>

                    <button type="button" class="btn btn-warning btn-xs edit" data-id="<?php echo (int)$r['osd_id']; ?>">
                      <i class="fa fa-edit"></i> Edit
                    </button>

                    <form action="attendance_osd_action.php" method="POST" style="display:inline;">
                      <input type="hidden" name="osd_id" value="<?php echo (int)$r['osd_id']; ?>">
                      <input type="hidden" name="action" value="reject">
                      <button type="submit" class="btn btn-danger btn-xs" onclick="return confirm('Reject this OSD request?');">
                        <i class="fa fa-times"></i> Reject
                      </button>
                    </form>
                  <?php else: ?>
                    <button type="button" class="btn btn-warning btn-xs edit" data-id="<?php echo (int)$r['osd_id']; ?>">
                      <i class="fa fa-edit"></i> Edit
                    </button>
                    <button type="button" class="btn btn-danger btn-xs delete" data-id="<?php echo (int)$r['osd_id']; ?>">
                      <i class="fa fa-trash"></i> Delete
                    </button>
                  <?php endif; ?>
                </td>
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

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<?php include 'attendance_osd_modal.php'; ?>

<script>
$(function(){
  if ($.fn.DataTable) {
    $('#osdTable').DataTable({
      "order": [[0, "desc"]]
    });
  }

  function initSelect2InModal(modalSelector){
    var $modal = $(modalSelector);
    $modal.find('.select2').each(function(){
      if ($(this).hasClass('select2-hidden-accessible')) {
        $(this).select2('destroy');
      }
      $(this).select2({
        dropdownParent: $modal,
        width: '100%',
        placeholder: 'Search employee...'
      });
    });
  }

  $('#addOSD').on('shown.bs.modal', function () {
    initSelect2InModal('#addOSD');
  });

  $(document).on('click', '.edit', function(e){
    e.preventDefault();
    var id = $(this).data('id');

    $.post('attendance_osd_row.php', {id:id}, function(html){
      $('#editOSDBody').html(html);
      $('#editOSD').modal('show');

      setTimeout(function(){
        initSelect2InModal('#editOSD');
      }, 100);
    });
  });

  $(document).on('click', '.delete', function(e){
    e.preventDefault();
    var id = $(this).data('id');

    $.post('attendance_osd_row.php', {id:id, mode:'delete'}, function(html){
      $('#deleteOSDBody').html(html);
      $('#deleteOSD').modal('show');
    });
  });
});
</script>
</body>
</html>