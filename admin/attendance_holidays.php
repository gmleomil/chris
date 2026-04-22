<?php
include 'includes/session.php';
include 'includes/header.php';

date_default_timezone_set('Asia/Manila');
function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

// fetch holidays
$holidays = [];
$sql = "SELECT hol_id, hol_date, hol_name, hol_type, is_active, created_at
        FROM tbl_attendance_holiday
        ORDER BY hol_date DESC";
$res = $conn->query($sql);
if($res){
  while($r = $res->fetch_assoc()) $holidays[] = $r;
}

// inline alerts (no alert.php dependency)
$alertHtml = '';
if(isset($_SESSION['error'])){
  $alertHtml .= "<div class='alert alert-danger'>".h($_SESSION['error'])."</div>";
  unset($_SESSION['error']);
}
if(isset($_SESSION['success'])){
  $alertHtml .= "<div class='alert alert-success'>".h($_SESSION['success'])."</div>";
  unset($_SESSION['success']);
}
?>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header">
      <h1>Attendance <small>Holidays</small></h1>
    </section>

    <section class="content">
      <?php echo $alertHtml; ?>

      <div class="box box-primary">
        <div class="box-header with-border">
          <h3 class="box-title">Holiday List</h3>
          <div class="box-tools pull-right">
            <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#addHoliday">
              <i class="fa fa-plus"></i> Add Holiday
            </button>
          </div>
        </div>

        <div class="box-body table-responsive">
          <table id="holidayTable" class="table table-bordered table-striped">
            <thead>
              <tr>
                <th>Date</th>
                <th>Name</th>
                <th>Type</th>
                <th>Active</th>
                <th>Created</th>
                <th width="140">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach($holidays as $hrow): ?>
              <tr>
                <td><?php echo h($hrow['hol_date']); ?></td>
                <td><?php echo h($hrow['hol_name']); ?></td>
                <td><?php echo h($hrow['hol_type']); ?></td>
                <td>
                  <?php
                    echo ((int)$hrow['is_active']===1)
                      ? "<span class='label label-success'>YES</span>"
                      : "<span class='label label-default'>NO</span>";
                  ?>
                </td>
                <td><?php echo h($hrow['created_at']); ?></td>
                <td>
                  <button class="btn btn-warning btn-xs edit" data-id="<?php echo (int)$hrow['hol_id']; ?>">
                    <i class="fa fa-edit"></i> Edit
                  </button>
                  <button class="btn btn-danger btn-xs delete" data-id="<?php echo (int)$hrow['hol_id']; ?>">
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
<?php include 'attendance_holidays_modal.php'; ?>

<script>
$(function(){
  if ($.fn.DataTable) $('#holidayTable').DataTable();

  $('.edit').click(function(){
    var id = $(this).data('id');
    $.post('attendance_holiday_row.php', {id:id}, function(html){
      $('#editHolidayBody').html(html);
      $('#editHoliday').modal('show');
    });
  });

  $('.delete').click(function(){
    var id = $(this).data('id');
    $.post('attendance_holiday_row.php', {id:id, mode:'delete'}, function(html){
      $('#deleteHolidayBody').html(html);
      $('#deleteHoliday').modal('show');
    });
  });
});
</script>
</body>
</html>
