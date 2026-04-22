<?php
include 'includes/session.php';
include 'includes/header.php';

date_default_timezone_set('Asia/Manila');
function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('n');
if($month < 1 || $month > 12) $month = (int)date('n');

$monthLabel = date('F', mktime(0,0,0,$month,1));

// Eligible employee statuses
$ELIGIBLE = ["FULL TIME","FULL TIME PROBATIONARY","PROBATIONARY"];
$in = "'" . implode("','", array_map([$conn,'real_escape_string'], $ELIGIBLE)) . "'";

$sql = "
SELECT
  e.emp_code,
  CONCAT(e.emp_last_name, ', ', e.emp_first_name, IFNULL(CONCAT(' ', e.emp_middle_name), '')) AS employee_name,
  e.emp_status,
  e.birthdate,
  DATE_FORMAT(e.birthdate, '%M %d') AS bday_text,
  DAY(e.birthdate) AS bday_day
FROM tbl_employee e
WHERE e.is_active = 'Active'
  AND e.emp_status IN ($in)
  AND e.birthdate IS NOT NULL
  AND e.birthdate <> '0000-00-00'
  AND MONTH(e.birthdate) = ?
ORDER BY DAY(e.birthdate) ASC, e.emp_last_name ASC, e.emp_first_name ASC
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $month);
$stmt->execute();
$res = $stmt->get_result();

$rows = [];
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
      <h1>Reports <small>Birthday Celebrants</small></h1>
    </section>

    <section class="content">
      <div class="box box-primary">
        <div class="box-header with-border">
          <div class="pull-right">
            <a class="btn btn-primary btn-sm" target="_blank"
               href="employee_birthdays_month_print.php?month=<?php echo (int)$month; ?>">
              <i class="fa fa-print"></i> Print Report
            </a>
          </div>
          <h3 class="box-title">Birthday Celebrants - <?php echo h($monthLabel); ?></h3>
        </div>

        <div class="box-body">

          <form class="form-inline" method="get" style="margin-bottom:10px;">
            <label>Month:</label>
            <select name="month" class="form-control">
              <?php for($m=1; $m<=12; $m++): ?>
                <option value="<?php echo (int)$m; ?>" <?php echo ($m==$month?'selected':''); ?>>
                  <?php echo date('F', mktime(0,0,0,$m,1)); ?>
                </option>
              <?php endfor; ?>
            </select>

            <button type="submit" class="btn btn-primary" style="margin-left:10px;">
              <i class="fa fa-search"></i> Load
            </button>
          </form>

          <div class="table-responsive">
            <table id="bdayTbl" class="table table-bordered table-striped">
              <thead>
                <tr>
                  <th style="width:55px;">#</th>
                  <th>Employee Name</th>
                  <th style="width:210px;">Employee Status</th>
                  <th style="width:130px;">Birthday</th>
                  <th style="width:90px;">Day</th>
                </tr>
              </thead>
              <tbody>
                <?php $i=0; foreach($rows as $r): $i++; ?>
                  <tr>
                    <td><?php echo (int)$i; ?></td>
                    <td><?php echo h($r['employee_name']); ?></td>
                    <td><?php echo h($r['emp_status']); ?></td>
                    <td><?php echo h($r['bday_text']); ?></td>
                    <td><?php echo (int)$r['bday_day']; ?></td>
                  </tr>
                <?php endforeach; ?>

                <?php if(empty($rows)): ?>
                  <tr><td colspan="5" class="text-center text-muted">No birthday celebrants for this month.</td></tr>
                <?php endif; ?>
              </tbody>
              <tfoot>
                <tr>
                  <td colspan="5" class="text-muted">
                    Total celebrants: <?php echo (int)count($rows); ?>
                  </td>
                </tr>
              </tfoot>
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
  if ($.fn.DataTable) $('#bdayTbl').DataTable({
    pageLength: 25,
    order: [[4,'asc'], [1,'asc']]
  });
});
</script>
</body>
</html>