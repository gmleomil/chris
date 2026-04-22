<?php include 'includes/session.php'; ?>
<?php
if(!isset($_SESSION['emp_id'])){
  $_SESSION['error'] = "Please login first.";
  header("Location: emp_login.php");
  exit();
}

function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function hasColumn($conn, $table, $column){
  $t = str_replace('`','``',$table);
  $c = $conn->real_escape_string($column);
  $q = $conn->query("SHOW COLUMNS FROM `{$t}` LIKE '{$c}'");
  return ($q && $q->num_rows > 0);
}

$emp_code = (string)($_SESSION['emp_code'] ?? ($user['emp_code'] ?? ''));
if($emp_code === ''){
  $_SESSION['error'] = "Missing employee code session.";
  header("Location: employee_dashboard.php");
  exit();
}

$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
$filter = strtoupper(trim($_GET['filter'] ?? 'ALL')); // ALL/PENDING/APPROVED/REJECTED/CANCELLED
if(!in_array($filter, ['ALL','PENDING','APPROVED','REJECTED','CANCELLED'], true)) $filter='ALL';

// CSRF for cancel
if(empty($_SESSION['csrf_token'])){
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$hasTurnaroundHours = hasColumn($conn, 'tbl_leave_request', 'turnaround_hours');
$hasTurnaroundDays  = hasColumn($conn, 'tbl_leave_request', 'turnaround_days');

// ---------- Load leave credits ----------
$credits = [];
$stmtC = $conn->prepare("
  SELECT
    lt.leave_type_id,
    lt.leave_code,
    lt.leave_name,
    lt.is_paid,
    lt.is_unlimited,
    lt.max_days,
    COALESCE(lc.total_credits, 0) AS total_credits,
    COALESCE(lc.used_credits, 0) AS used_credits,
    COALESCE(lc.remaining_credits, 0) AS remaining_credits
  FROM tbl_leave_types lt
  LEFT JOIN tbl_leave_credits lc
    ON lc.leave_type_id = lt.leave_type_id
   AND lc.emp_code = ?
   AND lc.year_applicable = ?
  WHERE lt.is_active = 1
  ORDER BY lt.leave_name ASC
");
if($stmtC){
  $stmtC->bind_param("si", $emp_code, $year);
  $stmtC->execute();
  $res = $stmtC->get_result();
  while($res && ($r = $res->fetch_assoc())) $credits[] = $r;
  $stmtC->close();
}

// ---------- Load leave requests ----------
$where = "lr.emp_code = ? AND YEAR(lr.date_from) = ?";
$params = [$emp_code, $year];
$types = "si";

if($filter !== 'ALL'){
  $where .= " AND lr.status = ?";
  $params[] = $filter;
  $types .= "s";
}

$selectTurnaround = "";
if($hasTurnaroundHours){
  $selectTurnaround .= ", lr.turnaround_hours";
}
if($hasTurnaroundDays){
  $selectTurnaround .= ", lr.turnaround_days";
}

$sqlR = "
  SELECT
    lr.leave_id,
    lr.leave_type_id,
    lr.date_from, lr.time_from,
    lr.date_to, lr.time_to,
    lr.total_days,
    lr.reason,
    lr.other_leave_specify,
    lr.leave_without_pay,
    lr.early_departure,
    lr.arrange_classes_notified,
    lr.arrange_classworks_left,
    lr.arrange_location_of_classwork,
    lr.supervisor_name,
    lr.status,
    lr.approved_by,
    lr.approved_at,
    lr.rejection_reason,
    lr.created_at
    {$selectTurnaround},
    lt.leave_name,
    lt.leave_code,
    ua.ua_first_name,
    ua.ua_last_name
  FROM tbl_leave_request lr
  LEFT JOIN tbl_leave_types lt ON lt.leave_type_id = lr.leave_type_id
  LEFT JOIN tbl_user_account ua ON ua.ua_id = lr.approved_by
  WHERE {$where}
  ORDER BY lr.leave_id DESC
";

$stmtR = $conn->prepare($sqlR);
$requests = [];
if($stmtR){
  $stmtR->bind_param($types, ...$params);
  $stmtR->execute();
  $res = $stmtR->get_result();
  while($res && ($r = $res->fetch_assoc())) $requests[] = $r;
  $stmtR->close();
}

function statusBadge($s){
  $s = strtoupper(trim((string)$s));
  if($s === 'APPROVED') return ['APPROVED','label-success'];
  if($s === 'REJECTED') return ['REJECTED','label-danger'];
  if($s === 'CANCELLED') return ['CANCELLED','label-default'];
  return ['PENDING','label-warning'];
}
?>
<?php include 'includes/header.php'; ?>

<body class="hold-transition skin-blue layout-top-nav">
<div class="wrapper">

  <?php include 'includes/navbar.php'; ?>

  <div class="content-wrapper">
    <div class="container">

      <section class="content-header">
        <h1>Leave</h1>
        <ol class="breadcrumb">
          <li><a href="employee_dashboard.php"><i class="fa fa-dashboard"></i> Home</a></li>
          <li class="active">Leave</li>
        </ol>
      </section>

      <section class="content">
        <?php
          if(isset($_SESSION['error'])){ echo "<div class='alert alert-danger'>".h($_SESSION['error'])."</div>"; unset($_SESSION['error']); }
          if(isset($_SESSION['success'])){ echo "<div class='alert alert-success'>".h($_SESSION['success'])."</div>"; unset($_SESSION['success']); }
        ?>

        <!-- Credits -->
        <div class="box box-info">
          <div class="box-header with-border">
            <h3 class="box-title">Leave Credits (<?php echo (int)$year; ?>)</h3>
            <div class="box-tools pull-right">
              <form method="GET" style="display:flex; gap:8px; align-items:center;">
                <input type="hidden" name="filter" value="<?php echo h($filter); ?>">
                <label style="margin:0;">Year</label>
                <input type="number" name="year" class="form-control input-sm" style="width:110px;"
                       value="<?php echo (int)$year; ?>" min="2000" max="2100">
                <button class="btn btn-sm btn-primary" type="submit">Go</button>
              </form>
            </div>
          </div>
          <div class="box-body table-responsive">
            <table class="table table-bordered table-striped">
              <thead>
                <tr>
                  <th>Leave Type</th>
                  <th style="width:110px;">Total</th>
                  <th style="width:110px;">Used</th>
                  <th style="width:120px;">Remaining</th>
                  <th style="width:120px;">Notes</th>
                </tr>
              </thead>
              <tbody>
                <?php if(empty($credits)): ?>
                  <tr><td colspan="5" class="text-center text-muted">No leave types found.</td></tr>
                <?php else: ?>
                  <?php foreach($credits as $c): ?>
                    <?php
                      $note = '';
                      if((int)$c['is_unlimited'] === 1) $note = 'Unlimited';
                      else if($c['max_days'] !== null && $c['max_days'] !== '') $note = 'Max: '.h($c['max_days']);
                      if((int)$c['is_paid'] === 0) $note = trim($note.' (Unpaid)');
                    ?>
                    <tr>
                      <td><b><?php echo h($c['leave_name']); ?></b> <small class="text-muted">(<?php echo h($c['leave_code']); ?>)</small></td>
                      <td><?php echo h($c['total_credits']); ?></td>
                      <td><?php echo h($c['used_credits']); ?></td>
                      <td><b><?php echo h($c['remaining_credits']); ?></b></td>
                      <td class="text-muted"><?php echo h($note); ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Requests -->
        <div class="box">
          <div class="box-header with-border">
            <div class="row">
              <div class="col-sm-8">
                <a class="btn btn-default <?php echo ($filter==='ALL'?'active':''); ?>" href="employee_leave.php?year=<?php echo (int)$year; ?>&filter=ALL">All</a>
                <a class="btn btn-warning <?php echo ($filter==='PENDING'?'active':''); ?>" href="employee_leave.php?year=<?php echo (int)$year; ?>&filter=PENDING">Pending</a>
                <a class="btn btn-success <?php echo ($filter==='APPROVED'?'active':''); ?>" href="employee_leave.php?year=<?php echo (int)$year; ?>&filter=APPROVED">Approved</a>
                <a class="btn btn-danger <?php echo ($filter==='REJECTED'?'active':''); ?>" href="employee_leave.php?year=<?php echo (int)$year; ?>&filter=REJECTED">Rejected</a>
                <a class="btn btn-default <?php echo ($filter==='CANCELLED'?'active':''); ?>" href="employee_leave.php?year=<?php echo (int)$year; ?>&filter=CANCELLED">Cancelled</a>
              </div>
              <div class="col-sm-4 text-right">
                <a href="employee_leave_apply.php" class="btn btn-primary">
                  <i class="fa fa-plus"></i> File Leave
                </a>
              </div>
            </div>
          </div>

          <div class="box-body table-responsive">
            <table class="table table-bordered table-striped">
              <thead>
                <tr>
                  <th style="width:70px;">#</th>
                  <th>Type</th>
                  <th>Date/Time From</th>
                  <th>Date/Time To</th>
                  <th style="width:90px;">Days</th>
                  <th style="width:120px;">Status</th>
                  <th>Filed At</th>
                  <th>Approved By</th>
                  <th>Approved At</th>
                  <?php if($hasTurnaroundHours || $hasTurnaroundDays): ?>
                    <th>Turnaround</th>
                  <?php endif; ?>
                  <th style="width:120px;">Action</th>
                </tr>
              </thead>
              <tbody>
                <?php if(empty($requests)): ?>
                  <tr>
                    <td colspan="<?php echo ($hasTurnaroundHours || $hasTurnaroundDays) ? 11 : 10; ?>" class="text-center text-muted">
                      No leave requests found.
                    </td>
                  </tr>
                <?php else: ?>
                  <?php foreach($requests as $r): ?>
                    <?php
                      [$st,$cls] = statusBadge($r['status']);
                      $approvedByName = trim(($r['ua_first_name'] ?? '').' '.($r['ua_last_name'] ?? ''));
                      $turnaroundText = '-';
                      if($hasTurnaroundHours && isset($r['turnaround_hours']) && $r['turnaround_hours'] !== null && $r['turnaround_hours'] !== ''){
                        $turnaroundText = number_format((float)$r['turnaround_hours'], 2).' hrs';
                        if($hasTurnaroundDays && isset($r['turnaround_days']) && $r['turnaround_days'] !== null && $r['turnaround_days'] !== ''){
                          $turnaroundText .= ' / '.number_format((float)$r['turnaround_days'], 2).' days';
                        }
                      }
                    ?>
                    <tr>
                      <td><?php echo (int)$r['leave_id']; ?></td>
                      <td><?php echo h($r['leave_name'] ?? ''); ?></td>
                      <td><?php echo h($r['date_from']); ?> <?php echo h($r['time_from'] ?? ''); ?></td>
                      <td><?php echo h($r['date_to']); ?> <?php echo h($r['time_to'] ?? ''); ?></td>
                      <td><?php echo h($r['total_days']); ?></td>
                      <td><span class="label <?php echo $cls; ?>"><?php echo $st; ?></span></td>
                      <td><?php echo h($r['created_at']); ?></td>
                      <td><?php echo h($approvedByName ?: '-'); ?></td>
                      <td><?php echo h($r['approved_at'] ?: '-'); ?></td>
                      <?php if($hasTurnaroundHours || $hasTurnaroundDays): ?>
                        <td><?php echo h($turnaroundText); ?></td>
                      <?php endif; ?>
                      <td>
                        <?php if(strtoupper($r['status']) === 'PENDING'): ?>
                          <form method="POST" action="employee_leave_cancel.php" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?php echo h($_SESSION['csrf_token']); ?>">
                            <input type="hidden" name="leave_id" value="<?php echo (int)$r['leave_id']; ?>">
                            <button class="btn btn-xs btn-danger" onclick="return confirm('Cancel this leave request?');">
                              <i class="fa fa-times"></i> Cancel
                            </button>
                          </form>
                        <?php else: ?>
                          <span class="text-muted">—</span>
                        <?php endif; ?>
                      </td>
                    </tr>

                    <?php if(!empty($r['rejection_reason'])): ?>
                      <tr>
                        <td></td>
                        <td colspan="<?php echo ($hasTurnaroundHours || $hasTurnaroundDays) ? 10 : 9; ?>">
                          <b>Rejection reason:</b> <?php echo h($r['rejection_reason']); ?>
                        </td>
                      </tr>
                    <?php endif; ?>

                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

      </section>

    </div>
  </div>

  <?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>
</body>
</html>