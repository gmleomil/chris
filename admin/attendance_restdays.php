<?php
include 'includes/session.php';
include 'includes/header.php';

date_default_timezone_set('Asia/Manila');

if (!function_exists('h')) {
  function h($v){
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
  }
}

function dowLabel($n){
  $map = [1=>'Mon',2=>'Tue',3=>'Wed',4=>'Thu',5=>'Fri',6=>'Sat',7=>'Sun'];
  return $map[(int)$n] ?? (string)$n;
}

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

// list additional rest days
$rows = [];
$sql = "
  SELECT r.*,
         CONCAT(
           COALESCE(e.emp_last_name,''), ', ',
           COALESCE(e.emp_first_name,''),
           IF(COALESCE(e.emp_middle_name,'') <> '', CONCAT(' ', LEFT(e.emp_middle_name,1), '.'), '')
         ) AS emp_name
  FROM tbl_attendance_restday r
  LEFT JOIN tbl_employee e ON e.emp_code = r.emp_code
  ORDER BY r.created_at DESC
  LIMIT 500
";
$res = $conn->query($sql);
if($res){
  while($r = $res->fetch_assoc()) $rows[] = $r;
}
?>

<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">
  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header">
      <h1>Attendance <small>Rest Day Schedule</small></h1>
    </section>

    <section class="content">
      <?php echo $alertHtml; ?>

      <div class="callout callout-info">
        <h4>Default Rest Day</h4>
        <p>All employees have <b>Sunday</b> as rest day by default. This page is only for adding <b>additional rest days</b> per employee (e.g., Saturday).</p>
      </div>

      <div class="box box-primary">
        <div class="box-header with-border">
          <h3 class="box-title">Additional Rest Days (Per Employee)</h3>
          <div class="box-tools pull-right">
            <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#addRest">
              <i class="fa fa-plus"></i> Add Rest Day
            </button>
          </div>
        </div>

        <div class="box-body table-responsive">
          <table id="restTable" class="table table-bordered table-striped">
            <thead>
              <tr>
                <th>Emp Code</th>
                <th>Employee</th>
                <th>Day</th>
                <th>Effective From</th>
                <th>Effective To</th>
                <th>Created</th>
                <th width="140">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach($rows as $r): ?>
              <tr>
                <td><?php echo h($r['emp_code']); ?></td>
                <td><?php echo h($r['emp_name'] ?? ''); ?></td>
                <td><?php echo h(dowLabel($r['dow'])); ?></td>
                <td><?php echo h($r['effective_from']); ?></td>
                <td><?php echo h($r['effective_to'] ?: ''); ?></td>
                <td><?php echo h($r['created_at']); ?></td>
                <td>
                  <button type="button" class="btn btn-warning btn-xs edit" data-id="<?php echo (int)$r['rest_id']; ?>">
                    <i class="fa fa-edit"></i> Edit
                  </button>
                  <button type="button" class="btn btn-danger btn-xs delete" data-id="<?php echo (int)$r['rest_id']; ?>">
                    <i class="fa fa-trash"></i> Delete
                  </button>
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

<!-- Select2 CSS/JS -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<?php include 'attendance_restdays_modal.php'; ?>

<script>
$(function(){

  if ($.fn.DataTable) {
    $('#restTable').DataTable();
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

  // Add modal select2
  $('#addRest').on('shown.bs.modal', function () {
    initSelect2InModal('#addRest');
  });

  // Edit button
  $(document).on('click', '.edit', function(e){
    e.preventDefault();
    var id = $(this).data('id');

    $.post('attendance_restday_row.php', {id:id}, function(html){
      $('#editRestBody').html(html);
      $('#editRest').modal('show');

      setTimeout(function(){
        initSelect2InModal('#editRest');
      }, 100);
    });
  });

  // Delete button
  $(document).on('click', '.delete', function(e){
    e.preventDefault();
    var id = $(this).data('id');

    $.post('attendance_restday_row.php', {id:id, mode:'delete'}, function(html){
      $('#deleteRestBody').html(html);
      $('#deleteRest').modal('show');
    });
  });

});
</script>
</body>
</html>