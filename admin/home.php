<?php include 'includes/session.php'; ?>
<?php
include 'includes/timezone.php';

$today = date('Y-m-d');
$uid   = (int)($user['ua_id'] ?? 0);

function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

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

function detectDateColumn($conn, $table, array $candidates){
  foreach($candidates as $c){
    if(hasColumn($conn, $table, $c)) return $c;
  }
  return null;
}

function getPendingModuleStats($conn, $table, $statusCol, $pendingValue, array $dateCandidates){
  $out = [
    'count' => 0,
    'overdue' => 0,
    'date_col' => null
  ];

  if(!hasTable($conn, $table) || !hasColumn($conn, $table, $statusCol)){
    return $out;
  }

  $dateCol = detectDateColumn($conn, $table, $dateCandidates);
  $out['date_col'] = $dateCol;

  $sql = "SELECT COUNT(*) AS c FROM `{$table}` WHERE `{$statusCol}`=?";
  $stmt = $conn->prepare($sql);
  if($stmt){
    $stmt->bind_param("s", $pendingValue);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $out['count'] = (int)($row['c'] ?? 0);
    $stmt->close();
  }

  if($dateCol){
    $sql = "SELECT COUNT(*) AS c
            FROM `{$table}`
            WHERE `{$statusCol}`=?
              AND `{$dateCol}` IS NOT NULL
              AND `{$dateCol}` <= DATE_SUB(NOW(), INTERVAL 24 HOUR)";
    $stmt = $conn->prepare($sql);
    if($stmt){
      $stmt->bind_param("s", $pendingValue);
      $stmt->execute();
      $row = $stmt->get_result()->fetch_assoc();
      $out['overdue'] = (int)($row['c'] ?? 0);
      $stmt->close();
    }
  }

  return $out;
}

// ------------------------------------------------------------
// User info
// ------------------------------------------------------------
$welcomeName = '';
$welcomeRole = '';

if($uid > 0 && hasTable($conn, 'tbl_user_account')){
  $stmt = $conn->prepare("
    SELECT ua_first_name, ua_middle_name, ua_last_name, ua_account_type
    FROM tbl_user_account
    WHERE ua_id=? LIMIT 1
  ");
  if($stmt){
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $me = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if($me){
      $welcomeName = trim(
        ($me['ua_first_name'] ?? '').' '.
        ($me['ua_middle_name'] ?? '').' '.
        ($me['ua_last_name'] ?? '')
      );
      $welcomeRole = (string)($me['ua_account_type'] ?? '');
    }
  }
}

if($welcomeName === ''){
  $welcomeName = trim(
    ($user['ua_first_name'] ?? '').' '.
    ($user['ua_middle_name'] ?? '').' '.
    ($user['ua_last_name'] ?? '')
  );
}
if($welcomeRole === ''){
  $welcomeRole = (string)($user['ua_account_type'] ?? '');
}

// ------------------------------------------------------------
// Pending request stats
// ------------------------------------------------------------
$updStats = getPendingModuleStats(
  $conn,
  'tbl_employee_update_requests',
  'request_status',
  'PENDING',
  ['requested_at','created_at','request_date']
);

$docStats = getPendingModuleStats(
  $conn,
  'tbl_employee_document_requests',
  'request_status',
  'PENDING',
  ['requested_at','created_at']
);

$osdStats = getPendingModuleStats(
  $conn,
  'tbl_attendance_osd',
  'status',
  'PENDING',
  ['created_at']
);

$leaveStats = getPendingModuleStats(
  $conn,
  'tbl_leave_request',
  'status',
  'PENDING',
  ['created_at']
);

$coeStats = getPendingModuleStats(
  $conn,
  'tbl_coe_requests',
  'status',
  'PENDING',
  ['requested_at','created_at']
);

$pendingEmployeeUpdate = $updStats['count'];
$pendingEmployeeDocument = $docStats['count'];
$pendingOsd = $osdStats['count'];
$pendingLeave = $leaveStats['count'];
$pendingCoe = $coeStats['count'];

$overdueEmployeeUpdate = $updStats['overdue'];
$overdueEmployeeDocument = $docStats['overdue'];
$overdueOsd = $osdStats['overdue'];
$overdueLeave = $leaveStats['overdue'];
$overdueCoe = $coeStats['overdue'];

$totalPendingRequests =
  $pendingEmployeeUpdate +
  $pendingEmployeeDocument +
  $pendingOsd +
  $pendingLeave +
  $pendingCoe;

$totalOverdueRequests =
  $overdueEmployeeUpdate +
  $overdueEmployeeDocument +
  $overdueOsd +
  $overdueLeave +
  $overdueCoe;

// show modal once per login session
if(!isset($_SESSION['pending_prompt_shown'])){
  $_SESSION['pending_prompt_shown'] = 0;
}

$showPendingPrompt = false;
if($totalPendingRequests > 0 && (int)$_SESSION['pending_prompt_shown'] !== 1){
  $showPendingPrompt = true;
  $_SESSION['pending_prompt_shown'] = 1;
}

// ------------------------------------------------------------
// Announcements
// ------------------------------------------------------------
$announcements = [];
if(hasTable($conn,'tbl_announcements')){
  $isNewSchema = hasColumn($conn,'tbl_announcements','ann_id') &&
                 hasColumn($conn,'tbl_announcements','ann_title') &&
                 hasColumn($conn,'tbl_announcements','ann_body');

  if($isNewSchema){
    $stmt = $conn->prepare("
      SELECT ann_id, ann_title, ann_body, ann_created_at, ann_priority, attachment_path
      FROM tbl_announcements
      WHERE ann_status='PUBLISHED'
      ORDER BY ann_created_at DESC, ann_id DESC
      LIMIT 5
    ");
    if($stmt){
      $stmt->execute();
      $res = $stmt->get_result();
      while($res && ($row = $res->fetch_assoc())){
        $announcements[] = $row;
      }
      $stmt->close();
    }
  } else {
    $q = $conn->query("SELECT * FROM tbl_announcements ORDER BY `date` DESC LIMIT 5");
    if($q){
      while($row = $q->fetch_assoc()){
        $announcements[] = $row;
      }
    }
  }
}
?>
<?php include 'includes/header.php'; ?>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header">
      <h1>HRIS Dashboard</h1>
      <ol class="breadcrumb">
        <li><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
        <li class="active">Dashboard</li>
      </ol>
    </section>

    <section class="content">

      <?php
      if(isset($_SESSION['error'])){
        $msg = h($_SESSION['error']);
        echo "
          <div class='alert alert-danger alert-dismissible'>
            <button type='button' class='close' data-dismiss='alert' aria-hidden='true'>&times;</button>
            <h4><i class='icon fa fa-warning'></i> Error!</h4>
            {$msg}
          </div>
        ";
        unset($_SESSION['error']);
      }

      if(isset($_SESSION['success'])){
        $msg = h($_SESSION['success']);
        echo "
          <div class='alert alert-success alert-dismissible'>
            <button type='button' class='close' data-dismiss='alert' aria-hidden='true'>&times;</button>
            <h4><i class='icon fa fa-check'></i> Success!</h4>
            {$msg}
          </div>
        ";
        unset($_SESSION['success']);
      }
      ?>

      <!-- Welcome -->
      <div class="row">
        <div class="col-xs-12">
          <div class="box">
            <div class="box-body">
              <h4 style="margin:0;">
                <strong>Welcome, <?php echo h($welcomeName ?: 'User'); ?>!</strong>
              </h4>
              <p style="margin:5px 0 0;">
                <?php if($welcomeRole !== ''): ?>
                  Position: <strong><?php echo h($welcomeRole); ?></strong>
                <?php endif; ?>
                <span class="pull-right">Today: <strong><?php echo h(date('F d, Y')); ?></strong></span>
              </p>
            </div>
          </div>
        </div>
      </div>

      <!-- Pending Request Queues -->
      <div class="row">

        <div class="col-lg-3 col-xs-6">
          <div class="small-box <?php echo $pendingEmployeeUpdate > 0 ? 'bg-red' : 'bg-aqua'; ?>">
            <div class="inner">
              <h3><?php echo (int)$pendingEmployeeUpdate; ?></h3>
              <p>Employee Update Requests</p>
              <?php if($overdueEmployeeUpdate > 0): ?>
                <small><strong><?php echo (int)$overdueEmployeeUpdate; ?></strong> overdue &gt; 24 hrs</small>
              <?php endif; ?>
            </div>
            <div class="icon"><i class="fa fa-user"></i></div>
            <a href="employee_update_requests.php" class="small-box-footer">
              Review <i class="fa fa-arrow-circle-right"></i>
            </a>
          </div>
        </div>

        <div class="col-lg-3 col-xs-6">
          <div class="small-box <?php echo $pendingEmployeeDocument > 0 ? 'bg-red' : 'bg-green'; ?>">
            <div class="inner">
              <h3><?php echo (int)$pendingEmployeeDocument; ?></h3>
              <p>Document Requests</p>
              <?php if($overdueEmployeeDocument > 0): ?>
                <small><strong><?php echo (int)$overdueEmployeeDocument; ?></strong> overdue &gt; 24 hrs</small>
              <?php endif; ?>
            </div>
            <div class="icon"><i class="fa fa-file-text"></i></div>
            <a href="employee_document_requests.php" class="small-box-footer">
              Review <i class="fa fa-arrow-circle-right"></i>
            </a>
          </div>
        </div>

        <div class="col-lg-3 col-xs-6">
          <div class="small-box <?php echo $pendingOsd > 0 ? 'bg-red' : 'bg-yellow'; ?>">
            <div class="inner">
              <h3><?php echo (int)$pendingOsd; ?></h3>
              <p>OSD Requests</p>
              <?php if($overdueOsd > 0): ?>
                <small><strong><?php echo (int)$overdueOsd; ?></strong> overdue &gt; 24 hrs</small>
              <?php endif; ?>
            </div>
            <div class="icon"><i class="fa fa-briefcase"></i></div>
            <a href="attendance_osd.php?status=PENDING" class="small-box-footer">
              Review <i class="fa fa-arrow-circle-right"></i>
            </a>
          </div>
        </div>

        <div class="col-lg-3 col-xs-6">
          <div class="small-box <?php echo $pendingLeave > 0 ? 'bg-red' : 'bg-orange'; ?>">
            <div class="inner">
              <h3><?php echo (int)$pendingLeave; ?></h3>
              <p>Leave Requests</p>
              <?php if($overdueLeave > 0): ?>
                <small><strong><?php echo (int)$overdueLeave; ?></strong> overdue &gt; 24 hrs</small>
              <?php endif; ?>
            </div>
            <div class="icon"><i class="fa fa-calendar"></i></div>
            <a href="leave_requests_admin.php?status=PENDING" class="small-box-footer">
              Review <i class="fa fa-arrow-circle-right"></i>
            </a>
          </div>
        </div>

      </div>

      <div class="row">
        <div class="col-lg-3 col-xs-6">
          <div class="small-box <?php echo $pendingCoe > 0 ? 'bg-red' : 'bg-purple'; ?>">
            <div class="inner">
              <h3><?php echo (int)$pendingCoe; ?></h3>
              <p>COE Requests</p>
              <?php if($overdueCoe > 0): ?>
                <small><strong><?php echo (int)$overdueCoe; ?></strong> overdue &gt; 24 hrs</small>
              <?php endif; ?>
            </div>
            <div class="icon"><i class="fa fa-certificate"></i></div>
            <a href="coe_requests_admin.php?status=PENDING" class="small-box-footer">
              Review <i class="fa fa-arrow-circle-right"></i>
            </a>
          </div>
        </div>

        <div class="col-lg-3 col-xs-6">
          <div class="small-box <?php echo $totalOverdueRequests > 0 ? 'bg-red' : 'bg-navy'; ?>">
            <div class="inner">
              <h3><?php echo (int)$totalOverdueRequests; ?></h3>
              <p>Overdue Requests</p>
              <small>Pending more than 24 hours</small>
            </div>
            <div class="icon"><i class="fa fa-bell"></i></div>
            <a href="report_turnaround_summary.php" class="small-box-footer">
              View Report <i class="fa fa-arrow-circle-right"></i>
            </a>
          </div>
        </div>
      </div>

      <!-- Announcements -->
      <div class="row">
        <div class="col-xs-12">
          <div class="box">
            <div class="box-header with-border">
              <h3 class="box-title"><strong>Announcements</strong></h3>
              <div class="box-tools pull-right">
                <a href="announcements.php" class="btn btn-xs btn-default">
                  <i class="fa fa-bullhorn"></i> Manage
                </a>
              </div>
            </div>

            <div class="box-body">
              <?php if(!hasTable($conn,'tbl_announcements')): ?>
                <p>No announcements available.</p>

              <?php elseif(count($announcements) === 0): ?>
                <p>No posted announcements yet.</p>

              <?php else: ?>
                <?php
                  $isNewSchema = hasColumn($conn,'tbl_announcements','ann_id') &&
                                 hasColumn($conn,'tbl_announcements','ann_title') &&
                                 hasColumn($conn,'tbl_announcements','ann_body');
                ?>

                <?php foreach($announcements as $row): ?>
                  <?php if($isNewSchema): ?>
                    <div style="margin-bottom:14px;">
                      <p style="margin:0;">
                        <strong><?php echo h($row['ann_title'] ?? ''); ?></strong>
                        <?php if(!empty($row['ann_priority'])): ?>
                          <span class="label label-default" style="margin-left:6px;"><?php echo h($row['ann_priority']); ?></span>
                        <?php endif; ?>
                        <span class="pull-right" style="color:#888;">
                          <?php echo h(date('Y-m-d', strtotime($row['ann_created_at'] ?? 'now'))); ?>
                        </span>
                      </p>

                      <div style="margin-top:6px;">
                        <?php
                          $body = (string)($row['ann_body'] ?? '');
                          $preview = mb_substr($body, 0, 350);
                          if(mb_strlen($body) > 350) $preview .= '...';
                          echo nl2br(h($preview));
                        ?>
                      </div>

                      <div style="margin-top:8px;">
                        <a class="btn btn-xs btn-info" href="announcements_view.php?id=<?php echo (int)($row['ann_id'] ?? 0); ?>">
                          <i class="fa fa-eye"></i> View
                        </a>

                        <?php if(!empty($row['attachment_path'])): ?>
                          <a class="btn btn-xs btn-default" href="<?php echo h($row['attachment_path']); ?>" target="_blank">
                            <i class="fa fa-paperclip"></i> Attachment
                          </a>
                        <?php endif; ?>
                      </div>

                      <hr>
                    </div>
                  <?php else: ?>
                    <p><strong><?php echo h($row['title'] ?? ''); ?> - <?php echo h($row['date'] ?? ''); ?></strong></p>
                    <p><?php echo nl2br(h($row['content'] ?? '')); ?></p>
                    <hr>
                  <?php endif; ?>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>

          </div>
        </div>
      </div>

    </section>
  </div>

  <?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>

<?php if($showPendingPrompt): ?>
<div class="modal fade" id="pendingRequestsModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">

      <div class="modal-header" style="background:#c40000; color:#fff;">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color:#fff; opacity:1;">
          <span aria-hidden="true">&times;</span>
        </button>
        <h4 class="modal-title">
          <i class="fa fa-exclamation-triangle"></i> Pending Requests Alert
        </h4>
      </div>

      <div class="modal-body">
        <p><strong>There are pending requests that need review:</strong></p>

        <ul style="padding-left:20px;">
          <?php if($pendingEmployeeUpdate > 0): ?>
            <li>Employee Update Requests: <strong><?php echo (int)$pendingEmployeeUpdate; ?></strong><?php echo $overdueEmployeeUpdate > 0 ? " <span class='text-danger'>(".$overdueEmployeeUpdate." overdue)</span>" : ""; ?></li>
          <?php endif; ?>
          <?php if($pendingEmployeeDocument > 0): ?>
            <li>Employee Document Requests: <strong><?php echo (int)$pendingEmployeeDocument; ?></strong><?php echo $overdueEmployeeDocument > 0 ? " <span class='text-danger'>(".$overdueEmployeeDocument." overdue)</span>" : ""; ?></li>
          <?php endif; ?>
          <?php if($pendingOsd > 0): ?>
            <li>Out of School Duty Requests: <strong><?php echo (int)$pendingOsd; ?></strong><?php echo $overdueOsd > 0 ? " <span class='text-danger'>(".$overdueOsd." overdue)</span>" : ""; ?></li>
          <?php endif; ?>
          <?php if($pendingLeave > 0): ?>
            <li>Leave Requests: <strong><?php echo (int)$pendingLeave; ?></strong><?php echo $overdueLeave > 0 ? " <span class='text-danger'>(".$overdueLeave." overdue)</span>" : ""; ?></li>
          <?php endif; ?>
          <?php if($pendingCoe > 0): ?>
            <li>COE Requests: <strong><?php echo (int)$pendingCoe; ?></strong><?php echo $overdueCoe > 0 ? " <span class='text-danger'>(".$overdueCoe." overdue)</span>" : ""; ?></li>
          <?php endif; ?>
        </ul>

        <p class="text-danger" style="margin-bottom:0;">
          Please check and process these requests.
        </p>
      </div>

      <div class="modal-footer">
        <a href="report_turnaround_summary.php" class="btn btn-primary">
          <i class="fa fa-clock-o"></i> Open Monitoring Report
        </a>
        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
      </div>

    </div>
  </div>
</div>

<script>
$(function(){
  $('#pendingRequestsModal').modal('show');
});
</script>
<?php endif; ?>

</body>
</html>