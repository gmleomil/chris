<?php
include 'includes/session.php';
include 'includes/header.php';

date_default_timezone_set('Asia/Manila');
function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
if($year < 2000 || $year > 2100) $year = (int)date('Y');

$alertHtml = '';
if(isset($_SESSION['error'])){
  $alertHtml .= "<div class='alert alert-danger'>".h($_SESSION['error'])."</div>";
  unset($_SESSION['error']);
}
if(isset($_SESSION['success'])){
  $alertHtml .= "<div class='alert alert-success'>".h($_SESSION['success'])."</div>";
  unset($_SESSION['success']);
}

function annualCreditByYears($years){
  if($years < 1) return 0.0;
  if($years <= 2) return 5.0;
  if($years <= 4) return 7.5;
  if($years <= 10) return 10.0;
  return 15.0;
}

if(isset($_POST['run_engine'])){
  $year = (int)($_POST['year'] ?? $year);
  if($year < 2000 || $year > 2100){
    $_SESSION['error'] = "Invalid year.";
    header("Location: leave_credit_engine.php?year=".urlencode((string)date('Y')));
    exit;
  }

  $asOf = $year . "-01-01";

  // Fetch leave type IDs
  $types = [];
  $res = $conn->query("SELECT leave_type_id, leave_code, is_unlimited, max_days, is_active FROM tbl_leave_types WHERE is_active=1");
  while($r = $res->fetch_assoc()){
    $types[$r['leave_code']] = $r;
  }

  foreach(['ANNUAL','MATERNITY','PATERNITY','EDUCATIONAL','BEREAVEMENT'] as $code){
    if(!isset($types[$code])){
      $_SESSION['error'] = "Missing leave type: {$code}. Please insert into tbl_leave_types.";
      header("Location: leave_credit_engine.php?year=".urlencode((string)$year));
      exit;
    }
  }

  $conn->begin_transaction();
  try{
    // Eligible employees only
    $emps = [];
    $stmt = $conn->prepare("
      SELECT emp_code, employment_date
      FROM tbl_employee
      WHERE is_active='Active'
        AND emp_status IN ('FULL TIME','FULL TIME PROBATIONARY')
        AND emp_code IS NOT NULL
        AND emp_code <> ''
    ");
    $stmt->execute();
    $result = $stmt->get_result();
    while($e = $result->fetch_assoc()) $emps[] = $e;
    $stmt->close();

    $affected = 0;

    foreach($emps as $e){
      $emp_code = $e['emp_code'];
      $employment_date = $e['employment_date'] ?? null;

      // Years in service as of Jan 1 of selected year
      $years = 0;
      if($employment_date){
        $stmtY = $conn->prepare("SELECT TIMESTAMPDIFF(YEAR, ?, ?) AS yrs");
        $stmtY->bind_param("ss", $employment_date, $asOf);
        $stmtY->execute();
        $yrsRow = $stmtY->get_result()->fetch_assoc();
        $stmtY->close();
        $years = (int)($yrsRow['yrs'] ?? 0);
        if($years < 0) $years = 0;
      }

      // --- RESET: wipe credits for this year & reinsert (no carry over) ---
      // (We keep audit by writing RESET logs)
      $stmtDel = $conn->prepare("DELETE FROM tbl_leave_credits WHERE emp_code=? AND year_applicable=?");
      $stmtDel->bind_param("si", $emp_code, $year);
      $stmtDel->execute();
      $stmtDel->close();

      // Insert credits per type
      $creditRows = [];

      // ANNUAL
      $annualTotal = annualCreditByYears($years);
      $creditRows[] = ['ANNUAL', $annualTotal];

      // MATERNITY, PATERNITY, BEREAVEMENT: fixed
      $creditRows[] = ['MATERNITY', (float)$types['MATERNITY']['max_days']];
      $creditRows[] = ['PATERNITY', (float)$types['PATERNITY']['max_days']];
      $creditRows[] = ['BEREAVEMENT', (float)$types['BEREAVEMENT']['max_days']];

      // EDUCATIONAL unlimited
      $creditRows[] = ['EDUCATIONAL', null];

      foreach($creditRows as $cr){
        $code = $cr[0];
        $total = $cr[1];
        $lt = $types[$code];
        $leave_type_id = (int)$lt['leave_type_id'];
        $is_unlimited = (int)$lt['is_unlimited'];

        // used credits based on APPROVED requests within year (by date_from year)
        $used = 0.0;
        if(!$is_unlimited){
          $stmtU = $conn->prepare("
            SELECT IFNULL(SUM(total_days),0) AS used_sum
            FROM tbl_leave_request
            WHERE emp_code=?
              AND leave_type_id=?
              AND status='APPROVED'
              AND YEAR(date_from)=?
          ");
          $stmtU->bind_param("sii", $emp_code, $leave_type_id, $year);
          $stmtU->execute();
          $usedRow = $stmtU->get_result()->fetch_assoc();
          $stmtU->close();
          $used = (float)($usedRow['used_sum'] ?? 0);
        }

        $remaining = null;
        if(!$is_unlimited){
          $t = (float)$total;
          $remaining = max(0, $t - $used);
        }

        $stmtIns = $conn->prepare("
          INSERT INTO tbl_leave_credits (emp_code, leave_type_id, year_applicable, total_credits, used_credits, remaining_credits)
          VALUES (?,?,?,?,?,?)
        ");
        // for unlimited, store NULL totals/used/remaining
        if($is_unlimited){
          $null = null;
          $stmtIns->bind_param("siiddd", $emp_code, $leave_type_id, $year, $null, $null, $null);
        }else{
          $t = (float)$total;
          $stmtIns->bind_param("siiddd", $emp_code, $leave_type_id, $year, $t, $used, $remaining);
        }
        $stmtIns->execute();
        $stmtIns->close();

        // audit reset/add
        $stmtH = $conn->prepare("
          INSERT INTO tbl_leave_credit_history (emp_code, leave_type_id, year_applicable, change_type, days_changed, remarks)
          VALUES (?,?,?,?,?,?)
        ");
        $remarks = "Yearly reset/recompute for {$year} ({$code})";
        $chg = ($is_unlimited ? null : (float)$total);
        $ctype = "RESET";
        $stmtH->bind_param("siisds", $emp_code, $leave_type_id, $year, $ctype, $chg, $remarks);
        $stmtH->execute();
        $stmtH->close();

        $affected++;
      }
    }

    $conn->commit();
    $_SESSION['success'] = "Leave credits recomputed for year {$year}. Rows written: {$affected}.";
    header("Location: leave_credit_engine.php?year=".urlencode((string)$year));
    exit;

  }catch(Exception $ex){
    $conn->rollback();
    $_SESSION['error'] = "Credit engine failed: ".$ex->getMessage();
    header("Location: leave_credit_engine.php?year=".urlencode((string)$year));
    exit;
  }
}

// Preview credits
$preview = [];
$stmt = $conn->prepare("
  SELECT c.emp_code,
         CONCAT(e.emp_last_name, ', ', e.emp_first_name) AS emp_name,
         e.emp_status,
         t.leave_code,
         t.leave_name,
         c.total_credits, c.used_credits, c.remaining_credits,
         c.year_applicable
  FROM tbl_leave_credits c
  JOIN tbl_employee e ON e.emp_code=c.emp_code
  JOIN tbl_leave_types t ON t.leave_type_id=c.leave_type_id
  WHERE c.year_applicable=?
    AND e.is_active='Active'
    AND e.emp_status IN ('FULL TIME','FULL TIME PROBATIONARY')
  ORDER BY emp_name ASC, t.leave_code ASC
  LIMIT 500
");
$stmt->bind_param("i", $year);
$stmt->execute();
$res = $stmt->get_result();
while($r = $res->fetch_assoc()) $preview[] = $r;
$stmt->close();
?>

<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">
  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header">
      <h1>Leave <small>Credit Engine</small></h1>
    </section>

    <section class="content">
      <?php echo $alertHtml; ?>

      <div class="box box-primary">
        <div class="box-header with-border">
          <h3 class="box-title">Recompute Leave Credits (Resets Yearly)</h3>
        </div>
        <div class="box-body">
          <form class="form-inline" method="get" style="margin-bottom:10px;">
            <label>Year</label>
            <input type="number" class="form-control" name="year" value="<?php echo (int)$year; ?>" min="2000" max="2100">
            <button class="btn btn-default" type="submit">Load</button>
          </form>

          <form method="post">
            <input type="hidden" name="year" value="<?php echo (int)$year; ?>">
            <button class="btn btn-primary" name="run_engine" type="submit">
              <i class="fa fa-refresh"></i> Run Credit Engine
            </button>
            <p class="help-block" style="margin-top:8px;">
              Applies only to: <b>Active</b> employees with status <b>FULL TIME</b> or <b>FULL TIME PROBATIONARY</b>.
              Credits reset every January; no carry-over.
            </p>
          </form>
        </div>
      </div>

      <div class="box">
        <div class="box-header with-border">
          <h3 class="box-title">Preview Credits (Top 500)</h3>
        </div>
        <div class="box-body table-responsive">
          <table class="table table-bordered table-striped" id="creditTable">
            <thead>
              <tr>
                <th>Emp Code</th>
                <th>Name</th>
                <th>Status</th>
                <th>Leave</th>
                <th>Total</th>
                <th>Used</th>
                <th>Remaining</th>
                <th>Year</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach($preview as $p): ?>
              <tr>
                <td><?php echo h($p['emp_code']); ?></td>
                <td><?php echo h($p['emp_name']); ?></td>
                <td><?php echo h($p['emp_status']); ?></td>
                <td><?php echo h($p['leave_code'].' - '.$p['leave_name']); ?></td>
                <td><?php echo h($p['total_credits']); ?></td>
                <td><?php echo h($p['used_credits']); ?></td>
                <td><?php echo h($p['remaining_credits']); ?></td>
                <td><?php echo h($p['year_applicable']); ?></td>
              </tr>
              <?php endforeach; ?>
              <?php if(empty($preview)): ?>
              <tr><td colspan="8" class="text-center text-muted">No records yet. Run the engine.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </section>
  </div>

  <?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>
<script>
$(function(){
  if ($.fn.DataTable) $('#creditTable').DataTable({pageLength: 25});
});
</script>
</body>
</html>
