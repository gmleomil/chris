<?php
include 'includes/session.php';
include 'includes/header.php';

date_default_timezone_set('Asia/Manila');

if (!function_exists('h')) {
  function h($v){
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
  }
}

$status = isset($_GET['status']) ? $_GET['status'] : 'PENDING';
$allowed = ['PENDING','APPROVED','REJECTED','ALL'];
if(!in_array($status, $allowed, true)) $status = 'PENDING';

// Inline alerts
$alertHtml = '';
if(isset($_SESSION['error'])){
  $alertHtml .= "<div class='alert alert-danger'>".h($_SESSION['error'])."</div>";
  unset($_SESSION['error']);
}
if(isset($_SESSION['success'])){
  $alertHtml .= "<div class='alert alert-success'>".h($_SESSION['success'])."</div>";
  unset($_SESSION['success']);
}

// Load employees for Add modal
$employees = [];
$sqlEmp = "
  SELECT emp_code,
         CONCAT(
           COALESCE(emp_last_name,''), ', ',
           COALESCE(emp_first_name,''),
           IF(COALESCE(emp_middle_name,'') <> '', CONCAT(' ', LEFT(emp_middle_name,1), '.'), '')
         ) AS emp_name
  FROM tbl_employee
  WHERE is_active = 'Active'
  ORDER BY emp_last_name ASC, emp_first_name ASC
";
$resEmp = $conn->query($sqlEmp);
if($resEmp){
  while($erow = $resEmp->fetch_assoc()){
    $employees[] = $erow;
  }
}

// Load list
$rows = [];
$sql = "
  SELECT c.*,
         CONCAT(
           COALESCE(e.emp_last_name,''), ', ',
           COALESCE(e.emp_first_name,''),
           IF(COALESCE(e.emp_middle_name,'') <> '', CONCAT(' ', LEFT(e.emp_middle_name,1), '.'), '')
         ) AS emp_name,
         rb.ua_first_name AS req_fname, rb.ua_last_name AS req_lname,
         ab.ua_first_name AS app_fname, ab.ua_last_name AS app_lname
  FROM tbl_attendance_correction c
  LEFT JOIN tbl_employee e ON e.emp_code = c.emp_code
  LEFT JOIN tbl_user_account rb ON rb.ua_id = c.requested_by
  LEFT JOIN tbl_user_account ab ON ab.ua_id = c.approved_by
";

if($status !== 'ALL'){
  $sql .= " WHERE c.status = ? ";
}

$sql .= " ORDER BY c.created_at DESC LIMIT 500 ";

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
      <h1>Attendance <small>Corrections</small></h1>
    </section>

    <section class="content">
      <?php echo $alertHtml; ?>

      <div class="box box-primary">
        <div class="box-header with-border">
          <h3 class="box-title">Correction Requests</h3>
          <div class="box-tools pull-right">
            <a class="btn btn-default btn-sm" href="attendance_corrections.php?status=PENDING">Pending</a>
            <a class="btn btn-default btn-sm" href="attendance_corrections.php?status=APPROVED">Approved</a>
            <a class="btn btn-default btn-sm" href="attendance_corrections.php?status=REJECTED">Rejected</a>
            <a class="btn btn-default btn-sm" href="attendance_corrections.php?status=ALL">All</a>
            <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#modalAddCorr">
              <i class="fa fa-plus"></i> Add Correction
            </button>
          </div>
        </div>

        <div class="box-body table-responsive">
          <table id="corrTable" class="table table-bordered table-striped">
            <thead>
              <tr>
                <th>Date Filed</th>
                <th>Status</th>
                <th>Emp Code</th>
                <th>Employee</th>
                <th>Att Date</th>
                <th>Req Time In</th>
                <th>Req Time Out</th>
                <th>Reason</th>
                <th>Requested By</th>
                <th>Approved By</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
            <?php foreach($rows as $r): ?>
              <tr>
                <td><?php echo h($r['created_at']); ?></td>
                <td>
                  <?php
                    $st = $r['status'];
                    $cls = ($st==='PENDING') ? 'label label-warning' : (($st==='APPROVED') ? 'label label-success' : 'label label-danger');
                    echo "<span class='{$cls}'>".h($st)."</span>";
                  ?>
                </td>
                <td><?php echo h($r['emp_code']); ?></td>
                <td><?php echo h($r['emp_name'] ?? ''); ?></td>
                <td><?php echo h($r['att_date']); ?></td>
                <td><?php echo h($r['requested_time_in']); ?></td>
                <td><?php echo h($r['requested_time_out']); ?></td>
                <td style="max-width:280px;"><?php echo h($r['reason']); ?></td>
                <td><?php echo h(trim(($r['req_fname'] ?? '').' '.($r['req_lname'] ?? ''))); ?></td>
                <td><?php echo h(trim(($r['app_fname'] ?? '').' '.($r['app_lname'] ?? ''))); ?></td>
                <td>
                  <button type="button" class="btn btn-info btn-xs btnView" data-id="<?php echo (int)$r['corr_id']; ?>">
                    <i class="fa fa-eye"></i> View
                  </button>
                  <?php if($r['status'] === 'PENDING'): ?>
                  <button type="button" class="btn btn-success btn-xs btnApprove" data-id="<?php echo (int)$r['corr_id']; ?>">
                    <i class="fa fa-check"></i> Approve
                  </button>
                  <button type="button" class="btn btn-danger btn-xs btnReject" data-id="<?php echo (int)$r['corr_id']; ?>">
                    <i class="fa fa-times"></i> Reject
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

<!-- Add Correction Modal -->
<div class="modal fade" id="modalAddCorr" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post" action="attendance_correction_action.php" autocomplete="off">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal">&times;</button>
          <h4 class="modal-title">Add Correction Request (HR/Admin)</h4>
        </div>
        <div class="modal-body">

          <input type="hidden" name="action" value="create">

          <div class="form-group">
            <label>Employee</label>
            <select name="emp_code" class="form-control select2" required style="width:100%;">
              <option value=""></option>
              <?php foreach($employees as $emp): ?>
                <option value="<?php echo h($emp['emp_code']); ?>">
                  <?php echo h($emp['emp_name']); ?> (<?php echo h($emp['emp_code']); ?>)
                </option>
              <?php endforeach; ?>
            </select>
            <small class="help-block">Only active employees are listed.</small>
          </div>

          <div class="form-group">
            <label>Attendance Date</label>
            <input type="date" name="att_date" class="form-control" required>
          </div>

          <div class="form-group">
            <label>Requested Time In (optional)</label>
            <input type="datetime-local" name="requested_time_in" class="form-control">
          </div>

          <div class="form-group">
            <label>Requested Time Out (optional)</label>
            <input type="datetime-local" name="requested_time_out" class="form-control">
          </div>

          <div class="form-group">
            <label>Reason</label>
            <textarea name="reason" class="form-control" rows="4" required></textarea>
          </div>

        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close</button>
          <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Submit</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- View/Approve/Reject Modal -->
<div class="modal fade" id="modalCorr" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post" action="attendance_correction_action.php" id="corrForm" autocomplete="off">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal">&times;</button>
          <h4 class="modal-title" id="corrTitle">Correction</h4>
        </div>
        <div class="modal-body" id="corrBody">
          <div class="text-center text-muted">Loading...</div>
        </div>
        <div class="modal-footer" id="corrFooter">
          <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include 'includes/scripts.php'; ?>

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(function(){
  if ($.fn.DataTable) {
    $('#corrTable').DataTable();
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

  $('#modalAddCorr').on('shown.bs.modal', function () {
    initSelect2InModal('#modalAddCorr');
  });

  function openModal(id, mode){
    $('#modalCorr').modal('show');
    $('#corrBody').html("<div class='text-center text-muted'>Loading...</div>");
    $('#corrFooter').html('<button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close</button>');

    $.post('attendance_correction_row.php', {id:id}, function(html){
      $('#corrBody').html(html);

      var btns = '<button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close</button>';
      if(mode === 'approve'){
        btns += '<button type="submit" name="action" value="approve" class="btn btn-success"><i class="fa fa-check"></i> Approve & Apply</button>';
      }else if(mode === 'reject'){
        btns += '<button type="submit" name="action" value="reject" class="btn btn-danger"><i class="fa fa-times"></i> Reject</button>';
      }
      $('#corrFooter').html(btns);
    });
  }

  $(document).on('click', '.btnView', function(){
    openModal($(this).data('id'), 'view');
  });

  $(document).on('click', '.btnApprove', function(){
    openModal($(this).data('id'), 'approve');
  });

  $(document).on('click', '.btnReject', function(){
    openModal($(this).data('id'), 'reject');
  });
});
</script>
</body>
</html>