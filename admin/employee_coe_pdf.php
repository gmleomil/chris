<?php
include 'includes/session.php';
include 'includes/header.php';

date_default_timezone_set('Asia/Manila');
function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

// Active employees dropdown
$emps = [];
$q = $conn->query("
  SELECT emp_id, emp_code,
         CONCAT(emp_last_name, ', ', emp_first_name, IFNULL(CONCAT(' ', emp_middle_name), '')) AS employee_name,
         emp_status
  FROM tbl_employee
  WHERE is_active='Active'
  ORDER BY emp_last_name ASC, emp_first_name ASC
");
if($q){
  while($r = $q->fetch_assoc()) $emps[] = $r;
}
?>

<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">
  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header">
      <h1>Document Generation <small>Certificate of Employment (PDF)</small></h1>
    </section>

    <section class="content">

      <?php if(isset($_SESSION['error'])): ?>
        <div class="alert alert-danger"><?php echo h($_SESSION['error']); unset($_SESSION['error']); ?></div>
      <?php endif; ?>

      <div class="box box-primary">
        <div class="box-header with-border">
          <h3 class="box-title">Generate COE PDF</h3>
        </div>

        <div class="box-body">
          <form class="form-horizontal" method="post" action="employee_coe_pdf_generate.php" target="_blank">

            <div class="form-group">
              <label class="col-sm-3 control-label">Employee</label>
              <div class="col-sm-7">
                <select class="form-control" name="emp_id" required>
                  <option value="">-- Select Employee --</option>
                  <?php foreach($emps as $e): ?>
                    <option value="<?php echo (int)$e['emp_id']; ?>">
                      <?php echo h($e['employee_name']); ?> (<?php echo h($e['emp_code']); ?>) - <?php echo h($e['emp_status']); ?>
                    </option>
                  <?php endforeach; ?>
                </select>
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
              <label class="col-sm-3 control-label">HR Director Name</label>
              <div class="col-sm-7">
                <input type="text" class="form-control" name="hr_director_name"
                       value="FREDEN S. DE VERA, MBM, CHRA" required>
              </div>
            </div>

            <div class="form-group">
              <label class="col-sm-3 control-label">HR Director Title</label>
              <div class="col-sm-7">
                <input type="text" class="form-control" name="hr_director_title" value="HR DIRECTOR" required>
              </div>
            </div>

            <div class="form-group">
              <div class="col-sm-10 col-sm-offset-3">
                <button type="submit" class="btn btn-danger">
                  <i class="fa fa-file-pdf-o"></i> Generate COE (PDF)
                </button>
              </div>
            </div>

          </form>

          <p class="text-muted" style="margin-top:10px;">
            Employment date is automatically pulled from <code>tbl_employee.employment_date</code> and designation from <code>tbl_employee.emp_designation</code>.
          </p>
        </div>
      </div>

    </section>
  </div>

  <?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>
</body>
</html>