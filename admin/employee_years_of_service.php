<?php
include 'includes/session.php';
include 'includes/header.php';

date_default_timezone_set('Asia/Manila');
function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$asOf = $_GET['as_of'] ?? date('Y-m-d');
if(!preg_match('/^\d{4}-\d{2}-\d{2}$/', $asOf)) $asOf = date('Y-m-d');

// Eligible statuses
$ELIGIBLE = ["FULL TIME","FULL TIME PROBATIONARY","PROBATIONARY"];
$in = "'" . implode("','", array_map([$conn,'real_escape_string'], $ELIGIBLE)) . "'";

/*
Years of service:
- Use TIMESTAMPDIFF(DAY, employment_date, asOf)/365.25 for decimal years.
- Also compute years + months for display
*/
$sql = "
SELECT
  e.emp_code,
  CONCAT(e.emp_last_name, ', ', e.emp_first_name, IFNULL(CONCAT(' ', e.emp_middle_name), '')) AS employee_name,
  e.emp_status,
  e.employment_date,

  TIMESTAMPDIFF(DAY, e.employment_date, ?) / 365.25 AS years_service_dec,
  TIMESTAMPDIFF(YEAR, e.employment_date, ?) AS years_whole,
  MOD(TIMESTAMPDIFF(MONTH, e.employment_date, ?), 12) AS months_part

FROM tbl_employee e
WHERE e.is_active = 'Active'
  AND e.emp_status IN ($in)
  AND e.employment_date IS NOT NULL
  AND e.employment_date <> '0000-00-00'
  AND e.employment_date <= ?
ORDER BY e.employment_date ASC, employee_name ASC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ssss", $asOf, $asOf, $asOf, $asOf);
$stmt->execute();
$res = $stmt->get_result();

$rows = [];
$brackets = [
  '0-1'   => 0,
  '1-3'   => 0,
  '3-5'   => 0,
  '5-10'  => 0,
  '10+'   => 0,
  'No Date' => 0
];

while($r = $res->fetch_assoc()){
  $yrs = (float)$r['years_service_dec'];
  if($yrs < 0) $yrs = 0;

  // bracket
  $bucket = '0-1';
  if($yrs < 1) $bucket = '0-1';
  elseif($yrs < 3) $bucket = '1-3';
  elseif($yrs < 5) $bucket = '3-5';
  elseif($yrs < 10) $bucket = '5-10';
  else $bucket = '10+';

  $r['years_service_dec'] = $yrs;
  $r['service_bucket'] = $bucket;

  $rows[] = $r;
  $brackets[$bucket]++;
}
$stmt->close();

$totalEmployees = count($rows);
?>

<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">
  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header">
      <h1>Reports <small>Years of Service</small></h1>
    </section>

    <section class="content">

      <div class="row">
        <div class="col-sm-2">
          <div class="small-box bg-aqua">
            <div class="inner"><h3><?php echo (int)$brackets['0-1']; ?></h3><p>0–1 yr</p></div>
            <div class="icon"><i class="fa fa-hourglass-start"></i></div>
          </div>
        </div>
        <div class="col-sm-2">
          <div class="small-box bg-green">
            <div class="inner"><h3><?php echo (int)$brackets['1-3']; ?></h3><p>1–3 yrs</p></div>
            <div class="icon"><i class="fa fa-hourglass-half"></i></div>
          </div>
        </div>
        <div class="col-sm-2">
          <div class="small-box bg-yellow">
            <div class="inner"><h3><?php echo (int)$brackets['3-5']; ?></h3><p>3–5 yrs</p></div>
            <div class="icon"><i class="fa fa-clock-o"></i></div>
          </div>
        </div>
        <div class="col-sm-2">
          <div class="small-box bg-purple">
            <div class="inner"><h3><?php echo (int)$brackets['5-10']; ?></h3><p>5–10 yrs</p></div>
            <div class="icon"><i class="fa fa-briefcase"></i></div>
          </div>
        </div>
        <div class="col-sm-2">
          <div class="small-box bg-red">
            <div class="inner"><h3><?php echo (int)$brackets['10+']; ?></h3><p>10+ yrs</p></div>
            <div class="icon"><i class="fa fa-trophy"></i></div>
          </div>
        </div>
        <div class="col-sm-2">
          <div class="small-box bg-teal">
            <div class="inner"><h3><?php echo (int)$totalEmployees; ?></h3><p>Total</p></div>
            <div class="icon"><i class="fa fa-users"></i></div>
          </div>
        </div>
      </div>

      <div class="box box-primary">
        <div class="box-header with-border">
          <div class="pull-right">
            <a class="btn btn-primary btn-sm" target="_blank"
               href="employee_years_of_service_print.php?as_of=<?php echo urlencode($asOf); ?>">
              <i class="fa fa-print"></i> Print Report
            </a>
          </div>
          <h3 class="box-title">Years of Service Summary <small>as of <?php echo h($asOf); ?></small></h3>
        </div>

        <div class="box-body">

          <form class="form-inline" method="get" style="margin-bottom:10px;">
            <label>As of:</label>
            <input type="date" name="as_of" class="form-control" value="<?php echo h($asOf); ?>">
            <button type="submit" class="btn btn-primary" style="margin-left:10px;">
              <i class="fa fa-search"></i> Load
            </button>
          </form>

          <div class="table-responsive">
            <table id="svcTbl" class="table table-bordered table-striped">
              <thead>
                <tr>
                  <th>Employee Name</th>
                  <th style="width:210px;">Employee Status</th>
                  <th style="width:130px;">Employment Date</th>
                  <th style="width:140px;">Years of Service</th>
                  <th style="width:140px;">Service Bracket</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach($rows as $r): ?>
                  <tr>
                    <td><?php echo h($r['employee_name']); ?></td>
                    <td><?php echo h($r['emp_status']); ?></td>
                    <td><?php echo h($r['employment_date']); ?></td>
                    <td>
                      <b><?php echo h(number_format((float)$r['years_service_dec'], 2)); ?></b>
                      <span class="text-muted">
                        (<?php echo (int)$r['years_whole']; ?>y <?php echo (int)$r['months_part']; ?>m)
                      </span>
                    </td>
                    <td><?php echo h($r['service_bucket']); ?></td>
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
  if ($.fn.DataTable) $('#svcTbl').DataTable({
    pageLength: 25,
    order: [[2,'asc'], [0,'asc']]
  });
});
</script>
</body>
</html>