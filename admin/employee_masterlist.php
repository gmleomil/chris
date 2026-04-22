<?php
include 'includes/session.php';
include 'includes/header.php';

date_default_timezone_set('Asia/Manila');

function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

// --- helpers (ONLY for position/designation join safety) ---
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

$rows = [];
$statusOptions = [];

// selected filter
$emp_status_filter = trim($_GET['emp_status'] ?? 'ALL');

// load status options from active employees
$qStatus = $conn->query("
  SELECT DISTINCT emp_status
  FROM tbl_employee
  WHERE is_active = 'Active'
    AND emp_status IS NOT NULL
    AND TRIM(emp_status) <> ''
  ORDER BY emp_status ASC
");
if($qStatus){
  while($r = $qStatus->fetch_assoc()){
    $statusOptions[] = $r['emp_status'];
  }
}

if($emp_status_filter !== 'ALL' && !in_array($emp_status_filter, $statusOptions, true)){
  $emp_status_filter = 'ALL';
}

// Build query
$sql = "
SELECT
  e.emp_code,
  CONCAT(e.emp_last_name, ', ', e.emp_first_name, IFNULL(CONCAT(' ', e.emp_middle_name), '')) AS employee_name,
  e.emp_status,
  ".($hasPos ? "p.position_name" : "''")." AS position_name,
  ".($hasDsg ? "d.dsg_name" : "e.emp_designation")." AS designation_name
FROM tbl_employee e
".($hasPos ? "LEFT JOIN tbl_positions p ON p.position_id = e.position_id" : "")."
".($hasDsg ? "LEFT JOIN tbl_designations d ON d.dsg_id = e.dsg_id" : "")."
WHERE e.is_active = 'Active'
";

if($emp_status_filter !== 'ALL'){
  $safeStatus = $conn->real_escape_string($emp_status_filter);
  $sql .= " AND e.emp_status = '{$safeStatus}' ";
}

$sql .= " ORDER BY e.emp_last_name ASC, e.emp_first_name ASC ";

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
      <h1>Reports <small>Employee Masterlist</small></h1>
    </section>

    <section class="content">

      <div class="box box-primary">
        <div class="box-header with-border">
          <div class="pull-right">
            <a class="btn btn-primary btn-sm" target="_blank"
               href="employee_masterlist_print.php<?php echo ($emp_status_filter !== 'ALL' ? '?emp_status='.urlencode($emp_status_filter) : ''); ?>">
              <i class="fa fa-print"></i> Print Report
            </a>
          </div>
          <h3 class="box-title">Employee Masterlist</h3>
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

          <form method="get" class="form-inline" style="margin-bottom:15px;">
            <div class="form-group">
              <label for="emp_status">Employee Status</label>
              <select name="emp_status" id="emp_status" class="form-control" style="margin-left:8px;">
                <option value="ALL" <?php echo ($emp_status_filter === 'ALL' ? 'selected' : ''); ?>>All</option>
                <?php foreach($statusOptions as $status): ?>
                  <option value="<?php echo h($status); ?>" <?php echo ($emp_status_filter === $status ? 'selected' : ''); ?>>
                    <?php echo h($status); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <button type="submit" class="btn btn-default" style="margin-left:10px;">
              <i class="fa fa-filter"></i> Filter
            </button>

            <a href="employee_masterlist.php" class="btn btn-default" style="margin-left:5px;">
              <i class="fa fa-refresh"></i> Reset
            </a>
          </form>

          <div class="table-responsive">
            <table id="empTbl" class="table table-bordered table-striped">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Employee Name</th>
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
                    <td><?php echo h($r['emp_status']); ?></td>
                    <td><?php echo h($r['position_name']); ?></td>
                    <td><?php echo h($r['designation_name']); ?></td>
                  </tr>
                <?php endforeach; ?>

                <?php if(empty($rows)): ?>
                  <tr><td colspan="5" class="text-center text-muted">No records.</td></tr>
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
  if ($.fn.DataTable) {
    $('#empTbl').DataTable({
      pageLength: 25,
      order: [[1,'asc']]
    });
  }
});
</script>
</body>
</html>