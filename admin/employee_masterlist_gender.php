<?php
include 'includes/session.php';
include 'includes/header.php';

date_default_timezone_set('Asia/Manila');
function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

// --- helpers (ONLY for join safety) ---
function hasTable($conn, $table){
  $t = $conn->real_escape_string($table);
  $q = $conn->query("SHOW TABLES LIKE '{$t}'");
  return ($q && $q->num_rows > 0);
}
function hasColumn($conn, $table, $column){
  $t = str_replace('`','``',$table);
  $c = $conn->real_escape_string($column);
  $q = $conn->query("SHOW COLUMNS FROM `{$t}` LIKE '{$c}'");
  return ($q && $q->num_rows > 0);
}

$hasPos = hasTable($conn,'tbl_positions') && hasColumn($conn,'tbl_positions','position_id') && hasColumn($conn,'tbl_positions','position_name');
$hasDsg = hasTable($conn,'tbl_designations') && hasColumn($conn,'tbl_designations','dsg_id') && hasColumn($conn,'tbl_designations','dsg_name');

$summary = ['male'=>0,'female'=>0,'other'=>0,'total'=>0];

// Summary (Active only)
$sqlSum = "
SELECT
  SUM(CASE WHEN UPPER(TRIM(emp_gender)) IN ('M','MALE') THEN 1 ELSE 0 END) AS male_cnt,
  SUM(CASE WHEN UPPER(TRIM(emp_gender)) IN ('F','FEMALE') THEN 1 ELSE 0 END) AS female_cnt,
  SUM(CASE
      WHEN emp_gender IS NULL OR TRIM(emp_gender) = ''
        OR UPPER(TRIM(emp_gender)) NOT IN ('M','MALE','F','FEMALE')
      THEN 1 ELSE 0 END) AS other_cnt,
  COUNT(*) AS total_cnt
FROM tbl_employee
WHERE is_active = 'Active'
";
$sumRes = $conn->query($sqlSum);
if($sumRes){
  $s = $sumRes->fetch_assoc();
  if($s){
    $summary['male'] = (int)$s['male_cnt'];
    $summary['female'] = (int)$s['female_cnt'];
    $summary['other'] = (int)$s['other_cnt'];
    $summary['total'] = (int)$s['total_cnt'];
  }
}

// List
$sql = "
SELECT
  e.emp_code,
  CONCAT(e.emp_last_name, ', ', e.emp_first_name, IFNULL(CONCAT(' ', e.emp_middle_name), '')) AS employee_name,
  e.emp_gender,
  e.emp_status,
  ".($hasPos ? "p.position_name" : "''")." AS position_name,
  ".($hasDsg ? "d.dsg_name" : "e.emp_designation")." AS designation_name
FROM tbl_employee e
".($hasPos ? "LEFT JOIN tbl_positions p ON p.position_id = e.position_id" : "")."
".($hasDsg ? "LEFT JOIN tbl_designations d ON d.dsg_id = e.dsg_id" : "")."
WHERE e.is_active = 'Active'
ORDER BY
  CASE
    WHEN UPPER(TRIM(e.emp_gender)) IN ('M','MALE') THEN 1
    WHEN UPPER(TRIM(e.emp_gender)) IN ('F','FEMALE') THEN 2
    ELSE 3
  END,
  e.emp_last_name ASC, e.emp_first_name ASC
";

$rows = [];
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
      <h1>Reports <small>Employee Masterlist by Gender</small></h1>
    </section>

    <section class="content">

      <div class="row">
        <div class="col-sm-3">
          <div class="small-box bg-aqua">
            <div class="inner">
              <h3><?php echo (int)$summary['male']; ?></h3>
              <p>Male (Active)</p>
            </div>
            <div class="icon"><i class="fa fa-male"></i></div>
          </div>
        </div>

        <div class="col-sm-3">
          <div class="small-box bg-purple">
            <div class="inner">
              <h3><?php echo (int)$summary['female']; ?></h3>
              <p>Female (Active)</p>
            </div>
            <div class="icon"><i class="fa fa-female"></i></div>
          </div>
        </div>

        <div class="col-sm-3">
          <div class="small-box bg-yellow">
            <div class="inner">
              <h3><?php echo (int)$summary['other']; ?></h3>
              <p>Other/Unspecified</p>
            </div>
            <div class="icon"><i class="fa fa-users"></i></div>
          </div>
        </div>

        <div class="col-sm-3">
          <div class="small-box bg-green">
            <div class="inner">
              <h3><?php echo (int)$summary['total']; ?></h3>
              <p>Total Active</p>
            </div>
            <div class="icon"><i class="fa fa-check"></i></div>
          </div>
        </div>
      </div>

      <div class="box box-primary">
        <div class="box-header with-border">
          <div class="pull-right">
            <a class="btn btn-primary btn-sm" target="_blank" href="employee_masterlist_gender_print.php">
  <i class="fa fa-print"></i> Print Report
</a>
          </div>
          <h3 class="box-title">Employee Masterlist by Sex/Gender (Active only)</h3>
        </div>

        <div class="box-body">

          <?php if(!$hasPos): ?>
            <div class="alert alert-warning" style="margin-bottom:10px;">
              <b>Note:</b> <code>tbl_positions(position_id, position_name)</code> not detected. Position column will be blank.
            </div>
          <?php endif; ?>

          <?php if(!$hasDsg): ?>
            <div class="alert alert-warning" style="margin-bottom:10px;">
              <b>Note:</b> <code>tbl_designations(dsg_id, dsg_name)</code> not detected.
              Using <code>tbl_employee.emp_designation</code> as fallback.
            </div>
          <?php endif; ?>

          <div class="table-responsive">
            <table id="empGenderTbl" class="table table-bordered table-striped">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Employee Name</th>
                  <th>Sex/Gender</th>
                  <th>Employee Status</th>
                  <th>Position</th>
                  <th>Designation</th>
                </tr>
              </thead>
              <tbody>
                <?php $i=0; foreach($rows as $r): $i++; ?>
                  <tr>
                    <td><?php echo (int)$i; ?></td>
                    <td><?php echo h($r['employee_name']); ?></td>
                    <td><?php echo h($r['emp_gender']); ?></td>
                    <td><?php echo h($r['emp_status']); ?></td>
                    <td><?php echo h($r['position_name']); ?></td>
                    <td><?php echo h($r['designation_name']); ?></td>
                  </tr>
                <?php endforeach; ?>

                <?php if(empty($rows)): ?>
                  <tr><td colspan="6" class="text-center text-muted">No records.</td></tr>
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
<script>
$(function(){
  if ($.fn.DataTable) $('#empGenderTbl').DataTable({
    pageLength: 25,
    order: [[2,'asc'], [1,'asc']]
  });
});
</script>
</body>
</html>