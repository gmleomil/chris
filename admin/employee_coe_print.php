<?php
include 'includes/session.php';
include 'includes/header.php';

date_default_timezone_set('Asia/Manila');

function h($v){
  return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

// Active employees list
$emps = [];
$q = $conn->query("
  SELECT
    emp_id,
    emp_code,
    CONCAT(
      emp_last_name, ', ',
      emp_first_name,
      IF(TRIM(COALESCE(emp_middle_name,'')) <> '', CONCAT(' ', emp_middle_name), '')
    ) AS employee_name,
    emp_status
  FROM tbl_employee
  WHERE is_active = 'Active'
  ORDER BY emp_last_name ASC, emp_first_name ASC
");
if($q){
  while($r = $q->fetch_assoc()){
    $emps[] = $r;
  }
}
?>

<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">
  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header">
      <h1>Document Generation <small>Certificate of Employment</small></h1>
    </section>

    <section class="content">

      <?php if(isset($_SESSION['error'])): ?>
        <div class="alert alert-danger">
          <?php echo h($_SESSION['error']); unset($_SESSION['error']); ?>
        </div>
      <?php endif; ?>

      <?php if(isset($_SESSION['success'])): ?>
        <div class="alert alert-success">
          <?php echo h($_SESSION['success']); unset($_SESSION['success']); ?>
        </div>
      <?php endif; ?>

      <div class="box box-primary">
        <div class="box-header with-border">
          <h3 class="box-title">Generate COE (Print)</h3>
        </div>

        <div class="box-body">
          <form class="form-horizontal" method="get" action="employee_coe_print_preview.php" target="_blank" id="coeForm">

            <div class="form-group">
              <label class="col-sm-3 control-label">Employee</label>
              <div class="col-sm-7">
                <input
                  type="text"
                  class="form-control"
                  id="employee_search"
                  list="employee_list"
                  placeholder="Type employee name or employee code"
                  autocomplete="off"
                  required
                >
                <datalist id="employee_list">
                  <?php foreach($emps as $e): ?>
                    <option
                      value="<?php echo h($e['employee_name'].' ('.$e['emp_code'].') - '.$e['emp_status']); ?>"
                      data-id="<?php echo (int)$e['emp_id']; ?>">
                    </option>
                  <?php endforeach; ?>
                </datalist>

                <input type="hidden" name="emp_id" id="emp_id" required>
                <small class="text-muted">Type employee name or employee code to search, then choose the exact employee from the suggestions.</small>
              </div>
            </div>

            <div class="form-group">
              <label class="col-sm-3 control-label">Last day of duty</label>
              <div class="col-sm-3">
                <input type="date" class="form-control" name="date_to" required>
              </div>

              <label class="col-sm-1 control-label">Issued</label>
              <div class="col-sm-3">
                <input type="date" class="form-control" name="issue_date" value="<?php echo h(date('Y-m-d')); ?>" required>
              </div>
            </div>

            <div class="form-group">
              <label class="col-sm-3 control-label">Signatory Name</label>
              <div class="col-sm-7">
                <input
                  type="text"
                  class="form-control"
                  name="sign_name"
                  value="FREDEN S. DE VERA, MBM, CHRA"
                  required
                >
              </div>
            </div>

            <div class="form-group">
              <label class="col-sm-3 control-label">Signatory Title</label>
              <div class="col-sm-7">
                <input
                  type="text"
                  class="form-control"
                  name="sign_title"
                  value="HR DIRECTOR"
                  required
                >
              </div>
            </div>

            <div class="form-group">
              <div class="col-sm-10 col-sm-offset-3">
                <button type="submit" class="btn btn-primary">
                  <i class="fa fa-print"></i> Generate / Print COE
                </button>
              </div>
            </div>

          </form>
        </div>
      </div>

    </section>
  </div>

  <?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>

<script>
$(function(){
  var employees = [
    <?php foreach($emps as $i => $e): ?>
    {
      id: "<?php echo (int)$e['emp_id']; ?>",
      text: "<?php echo h($e['employee_name'].' ('.$e['emp_code'].') - '.$e['emp_status']); ?>"
    }<?php echo ($i < count($emps)-1 ? ',' : ''); ?>
    <?php endforeach; ?>
  ];

  function setEmployeeId(){
    var val = $('#employee_search').val().trim();
    var found = employees.find(function(emp){
      return emp.text === val;
    });
    $('#emp_id').val(found ? found.id : '');
  }

  $('#employee_search').on('input change', function(){
    setEmployeeId();
  });

  $('#coeForm').on('submit', function(e){
    setEmployeeId();
    if(!$('#emp_id').val()){
      e.preventDefault();
      alert('Please select a valid employee from the search suggestions.');
      $('#employee_search').focus();
    }
  });
});
</script>

</body>
</html>